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

## Pendências
- **Transcrição real não testada:** não há chave da OpenAI neste ambiente. O Bruno precisa rodar a verificação 3 do roteiro com a chave dele e uma nota de voz curta.
- **Nome do modelo não conferido:** o `gpt-transcribe` veio do roteiro e não foi validado contra a API, porque o teste com chave inválida para no 401, antes de olhar o modelo. Se a OpenAI responder erro de modelo, ajuste `OPENAI_TRANSCRIPTION_MODEL`.
- **Timeout do Nginx:** a transcrição ainda roda dentro da requisição. Áudios que levem mais de 60 s para transcrever terminam em `504`, até a fase de filas.
