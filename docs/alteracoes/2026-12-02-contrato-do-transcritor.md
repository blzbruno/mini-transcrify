# Contrato do transcritor

## O que foi pedido e por quê
As transcrições nasciam com status `pending` e ficavam assim. Agora elas são processadas por um transcritor falso, que devolve um texto fixo. O sistema passa a depender da interface `Transcriber`, e não de um fornecedor. Assim dá para desenvolver e testar sem gastar com API, e trocar de fornecedor muda só a classe registrada no container.

Depois, a pedido, o registro no container saiu do `AppServiceProvider` e foi para um provider próprio, o `TranscriptionServiceProvider`.

## O que mudou
- `src/app/Data/TranscriptionResult.php`: DTO imutável com `text` e `durationSeconds`.
- `src/app/Contracts/Transcriber.php`: interface com `transcribe(string $absolutePath): TranscriptionResult`.
- `src/app/Services/Transcription/FakeTranscriber.php`: implementação falsa, com texto fixo e 90 segundos.
- `src/app/Actions/ProcessTranscription.php`: muda o status para `processing` e depois para `done`. Se o transcritor lançar exceção, grava `failed` e a mensagem em `error`.
- `src/app/Providers/TranscriptionServiceProvider.php`: faz o `bind` de `Transcriber` para `FakeTranscriber`.
- `src/bootstrap/providers.php`: registra o `TranscriptionServiceProvider`. O Artisan também reescreveu a linha do `AppServiceProvider` com o nome completo da classe.
- `src/app/Http/Controllers/TranscriptionController.php`: o `store` recebe `ProcessTranscription` e o executa de forma síncrona depois de criar o registro.
- O `AppServiceProvider` ficou sem alterações.

## Migrations e deploy
Nenhuma migration. Não há passo extra de deploy além de publicar o código. Se o ambiente usar `php artisan config:cache` ou `optimize`, rode o comando de novo.

## Como foi testado
Um script fora do projeto rodou dentro do container `app`, com SQLite em memória e disco temporário. Ele enviou um WAV para `POST /api/transcriptions` usando um token do Sanctum:
- Com o `FakeTranscriber`, a resposta foi 201, com status `done`, o texto fixo e 90 segundos gravados.
- Com um transcritor que lança exceção, a resposta foi 201, com status `failed` e a mensagem gravada em `error`. O caminho absoluto recebido pelo transcritor apontava para um arquivo que existia.
- Depois da mudança para o `TranscriptionServiceProvider`, o container continuou resolvendo `FakeTranscriber`, e os dois cenários foram repetidos com o mesmo resultado.

## Pendências
- Não há testes no PHPUnit cobrindo esse fluxo.
- O `try/catch` da action não relança a exceção. A falha não vai para o log do Laravel e, na fase de filas, o job não seria tentado de novo. Revisar isso quando a action virar job.
- A API devolve ao cliente a mensagem original da exceção, no campo `error`. Antes de ligar um fornecedor real, trocar por uma mensagem genérica.
- O processamento roda dentro da requisição. A fase de filas vai trocar isso pelo despacho de um job.
