# Guia de uso da ArquivoStorageService

Este documento explica como usar a classe `App\Services\Arquivos\ArquivoStorageService` com exemplos praticos baseados no fluxo de `financeiro_fatura`.

## Entradas consideradas

- Dominio: `controladoria/financeiro`
- Rotas relacionadas:
  - `POST /api/controladoria/financeiro/financeiro-faturas/{uuid}/anexos`
  - `GET /api/controladoria/financeiro/financeiro-faturas/{uuid}/anexos/{anexo}/download`
  - `DELETE /api/controladoria/financeiro/financeiro-faturas/{uuid}/anexos/{anexo}`
- Tabela relacionada: `controladoria.financeiro_fatura_anexos`
- Action de referencia:
  - `AttachFinanceiroFaturaAnexoAction`
  - `DownloadFinanceiroFaturaAnexoAction`
  - `DeleteFinanceiroFaturaAnexoAction`

## Local da classe

- Service: `app/Services/Arquivos/ArquivoStorageService.php`
- Exceptions:
  - `app/Services/Arquivos/Exceptions/InvalidFileException.php`
  - `app/Services/Arquivos/Exceptions/StorageWriteException.php`

## O que a service faz

- Salva 1 arquivo (`storeOne`) ou varios arquivos (`storeMany`) no `Storage`.
- Gera caminho padronizado com base no contexto (`context/ref_type/ref_id`).
- Gera nome unico por UUID para evitar colisao.
- Valida arquivo (upload valido, tamanho maximo e MIME permitido).
- Faz limpeza automatica no `storeMany` se algum arquivo falhar (rollback no storage).
- Permite excluir por caminho (`deleteByPath`).
- Permite download via stream (`streamDownload`).

## Configuracao

Arquivo: `config/arquivos.php`

- `ARQUIVOS_ALLOWED_MIMES` (default: `application/pdf,image/jpeg,image/png`)
- `ARQUIVOS_MAX_SIZE_MB` (default: `10`)
- `ARQUIVOS_DEFAULT_PRIVATE` (default: `true`)

Exemplo de `.env`:

```env
ARQUIVOS_ALLOWED_MIMES=application/pdf,image/jpeg,image/png
ARQUIVOS_MAX_SIZE_MB=10
ARQUIVOS_DEFAULT_PRIVATE=true
```

## Contrato do contexto (`$ctx`)

`storeOne` e `storeMany` exigem:

```php
[
    'context' => 'financeiro',   // obrigatorio
    'ref_type' => 'fatura',      // obrigatorio
    'ref_id' => 'FAT-2026-001',  // obrigatorio
    'disk' => 'public',          // opcional (default: filesystems.default)
]
```

Observacoes:

- Se `context/ref_type/ref_id` nao forem enviados, dispara `InvalidFileException`.
- Segmentos sao normalizados com `Str::slug`.
- Diretorio final fica no formato:
  - `financeiro/fatura/fat-2026-001`

## Exemplo 1: salvar varios arquivos (cenario real de anexos)

```php
use App\Services\Arquivos\ArquivoStorageService;
use Illuminate\Http\UploadedFile;

final class ExemploAttachAction
{
    public function __construct(
        private readonly ArquivoStorageService $arquivoStorageService
    ) {}

    /**
     * @param array<int, UploadedFile> $arquivos
     */
    public function execute(string $documento, array $arquivos): array
    {
        $metaList = $this->arquivoStorageService->storeMany(
            $arquivos,
            [
                'context' => 'financeiro',
                'ref_type' => 'fatura',
                'ref_id' => $documento,
            ],
            (bool) config('arquivos.default_private', true)
        );

        // Exemplo de metadado retornado por item:
        // [
        //   'original_name' => 'nota.pdf',
        //   'stored_name' => 'f5f1...-uuid.pdf',
        //   'path' => 'financeiro/fatura/fat-2026-001/f5f1...-uuid.pdf',
        //   'disk' => 'public',
        //   'mime' => 'application/pdf',
        //   'size' => 123456,
        //   'private' => true,
        //   'checksum' => 'sha256...'
        // ]

        return $metaList;
    }
}
```

## Exemplo 2: salvar um unico arquivo

```php
$meta = $arquivoStorageService->storeOne(
    $request->file('arquivo'),
    [
        'context' => 'financeiro',
        'ref_type' => 'fatura',
        'ref_id' => $fatura->documento ?? $fatura->uuid,
    ],
    true
);
```

## Exemplo 3: download do arquivo salvo

```php
return $arquivoStorageService->streamDownload(
    $payload['disk'],                 // ex: public
    $payload['path'],                 // ex: financeiro/fatura/...
    $anexo->nome_original ?? 'anexo'  // nome de download
);
```

Se o arquivo nao existir no disco informado, a service dispara `StorageWriteException`.

## Exemplo 4: remover arquivo do storage

```php
$arquivoStorageService->deleteByPath(
    $payload['disk'],
    $payload['path']
);
```

## Tratamento de erros recomendado

```php
use App\Services\Arquivos\Exceptions\InvalidFileException;
use App\Services\Arquivos\Exceptions\StorageWriteException;

try {
    $metaList = $arquivoStorageService->storeMany($files, $ctx, true);
} catch (InvalidFileException $e) {
    // tamanho excedido, mime nao permitido, upload invalido, ctx incompleto
    throw $e;
} catch (StorageWriteException $e) {
    // falha ao gravar no disco ou arquivo ausente no download
    throw $e;
}
```

## Boas praticas no projeto

- Persistir no banco apenas metadados necessarios (`disk` e `path` em JSON).
- Em erro de persistencia de banco apos upload, remover arquivos gravados (rollback de storage).
- Reutilizar `storeMany` quando houver upload multiplo para aproveitar a limpeza automatica da service.
- Normalizar entrada de arquivos no controller/action (`UploadedFile` unico ou array).

## Como pegar arquivos salvos via API (financeiro fatura)

Base: `/api/controladoria/financeiro`

### 1) Enviar anexo(s)

Endpoint:

- `POST /financeiro-faturas/{uuid}/anexos`

Exemplo `curl`:

```bash
curl -X POST "http://localhost:8000/api/controladoria/financeiro/financeiro-faturas/SEU_UUID/anexos" \
  -H "Authorization: Bearer SEU_TOKEN" \
  -H "Accept: application/json" \
  -F "arquivos[]=@/caminho/nota-1.pdf" \
  -F "arquivos[]=@/caminho/comprovante-2.png"
```

Resposta esperada (resumo):

```json
{
  "data": [
    {
      "uuid": "5e4f...",
      "documento": "NF-123",
      "nome_original": "nota-1.pdf",
      "anexo": "{\"disk\":\"public\",\"path\":\"financeiro/fatura/nf-123/uuid.pdf\"}",
      "parcelamento_serial": 1023
    }
  ]
}
```

### 2) Listar anexos salvos

Endpoint:

- `GET /financeiro-faturas/{uuid}/anexos`

Exemplo `curl`:

```bash
curl -X GET "http://localhost:8000/api/controladoria/financeiro/financeiro-faturas/SEU_UUID/anexos" \
  -H "Authorization: Bearer SEU_TOKEN" \
  -H "Accept: application/json"
```

Resposta esperada (resumo):

```json
{
  "data": [
    {
      "uuid": "5e4f...",
      "documento": "NF-123",
      "nome_original": "nota-1.pdf",
      "arquivo": {
        "disk": "public",
        "path": "financeiro/fatura/nf-123/uuid.pdf"
      }
    }
  ]
}
```

Observacao:

- O campo `arquivo.disk` + `arquivo.path` identifica exatamente onde o arquivo foi salvo no storage.

### 3) Baixar arquivo salvo

Endpoint:

- `GET /financeiro-faturas/{uuid}/anexos/{anexoUuid}/download`

Exemplo `curl`:

```bash
curl -L "http://localhost:8000/api/controladoria/financeiro/financeiro-faturas/SEU_UUID/anexos/ANEXO_UUID/download" \
  -H "Authorization: Bearer SEU_TOKEN" \
  -o anexo-baixado.pdf
```

Resultado:

- Retorna stream do arquivo.
- Se o arquivo nao existir mais no disco, o fluxo gera erro de storage.

### 4) Excluir anexo (registro + arquivo no storage)

Endpoint:

- `DELETE /financeiro-faturas/{uuid}/anexos/{anexoUuid}`

Exemplo `curl`:

```bash
curl -X DELETE "http://localhost:8000/api/controladoria/financeiro/financeiro-faturas/SEU_UUID/anexos/ANEXO_UUID" \
  -H "Authorization: Bearer SEU_TOKEN" \
  -H "Accept: application/json"
```

Resposta:

- HTTP `204 No Content`
