# Testes das regras que importam (etapa 5)

## O que foi pedido e por quê
Cobrir com testes as regras que, se quebrarem, viram vazamento de dado ou prejuízo:
- autorização entre usuários;
- 404 idêntico para id alheio e para id inexistente;
- bloqueio de exclusão durante o processamento;
- saldo insuficiente no processamento;
- o bug do rollback, com um teste de regressão;
- o transcritor da OpenAI, testado sem chamar a OpenAI.

## O que mudou
- **`src/tests/Feature/TranscriptionAuthorizationTest.php`:** 4 testes:
  - Um intruso recebe 404 no GET e no DELETE, e o registro continua no banco.
  - O id alheio e o id inexistente têm status e corpo idênticos.
  - Excluir durante `processing` dá 403.
  - A exclusão apaga o registro e o arquivo.
- **`src/bootstrap/app.php`:** um `render` de `HttpException` faz todo 404 em `api/*` responder `{"message":"Not Found."}`. Antes, o id inexistente vazava "No query results for model [App\Models\Transcription] 999999", e o id alheio respondia "Not Found". Comparando os dois, dava para descobrir quais ids existem e o nome da classe.
- **`src/tests/Feature/ProcessTranscriptionTest.php`:** 3 testes:
  - Saldo insuficiente no processamento resulta em `failed`, sem texto e sem débito.
  - Caminho 1 do bug: falha no evento `saving`.
  - Caminho 2 do bug: falha no evento `saved`.
- **`src/tests/Feature/OpenAiTranscriberTest.php`:** 2 testes, com `Http::preventStrayRequests()` e `Http::fake()`:
  - A chamada usa a URL e o token corretos e devolve o texto.
  - Uma resposta 401 vira `RequestException`.

## Diferença em relação ao roteiro
No roteiro, o teste do caminho 2 lança a exceção no evento `saved`. No Laravel 13, o `finishSave()` dispara o `saved` **antes** do `syncOriginal()`. Por isso, a simulação do roteiro deixava o objeto "sujo" e, na prática, repetia o caminho 1.

Comprovação: com `discardChanges()` no lugar do `refresh()`, o teste do roteiro **continuou passando** (3 passed). Ou seja, ele não protegia contra o bug.

Correção, só no teste: o listener chama `$t->syncOriginal()` antes de lançar a exceção. Com isso:
- com `discardChanges()`, o caminho 2 falha com "'Texto de exemplo gerado pelo transcritor falso.' is identical to null";
- com `refresh()`, passa.

## Como foi testado
- **O teste do id alheio falhou antes da correção:** o corpo trazia "No query results for model …" num caso e "Not Found" no outro. Depois do `render` no `bootstrap/app.php`, passou.
- **Suíte completa:** `docker compose exec app php artisan test` deu 20 passed (59 assertions).
- **O teste de regressão pega o bug:** a prova com `discardChanges()` está descrita na seção anterior. A action foi restaurada com o `refresh()`.
