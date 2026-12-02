# Pest e os primeiros testes (etapa 4)

## O que foi pedido e por quê
- **Pest instalado:** os testes rodam num SQLite em memória. Até aqui, cada mudança exigia refazer os curls à mão.
- **Primeiros testes:** autenticação e upload. Agora o `php artisan test` confere essas regras em menos de um segundo.

## O que mudou
- **`src/composer.json` e `src/composer.lock`:**
  - Saiu o `phpunit/phpunit` direto.
  - Entraram o `pestphp/pest` (v5.3, que exige PHP 8.4, a versão do container) e o `pestphp/pest-plugin-laravel`.
  - O Pest traz o PHPUnit como dependência própria.
- **`src/tests/Pest.php`:** os testes de `Feature` estendem o `TestCase` e usam `RefreshDatabase`.
- **`src/phpunit.xml`:** além do SQLite em memória, que já existia, agora força `TRANSCRIBER_DRIVER=fake`.
- **`src/tests/Feature/AuthTest.php`:** 4 testes:
  - O registro devolve o token e grava a senha com hash.
  - O e-mail duplicado é recusado.
  - A resposta é idêntica para e-mail inexistente e para senha errada.
  - A rota protegida dá 401 sem token.
- **`src/tests/Feature/UploadTest.php`:** 5 testes, com `Storage::fake()` e `Process::fake()` simulando o ffprobe:
  - O upload resulta em `done`, cobra a duração medida e não expõe o `path`.
  - Um arquivo que não é áudio é recusado.
  - Um arquivo acima de 25 MB é recusado.
  - Sem saldo, o upload é recusado sem criar nem cobrar nada.
  - A listagem traz só as transcrições do usuário logado.

## Como foi testado
- **Resultado:** `docker compose exec app php artisan test` deu 11 passed (33 assertions) em 0,44 s. São os 2 exemplos do Laravel e os 9 novos.
- **MySQL intacto:** antes e depois da execução, o MySQL de desenvolvimento manteve as mesmas contagens (3 usuários, 24 transcrições).
- **O teste pega bug:** com o `$user->decrement(...)` comentado, o teste de cobrança falhou com "Failed asserting that 10 is identical to 8". Com a linha restaurada, voltou a passar.

## Pendências
- **Concorrência:** o SQLite ignora o `lockForUpdate`. A concorrência real não é coberta pelos testes.
