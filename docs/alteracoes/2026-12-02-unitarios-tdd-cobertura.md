# Testes unitários, TDD e cobertura (etapa 6)

## O que foi pedido e por quê
- **Testes unitários:** cobrem a regra de cobrança com datasets, sem banco nem HTTP.
- **Reprocessar em TDD:** `POST /api/transcriptions/{transcription}/retry` reprocessa uma transcrição que falhou. Foi feito em TDD, com um commit por fase (vermelho, verde, refatoração).
- **Cobertura com PCOV:** o relatório mostra o que nenhum teste exercita.

## O que mudou, por commit
1. **`test: retry transcription (red)`:**
   - `src/tests/Unit/BillingTest.php`, com 5 casos de borda em dataset.
   - `src/tests/Feature/RetryTranscriptionTest.php`, com 4 testes.
2. **`feat: retry failed transcriptions (green)`:**
   - `TranscriptionPolicy::retry`: um usuário que não é o dono recebe 404, e um status diferente de `failed` recebe 409 com "Só é possível reprocessar transcrições que falharam.".
   - `TranscriptionController::retry`: checa o saldo (422 no campo `audio`), limpa o `error`, volta para `pending` e reprocessa.
   - Rota `transcriptions.retry`, com `throttle:uploads`.
3. **`refactor: extract balance check (refactor)`:** a checagem de saldo, que estava igual no `store` e no `retry`, virou o método privado `ensureBalanceCovers(User $user, int $seconds)`.
4. **Este commit:** o `docker/php/Dockerfile` instala e habilita o PCOV.

## Deploy
Reconstruir a imagem com `docker compose up -d --build app`.

## Como foi testado
- **`BillingTest`:** 5 passed.
- **Fase vermelha:** 3 dos 4 testes do retry falharam com 404 no lugar de 200, 409 e 422. O roteiro esperava 4 falhas. O teste "hides another user transcription" **passou na fase vermelha**, porque a rota não existia e qualquer rota inexistente responde 404. Ele passava pelo motivo errado.
- **Fase verde:** os 4 passaram. Para provar que o teste do intruso agora vale pelo motivo certo, tirei temporariamente a checagem de dono da `Policy::retry`, e o teste falhou ("Expected 404 but received 422"). A Policy foi restaurada.
- **Refatoração:** a suíte completa deu 29 passed (75 assertions) antes e depois.
- **Cobertura:**
  - `php artisan test --coverage` deu **89,4%** no total.
  - `--min=80` passou.
  - Pontos cegos do relatório: o login com sucesso e o logout no `AuthController`; o caminho do arquivo ilegível no `store`; o `show` do dono; e o `openAi()` do `TranscriptionServiceProvider`.

## Pendências
- **Pontos cegos sem testes:** os pontos cegos listados acima ainda não têm testes.
