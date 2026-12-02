# Transcritor da OpenAI escolhido pelo ambiente (etapa 3)

## O que foi pedido e por quê
- **Transcritor real:** criar o `OpenAiTranscriber`, que envia o áudio para `POST https://api.openai.com/v1/audio/transcriptions`.
- **Escolha pelo `.env`:** `TRANSCRIBER_DRIVER=fake` ou `openai`. O falso continua sendo usado no desenvolvimento e nos testes, e o real só quando configurado.
- **Erros separados:** o cliente só vê a mensagem dos erros de negócio, como o saldo insuficiente. Os erros técnicos, como API fora do ar ou chave inválida, viram uma mensagem genérica para o cliente, e o detalhe vai para o log.

## O que mudou
- **`src/config/services.php`:** novas chaves `openai.key`, `openai.transcription_model` (padrão `gpt-transcribe`) e `transcriber.driver` (padrão `fake`).
- **`src/.env.example`:** `TRANSCRIBER_DRIVER=fake`, `OPENAI_API_KEY=` e `OPENAI_TRANSCRIPTION_MODEL=gpt-transcribe`, sem segredo. As mesmas linhas foram acrescentadas ao `src/.env` local, que não vai para o Git.
- **`src/app/Services/Transcription/OpenAiTranscriber.php`:** usa o HTTP client com token, timeout de 120 s, upload em stream e `throw()` para respostas 4xx/5xx.
- **`src/app/Providers/TranscriptionServiceProvider.php`:** o binding virou uma closure com `match` no driver. Com `openai` e a chave vazia, lança um erro claro.
- **`src/app/Exceptions/InsufficientBalanceException.php`:** exceção própria para saldo insuficiente.
- **`src/app/Actions/ProcessTranscription.php`:**
  - Lança `InsufficientBalanceException` e devolve a mensagem dela ao cliente.
  - Qualquer outro erro vai para o log com `Log::error`, e o cliente recebe "Não foi possível transcrever o áudio. Tente novamente mais tarde.".
  - O `refresh()` foi para o método `markAsFailed()`.

## Deploy
Defina `TRANSCRIBER_DRIVER` e `OPENAI_API_KEY` no ambiente e rode `php artisan config:clear` (ou `config:cache` em produção).

## Como foi testado
- **Sem driver definido:** o container entrega o `FakeTranscriber`.
- **`openai` com a chave vazia:** `RuntimeException` com "TRANSCRIBER_DRIVER=openai, mas OPENAI_API_KEY está vazia.".
- **`openai` com chave preenchida:** o container entrega o `OpenAiTranscriber`.
- **Upload com `OPENAI_API_KEY=sk-invalida`, contra a OpenAI de verdade:**
  - A resposta foi `201`, com `status: failed` e a mensagem genérica, sem detalhe da OpenAI. O saldo não mudou.
  - O `storage/logs/laravel.log` registrou "Falha ao processar transcrição", com o `transcription_id` e o `RequestException` 401.
- **Volta ao padrão:** o `.env` voltou para `TRANSCRIBER_DRIVER=fake` com a chave vazia. O `src/.env` está no `.gitignore`.

## Verificação com a chave real (feita depois)
O Bruno configurou a chave dele no `.env` com `TRANSCRIBER_DRIVER=openai`. O primeiro upload foi uma faixa de música de 272 s, e voltou `done` com o texto **vazio**: a OpenAI respondeu 200, e não houve erro nem log. Para descobrir se era falha da integração ou falta de fala no áudio, foram feitos dois testes com um áudio de 3,8 s de fala, gerado com o `say` do macOS:
- **Chamada direta à API:** `HTTP 200`, com `{"text":"Olá, esse é um teste de transcrição do Mini Transcrify.","languages":[{"code":"pt"}],"usage":{"type":"duration","seconds":4}}`. Isso confirma que o modelo `gpt-transcribe` é aceito e que o texto vem no campo `text`.
- **Pela API do projeto, com o usuário Leo:** `201`, `status: done`, `duration_seconds: 4`, o texto correto, e 1 minuto debitado (de 58 para 57), em cerca de 1,1 s.

Conclusão: a integração funciona. O texto vazio veio de uma faixa sem fala.

**Decisão do Bruno sobre áudio sem fala:** fica como está. O texto vazio é um resultado válido: a transcrição vira `done` e os minutos são cobrados, porque a chamada à OpenAI também é cobrada.

## Pendências
- **Timeout do Nginx:** a transcrição ainda roda dentro da requisição. Áudios que levem mais de 60 s para transcrever terminam em `504`, até a fase de filas.
