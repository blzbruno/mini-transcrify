# API pronta para o React (etapa 9)

## O que foi pedido e por quê
Resolver os três pontos em que o primeiro front costuma travar:
- **CORS:** o navegador bloqueia chamadas de `localhost:5173` para `localhost:8080`.
- **`can_delete`:** o front sabe se mostra o botão de excluir sem repetir a regra da Policy.
- **Erro sempre em JSON:** um `fetch` que esquece o `Accept` não deve receber HTML nem redirecionamento.

Além disso, documentar o formato dos erros no README.

## O que mudou
- **`src/config/cors.php`:** publicado com `config:publish cors`. Ficou assim:
  - só `api/*`;
  - origem única vinda de `FRONTEND_URL`;
  - expõe `Retry-After` e `X-RateLimit-Remaining`;
  - `supports_credentials: false`.
- **`src/.env.example`:** `FRONTEND_URL=http://localhost:5173`. A mesma linha foi acrescentada ao `src/.env` local.
- **`src/app/Http/Resources/TranscriptionResource.php`:** campo `can_delete`, que consulta a Policy com `can('delete', ...)`.
- **`src/bootstrap/app.php`:**
  - O `shouldRenderJsonWhen` **já existia**, e só ganhou um comentário.
  - **Correção nova:** `$middleware->redirectGuestsTo(...)` devolve `null` em `api/*`. Ver a próxima seção.
- **`src/tests/Feature/FrontendReadinessTest.php`:** 4 testes:
  - o preflight com a origem do front;
  - a origem desconhecida nunca é devolvida;
  - o `can_delete` é `true` em `done` e `false` em `processing`;
  - o 401 sai em JSON sem `Accept`.
- **`README.md`:**
  - tabela de erros (401, 403, 404, 409, 422, 429, 500), com o corpo real de cada um;
  - explicação de falha depois do upload (`201` com `status: failed`);
  - seção de integração com o front;
  - `FRONTEND_URL` na tabela de variáveis;
  - `can_delete` no exemplo de resposta.

## Bug encontrado pelo teste
O teste "answers errors in JSON even without the Accept header" falhou com **500**, e não 401. O mesmo acontecia na API real, com `curl http://localhost:8080/api/me`.

**Causa:** sem o `Accept`, o middleware `Authenticate` calcula a URL de redirecionamento com `route('login')` antes de o erro virar resposta. A rota não existe, e o resultado era `RouteNotFoundException: Route [login] not defined`. O `shouldRenderJsonWhen` não ajuda, porque só age na renderização, que acontece depois.

**Correção:** `redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : route('login'))`. Assim o `AuthenticationException` segue sem destino de redirecionamento e é renderizado como JSON 401.

## Branch
A `feature/api-para-frontend` foi criada a partir da `docs/readme`, e não da `main`. O README ainda não passou pelo merge, porque o repositório não está no GitHub, e esta etapa atualiza a seção de erros dele.

## Como foi testado
- **Suíte:** `composer check` com Pint `PASS`, PHPStan nível 6 `[OK] No errors` e 33 testes passando (82 assertions).
- **Preflight pelo curl:** `HTTP/1.1 204 No Content` e `Access-Control-Allow-Origin: http://localhost:5173`.
- **Erro sem `Accept`:** `curl -i http://localhost:8080/api/me` deu `HTTP/1.1 401 Unauthorized` com `{"message":"Unauthenticated."}`. Antes da correção, dava 500.
- **Tabela de erros do README:** cada status foi provocado na API real com `APP_DEBUG=false`. O `.env` foi restaurado depois.
  - **401:** chamada sem token.
  - **404:** id alheio e id inexistente, com o corpo idêntico.
  - **422:** filtro inválido.
  - **403:** exclusão em `processing`.
  - **409:** retry de uma transcrição `done`.
  - **429:** o 11º retry no mesmo minuto, com `Retry-After: 60`.
  - **500:** driver `openai` com a chave vazia, que respondeu `{"message":"Server Error"}`.
