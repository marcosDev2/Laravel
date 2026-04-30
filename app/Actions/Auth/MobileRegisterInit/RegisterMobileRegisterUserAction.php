<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\Crm\Pessoa;
use App\Models\User;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Services\Auth\TermsOfUseService;
use App\Services\MobileRegisterInit\MobileRegisterDocumentStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class RegisterMobileRegisterUserAction
{
    public function __construct(
        private readonly MobileRegisterRepository $repository,
        private readonly TermsOfUseService $termsOfUseService,
        private readonly MobileRegisterDocumentStorageService $storageService,
    ) {
    }

    public function execute(array $data, array $files, string $tipoPessoa): array
    {
        $cpf = preg_replace('/\D/', '', (string) $data['cpf']);
        $documentoPessoa = $cpf;
        $email = mb_strtolower(trim((string) $data['email']));
        $nome = trim((string) $data['nome_completo']);
        $celular = preg_replace('/\D/', '', (string) $data['celular']);
        $aceitouTermos = filter_var($data['aceitou_termos'], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

        if ($aceitouTermos !== true) {
            throw ValidationException::withMessages([
                'aceitou_termos' => ['O aceite dos termos é obrigatório.'],
            ]);
        }

        if ($this->repository->findUserByCpfOrEmail($cpf, $email)) {
            throw ValidationException::withMessages([
                'cpf' => ['Já existe usuário cadastrado com este CPF ou e-mail.'],
            ]);
        }

        if ($this->repository->findProfileByDocument($documentoPessoa)) {
            throw ValidationException::withMessages([
                'cpf' => ['Já existe cadastro mobile para este CPF/CNPJ.'],
            ]);
        }

        $existingPessoa = $this->repository->findPessoaByCpfCnpj($documentoPessoa);

        if ($existingPessoa && $tipoPessoa === 'PF') {
            throw ValidationException::withMessages([
                'cpf' => ['Já existe uma pessoa cadastrada com este CPF.'],
            ]);
        }

        if ($existingPessoa && $tipoPessoa === 'PJ' && $existingPessoa->pf_pj !== 'PJ') {
            throw ValidationException::withMessages([
                'cpf' => ['O documento informado já pertence a uma pessoa física cadastrada.'],
            ]);
        }

        $normalizedFiles = $this->normalizeFiles($files);
        $requirements = $this->repository->listActiveRequirements($tipoPessoa);
        $requiredKeys = $requirements
            ->where('obrigatorio', true)
            ->pluck('chave')
            ->all();

        foreach ($requiredKeys as $key) {
            if (! array_key_exists($key, $normalizedFiles)) {
                throw ValidationException::withMessages([
                    "documentos.{$key}" => ["O documento {$key} é obrigatório."],
                ]);
            }
        }

        $storedFiles = [];

        try {
            $result = DB::transaction(function () use ($cpf, $documentoPessoa, $email, $nome, $celular, $data, $tipoPessoa, $requirements, $normalizedFiles, $existingPessoa, &$storedFiles): array {
                $pessoa = $existingPessoa;

                if (! $pessoa) {
                    $pessoa = $this->repository->createPessoa([
                        'uuid' => (string) Str::uuid(),
                        'internacional' => false,
                        'ruc' => null,
                        'cpf_cnpj' => $documentoPessoa,
                        'pf_pj' => $tipoPessoa,
                        'nome' => $nome,
                        'cliente' => false,
                        'fornecedor' => false,
                        'frota' => false,
                        'motorista' => false,
                        'transportadora' => false,
                        'posto' => false,
                        'prospect' => false,
                        'socio' => false,
                        'empresa' => false,
                        'ativo' => true,
                    ]);
                }

                if ($tipoPessoa === 'PF' && ! $existingPessoa) {
                    $this->repository->createPessoaFisica([
                        'uuid' => (string) Str::uuid(),
                        'pessoa_uuid' => $pessoa->uuid,
                    ]);
                }

                if ($tipoPessoa === 'PJ') {
                    $pessoa->loadMissing('juridica');

                    if (! $pessoa->juridica) {
                        $this->repository->createPessoaJuridica([
                            'uuid' => (string) Str::uuid(),
                            'pessoa_uuid' => $pessoa->uuid,
                        ]);
                    }
                }

                if (! $existingPessoa) {
                    $this->repository->createTelefone([
                        'uuid' => (string) Str::uuid(),
                        'pessoa_uuid' => $pessoa->uuid,
                        'tipo' => 'CELULAR',
                        'telefone' => $celular,
                        'principal' => true,
                        'ativo' => true,
                    ]);

                    $this->repository->createEmail([
                        'uuid' => (string) Str::uuid(),
                        'pessoa_uuid' => $pessoa->uuid,
                        'tipo' => 'PESSOAL',
                        'email' => $email,
                        'principal' => true,
                        'ativo' => true,
                    ]);
                }

                $user = $this->repository->createUser([
                    'cpf' => $cpf,
                    'email' => $email,
                    'nome' => $nome,
                    'senha' => $data['senha'],
                    'fcm_token' => $data['fcm_token'] ?: null,
                    'ativo' => true,
                    'pessoa_uuid' => $pessoa->uuid,
                ]);

                $this->termsOfUseService->acceptLatestValidTerm($user, 'cadastro');

                $profile = $this->repository->createProfile([
                    'user_uuid' => $user->uuid,
                    'pessoa_uuid' => $pessoa->uuid,
                    'tipo_pessoa' => $tipoPessoa,
                    'status' => 'P',
                    'push_token' => $data['fcm_token'] ?: null,
                    'push_token_updated_at' => ! empty($data['fcm_token']) ? now() : null,
                ]);

                $this->repository->createSubmission([
                    'profile_uuid' => $profile->uuid,
                    'status_avaliado' => 'P',
                ]);

                $requirementsByKey = $requirements->keyBy('chave');

                foreach ($normalizedFiles as $key => $file) {
                    $stored = $this->storageService->store($tipoPessoa, $documentoPessoa, $key, $file);
                    $storedFiles[] = $stored;

                    $requirement = $requirementsByKey->get($key);

                    $this->repository->createDocument([
                        'profile_uuid' => $profile->uuid,
                        'requirement_uuid' => $requirement?->uuid,
                        'chave' => $key,
                        'nome' => $requirement?->nome ?? $key,
                        'original_name' => $stored['original_name'],
                        'stored_name' => $stored['stored_name'],
                        'disk' => $stored['disk'],
                        'path' => $stored['path'],
                        'mime' => $stored['mime'],
                        'size' => $stored['size'],
                        'uploaded_by_uuid' => $user->uuid,
                        'uploaded_by_role' => 'user',
                    ]);
                }

                return [
                    'user_uuid' => $user->uuid,
                    'profile_uuid' => $profile->uuid,
                    'status' => $profile->status,
                ];
            });

            return $result;
        } catch (Throwable $exception) {
            foreach ($storedFiles as $stored) {
                if (isset($stored['disk'], $stored['path'])) {
                    Storage::disk($stored['disk'])->delete($stored['path']);
                }
            }

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $files
     * @return array<string, UploadedFile>
     */
    private function normalizeFiles(array $files): array
    {
        $normalized = [];

        foreach ($files as $key => $file) {
            if ($file instanceof UploadedFile) {
                $normalized[$key] = $file;
                continue;
            }

            if (is_array($file)) {
                foreach ($file as $nestedKey => $nestedFile) {
                    if ($nestedFile instanceof UploadedFile) {
                        $normalized[(string) $nestedKey] = $nestedFile;
                    }
                }
            }
        }

        return $normalized;
    }
}
