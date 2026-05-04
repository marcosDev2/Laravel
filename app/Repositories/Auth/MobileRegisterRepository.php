<?php

namespace App\Repositories\Auth;

use App\Models\Auth\MobileDocumentRequirement;
use App\Models\Auth\MobileRegisterDocument;
use App\Models\Auth\MobileRegisterProfile;
use App\Models\Auth\MobileRegisterSubmission;
use App\Models\Auth\MobileRegisterToken;
use App\Models\Crm\Email;
use App\Models\Crm\Fisica;
use App\Models\Crm\Juridica;
use App\Models\Crm\Pessoa;
use App\Models\Crm\Telefone;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class MobileRegisterRepository
{
    public function createToken(array $payload): MobileRegisterToken
    {
        return MobileRegisterToken::create($payload);
    }

    public function latestTokenForDocument(string $documento, string $tipoPessoa): ?MobileRegisterToken
    {
        return MobileRegisterToken::query()
            ->where('documento', $documento)
            ->where('tipo_pessoa', $tipoPessoa)
            ->latest('created_at')
            ->first();
    }

    public function findProfileByDocument(string $documento): ?MobileRegisterProfile
    {
        return MobileRegisterProfile::query()
            ->with([
                'user',
                'pessoa',
            ])
            ->where(function ($query) use ($documento) {
                $query->whereHas('user', fn ($userQuery) => $userQuery->where('cpf', $documento))
                    ->orWhereHas('pessoa', fn ($pessoaQuery) => $pessoaQuery->where('cpf_cnpj', $documento));
            })
            ->latest('updated_at')
            ->first();
    }

    public function findProfileByEmail(string $email): ?MobileRegisterProfile
    {
        return MobileRegisterProfile::query()
            ->with([
                'user',
                'pessoa',
            ])
            ->whereHas('user', fn ($userQuery) => $userQuery->whereRaw('lower(email) = lower(?)', [$email]))
            ->latest('updated_at')
            ->first();
    }

    public function findPessoaByCpfCnpj(string $cpfCnpj): ?Pessoa
    {
        return Pessoa::query()
            ->with(['juridica'])
            ->where('cpf_cnpj', $cpfCnpj)
            ->first();
    }

    public function hasValidToken(string $documento, string $token, int $ttlMinutes = 5): bool
    {
        return MobileRegisterToken::query()
            ->where('documento', $documento)
            ->where('token', $token)
            ->where('created_at', '>=', now()->subMinutes($ttlMinutes))
            ->exists();
    }

    public function requirementQuery(?string $tipoPessoa = null)
    {
        return MobileDocumentRequirement::query()
            ->when($tipoPessoa, function ($query, string $tipoPessoa) {
                $query->whereIn('tipo_pessoa', [$tipoPessoa, 'AMBOS']);
            });
    }

    public function listActiveRequirements(?string $tipoPessoa = null): Collection
    {
        return $this->requirementQuery($tipoPessoa)
            ->where('ativo', true)
            ->orderBy('ordem')
            ->orderBy('nome')
            ->get();
    }

    public function paginateRequirements(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return MobileDocumentRequirement::query()
            ->when($filters['tipo_pessoa'] ?? null, fn ($query, $tipoPessoa) => $query->where('tipo_pessoa', $tipoPessoa))
            ->when(! is_null($filters['ativo'] ?? null), fn ($query) => $query->where('ativo', filter_var($filters['ativo'], FILTER_VALIDATE_BOOL)))
            ->orderBy('ordem')
            ->orderBy('nome')
            ->paginate($perPage);
    }

    public function findRequirementOrFail(string $uuid): MobileDocumentRequirement
    {
        return MobileDocumentRequirement::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function createRequirement(array $payload): MobileDocumentRequirement
    {
        return MobileDocumentRequirement::create($payload);
    }

    public function updateRequirement(MobileDocumentRequirement $requirement, array $payload): MobileDocumentRequirement
    {
        $requirement->fill($payload);
        $requirement->save();

        return $requirement->refresh();
    }

    public function findUserByCpfOrEmail(string $cpf, string $email): ?User
    {
        return User::withTrashed()
            ->where(function ($query) use ($cpf, $email) {
                $query->where('cpf', $cpf)
                    ->orWhereRaw('lower(email) = lower(?)', [$email]);
            })
            ->first();
    }

    public function createPessoa(array $payload): Pessoa
    {
        return Pessoa::create($payload);
    }

    public function createPessoaFisica(array $payload): Fisica
    {
        return Fisica::create($payload);
    }

    public function createPessoaJuridica(array $payload): Juridica
    {
        return Juridica::create($payload);
    }

    public function createTelefone(array $payload): Telefone
    {
        return Telefone::create($payload);
    }

    public function createEmail(array $payload): Email
    {
        return Email::create($payload);
    }

    public function createUser(array $payload): User
    {
        return User::create($payload);
    }

    public function createProfile(array $payload): MobileRegisterProfile
    {
        return MobileRegisterProfile::create($payload);
    }

    public function createSubmission(array $payload): MobileRegisterSubmission
    {
        return MobileRegisterSubmission::create($payload);
    }

    public function createDocument(array $payload): MobileRegisterDocument
    {
        return MobileRegisterDocument::create($payload);
    }

    public function replaceDocumentsForKeys(string $profileUuid, array $keys): void
    {
        if ($keys === []) {
            return;
        }

        MobileRegisterDocument::query()
            ->where('profile_uuid', $profileUuid)
            ->whereIn('chave', $keys)
            ->delete();
    }

    public function listDocumentsByKeys(string $profileUuid, array $keys): SupportCollection
    {
        if ($keys === []) {
            return collect();
        }

        return MobileRegisterDocument::query()
            ->where('profile_uuid', $profileUuid)
            ->whereIn('chave', $keys)
            ->get();
    }

    public function findDocumentForProfileOrFail(string $profileUuid, string $documentUuid): MobileRegisterDocument
    {
        return MobileRegisterDocument::query()
            ->where('profile_uuid', $profileUuid)
            ->where('uuid', $documentUuid)
            ->firstOrFail();
    }

    public function findProfileByUserUuid(string $userUuid): ?MobileRegisterProfile
    {
        return MobileRegisterProfile::query()
            ->with([
                'user',
                'pessoa',
                'pessoa.fisica',
                'pessoa.juridica',
                'pessoa.emails',
                'pessoa.telefones',
                'documents',
                'submissions.actor',
            ])
            ->where('user_uuid', $userUuid)
            ->first();
    }

    public function findProfileByUserUuidOrFail(string $userUuid): MobileRegisterProfile
    {
        return MobileRegisterProfile::query()
            ->with([
                'user',
                'pessoa',
                'pessoa.fisica',
                'pessoa.juridica',
                'pessoa.emails',
                'pessoa.telefones',
                'documents',
                'submissions.actor',
            ])
            ->where('user_uuid', $userUuid)
            ->firstOrFail();
    }

    public function findProfileByUuidOrFail(string $uuid): MobileRegisterProfile
    {
        return MobileRegisterProfile::query()
            ->with([
                'user',
                'pessoa',
                'pessoa.fisica',
                'pessoa.juridica',
                'pessoa.emails',
                'pessoa.telefones',
                'documents',
                'submissions.actor',
            ])
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function updateProfile(MobileRegisterProfile $profile, array $payload): MobileRegisterProfile
    {
        $profile->fill($payload);
        $profile->save();

        return $profile->refresh();
    }

    public function updateUser(User $user, array $payload): User
    {
        $user->fill($payload);
        $user->save();

        return $user->refresh();
    }

    public function paginateProfiles(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return MobileRegisterProfile::query()
            ->with([
                'user',
                'pessoa',
                'pessoa.telefones',
                'pessoa.emails',
            ])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['tipo_pessoa'] ?? null, fn ($query, $tipoPessoa) => $query->where('tipo_pessoa', $tipoPessoa))
            ->when($filters['nome'] ?? null, function ($query, $nome) {
                $query->whereHas('user', fn ($userQuery) => $userQuery->where('nome', 'ilike', "%{$nome}%"));
            })
            ->when($filters['documento'] ?? null, function ($query, $documento) {
                $normalized = preg_replace('/\D/', '', (string) $documento);

                $query->whereHas('user', fn ($userQuery) => $userQuery->where('cpf', $normalized));
            })
            ->orderByDesc('updated_at')
            ->paginate($perPage);
    }

    public function onboardingSummaryForUser(User $user): ?array
    {
        $profile = MobileRegisterProfile::query()
            ->where('user_uuid', $user->uuid)
            ->first();

        if (! $profile) {
            return null;
        }

        return [
            'tipo_pessoa' => $profile->tipo_pessoa,
            'status' => $profile->status,
            'motivo_reprovacao' => $profile->motivo_reprovacao,
            'observacao_analise' => $profile->observacao_analise,
        ];
    }
}
