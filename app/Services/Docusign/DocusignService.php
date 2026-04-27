<?php

namespace App\Services\Docusign;

use DocuSign\eSign\Api\EnvelopesApi;
use DocuSign\eSign\Api\EnvelopesApi\CreateEnvelopeOptions;
use DocuSign\eSign\ApiClient;
use DocuSign\eSign\Configuration;
use DocuSign\eSign\Model\Document;
use DocuSign\eSign\Model\EnvelopeDefinition;
use DocuSign\eSign\Model\Recipients;
use DocuSign\eSign\Model\SignHere;
use DocuSign\eSign\Model\Signer;
use DocuSign\eSign\Model\Tabs;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DocusignService
{
    /**
     * @param  array<int, array{name:string,email:string,recipient_id:string,anchor:string,tipo?:string,cpf_cnpj?:string}>  $signatarios
     * @return array{envelope_id:string,status:string}
     */
    public function createEnvelope(
        string $pdfBinary,
        string $filename,
        string $subject,
        array $signatarios
    ): array {
        if ($signatarios === []) {
            throw new RuntimeException('Nenhum signatario foi informado para o envelope DocuSign.');
        }

        $accessToken = $this->issueAccessToken();
        $account = $this->resolveAccount($accessToken);

        $configuration = new Configuration();
        $configuration->setHost(rtrim((string) Arr::get($account, 'base_uri'), '/') . '/restapi');
        $configuration->addDefaultHeader(
            'Authorization',
            sprintf('%s %s', $accessToken['token_type'], $accessToken['access_token'])
        );

        $apiClient = new ApiClient($configuration);
        $envelopesApi = new EnvelopesApi($apiClient);

        $document = new Document();
        $document->setDocumentBase64(base64_encode($pdfBinary));
        $document->setName($filename);
        $document->setFileExtension('pdf');
        $document->setDocumentId('1');

        $recipients = new Recipients();
        $recipients->setSigners(array_map(
            fn (array $signatario): Signer => $this->makeSigner($signatario),
            $signatarios
        ));

        $envelopeDefinition = new EnvelopeDefinition();
        $envelopeDefinition->setEmailSubject($subject);
        $envelopeDefinition->setDocuments([$document]);
        $envelopeDefinition->setRecipients($recipients);
        $envelopeDefinition->setStatus('sent');

        $options = new CreateEnvelopeOptions();
        $options->setCdseMode(null);
        $options->setMergeRolesOnDraft(null);

        $summary = $envelopesApi->createEnvelope(
            (string) (Arr::get($account, 'account_id') ?? config('services.docusign.account_id')),
            $envelopeDefinition,
            $options
        );

        $envelopeId = $summary->getEnvelopeId();

        if (!is_string($envelopeId) || $envelopeId === '') {
            throw new RuntimeException('A DocuSign nao retornou um envelope_id valido.');
        }

        return [
            'envelope_id' => $envelopeId,
            'status' => strtolower((string) ($summary->getStatus() ?? 'sent')),
        ];
    }

    /**
     * @return array{access_token:string,token_type:string}
     */
    private function issueAccessToken(): array
    {
        $oauthBaseUri = trim((string) config('services.docusign.oauth_base_uri'));
        $assertion = $this->buildJwtAssertion();

        $response = Http::asForm()
            ->post(sprintf('https://%s/oauth/token', $oauthBaseUri), [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $assertion,
            ])
            ->throw()
            ->json();

        $accessToken = (string) ($response['access_token'] ?? '');
        $tokenType = (string) ($response['token_type'] ?? 'Bearer');

        if ($accessToken === '') {
            throw new RuntimeException('Nao foi possivel obter access token da DocuSign.');
        }

        return [
            'access_token' => $accessToken,
            'token_type' => $tokenType,
        ];
    }

    /**
     * @param  array{access_token:string,token_type:string}  $accessToken
     * @return array<string, mixed>
     */
    private function resolveAccount(array $accessToken): array
    {
        $oauthBaseUri = trim((string) config('services.docusign.oauth_base_uri'));

        $payload = Http::withToken($accessToken['access_token'], $accessToken['token_type'])
            ->get(sprintf('https://%s/oauth/userinfo', $oauthBaseUri))
            ->throw()
            ->json();

        $configuredAccountId = (string) config('services.docusign.account_id');
        $accounts = collect($payload['accounts'] ?? []);

        $account = $accounts
            ->first(fn (array $item): bool => (string) ($item['account_id'] ?? '') === $configuredAccountId)
            ?? $accounts->firstWhere('is_default', true)
            ?? $accounts->first();

        if (!is_array($account) || empty($account['base_uri'])) {
            throw new RuntimeException('Nao foi possivel resolver a conta da DocuSign para envio do envelope.');
        }

        return $account;
    }

    private function buildJwtAssertion(): string
    {
        $integrationKey = trim((string) config('services.docusign.integration_key'));
        $userId = trim((string) config('services.docusign.user_id'));
        $oauthBaseUri = trim((string) config('services.docusign.oauth_base_uri'));
        $expiresIn = max(60, (int) config('services.docusign.jwt_expires_in', 3600));
        $privateKey = $this->resolvePrivateKey();

        if ($integrationKey === '' || $userId === '') {
            throw new RuntimeException('A configuracao da DocuSign esta incompleta.');
        }

        $issuedAt = time();
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $claims = [
            'iss' => $integrationKey,
            'sub' => $userId,
            'aud' => $oauthBaseUri,
            'iat' => $issuedAt,
            'exp' => $issuedAt + $expiresIn,
            'scope' => 'signature impersonation',
        ];

        $segments = [
            $this->base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES)),
            $this->base64UrlEncode(json_encode($claims, JSON_UNESCAPED_SLASHES)),
        ];

        $signingInput = implode('.', $segments);
        $signature = '';

        $resource = openssl_pkey_get_private($privateKey);
        if ($resource === false || !openssl_sign($signingInput, $signature, $resource, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Nao foi possivel assinar o JWT da DocuSign.');
        }

        return $signingInput . '.' . $this->base64UrlEncode($signature);
    }

    private function resolvePrivateKey(): string
    {
        $inlineKey = trim((string) config('services.docusign.private_key'));
        if ($inlineKey !== '') {
            $decoded = base64_decode($inlineKey, true);
            $key = $decoded !== false && str_contains($decoded, 'BEGIN')
                ? $decoded
                : str_replace('\n', "\n", $inlineKey);

            return $key;
        }

        $path = trim((string) config('services.docusign.private_key_path'));
        foreach ($this->candidatePrivateKeyPaths($path) as $candidatePath) {
            if (is_file($candidatePath)) {
                return (string) file_get_contents($candidatePath);
            }
        }

        throw new RuntimeException('Nenhuma chave privada da DocuSign foi configurada.');
    }

    /**
     * @return array<int, string>
     */
    private function candidatePrivateKeyPaths(string $path): array
    {
        if ($path === '') {
            return [
                storage_path('docusign-private.key'),
            ];
        }

        $candidates = [$path];

        if (!$this->isAbsolutePath($path)) {
            $candidates[] = base_path($path);
        }

        $normalizedPath = str_replace('\\', '/', $path);
        $storageSegment = '/storage/';
        $storagePosition = strpos($normalizedPath, $storageSegment);

        if ($storagePosition !== false) {
            $relativeStoragePath = substr($normalizedPath, $storagePosition + strlen($storageSegment));
            if ($relativeStoragePath !== false && $relativeStoragePath !== '') {
                $candidates[] = storage_path(str_replace('/', DIRECTORY_SEPARATOR, $relativeStoragePath));
            }
        }

        $candidates[] = storage_path('docusign-private.key');

        return array_values(array_unique($candidates));
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:\\\\/', $path) === 1;
    }

    /**
     * @param  array{name:string,email:string,recipient_id:string,anchor:string,tipo?:string,cpf_cnpj?:string}  $signatario
     */
    private function makeSigner(array $signatario): Signer
    {
        $tab = new SignHere();
        $tab->setAnchorString($signatario['anchor']);
        $tab->setAnchorUnits('pixels');
        $tab->setAnchorXOffset('0');
        $tab->setAnchorYOffset('0');

        $tabs = new Tabs();
        $tabs->setSignHereTabs([$tab]);

        $signer = new Signer();
        $signer->setName($signatario['name']);
        $signer->setEmail($signatario['email']);
        $signer->setRecipientId($signatario['recipient_id']);
        $signer->setRoutingOrder($signatario['recipient_id']);
        $signer->setTabs($tabs);

        return $signer;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
