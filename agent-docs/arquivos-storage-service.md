# arquivos-storage-service

## Objetivo

Padronizar o uso do `App\Services\Arquivos\ArquivoStorageService` para upload, download e remoção de arquivos no backend.

## Quando Usar

- Ao salvar anexos em `Storage`.
- Ao fazer download de arquivos persistidos.
- Ao remover arquivos já gravados.
- Ao criar fluxos que precisam limpar arquivos em caso de erro.

## Quando Não Usar

- Para persistência de dados de domínio sem arquivo.
- Para manipular `Storage` direto quando o fluxo já depende de metadados, validação e cleanup.

## Contrato do Serviço

### `storeOne(UploadedFile $file, array $ctx, bool $private = true): array`

`$ctx` deve conter:

- `context`
- `ref_type`
- `ref_id`
- `disk` opcional

Retorna:

- `original_name`
- `stored_name`
- `path`
- `disk`
- `mime`
- `size`
- `private`
- `checksum`

### `storeMany(array $files, array $ctx, bool $private = true): array`

- Recebe `array<int, UploadedFile|null>`.
- Ignora itens `null`.
- Valida cada arquivo individualmente.
- Faz cleanup automático se qualquer item falhar.

### `deleteByPath(string $disk, string $path): void`

- Remove um arquivo específico do disco informado.

### `streamDownload(string $disk, string $path, string $downloadName): StreamedResponse`

- Baixa o arquivo se ele existir.
- Lança erro se o caminho não existir.

## Regras do Serviço

- Arquivo inválido gera `InvalidFileException`.
- Falha de escrita gera `StorageWriteException`.
- O nome armazenado é UUID com extensão original quando possível.
- O diretório é montado a partir de `context/ref_type/ref_id` sanitizados.
- O cleanup tenta remover os arquivos já gravados antes de propagar a exceção.

## Fluxo Recomendado

1. Validar o contrato de entrada no `FormRequest`.
2. Montar `ctx` com metadados estáveis do recurso.
3. Chamar `storeOne` ou `storeMany`.
4. Persistir no banco apenas os metadados retornados.
5. Em ações transacionais, limpar os arquivos gravados em caso de falha posterior.

## Pontos de Atenção

- Não misturar o nome físico do arquivo com identificadores de domínio sem sanitização.
- Não confiar em nome original para path de storage.
- Não persistir arquivo sem gravar metadados mínimos de rastreio.

## Checklist

- O `ctx` tem `context`, `ref_type` e `ref_id`?
- O arquivo foi validado antes de chamar o serviço?
- O fluxo trata cleanup em caso de erro?
- O download/removal usa o disco e path retornados pelo serviço?
