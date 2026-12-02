# Collection do Postman para testar a API

## O que foi pedido e por quê
Uma collection do Postman para testar a API pelo app ou pelo terminal, sem montar as requisições à mão.

## O que mudou
- **`postman/collections/mini-transcrify.postman_collection.json`** (formato v2.1): 18 requisições em 4 pastas, na ordem de execução. Cada uma tem testes automáticos e uma descrição.
  1. **Autenticação:**
     - Registra um usuário novo a cada execução (`postman+<timestamp>@mini-transcrify.test`) e salva o token.
     - Faz login.
     - Tenta o login com senha errada (422).
     - Consulta o `/me` e guarda o saldo.
  2. **Transcrições:**
     - Upload do áudio de 5 s, que precisa voltar `done`, com 5 s medidos, sem `path` e com `can_delete`.
     - Saldo depois do upload (debitou 1 min).
     - Listagem.
     - Filtro `status=done`.
     - Filtro inválido (422).
     - Ver a transcrição.
     - Retry de uma transcrição concluída (409).
     - Apagar (204).
     - Ver a transcrição apagada (404).
  3. **Erros:**
     - Upload de um arquivo que não é áudio (422).
     - Id inexistente (404 `{"message":"Not Found."}`).
     - Chamada sem token e sem `Accept` (401 em JSON).
  4. **Encerrar sessão:** logout (204), e depois o token revogado recebe 401.
- **Autenticação da collection:** Bearer `{{token}}`, definido uma vez na collection. As requisições de registro e login usam `noauth`.
- **`postman/environments/local.postman_environment.json`:** só `baseUrl = http://localhost:8080/api`. Nenhuma senha ou token fica salvo em arquivo. O usuário de teste e a senha descartável dele são criados no script de pré-requisição do registro.
- **`postman/fixtures/audio-5s.mp3`** (5 s de silêncio, gerado com o ffmpeg, 5,3 KB) e **`postman/fixtures/nao-e-audio.txt`:** os arquivos usados nos uploads.

## Como usar
- **No app:** importe a collection e o ambiente, selecione "Mini Transcrify - Local" e rode a collection com o Runner. Se o arquivo do upload aparecer em vermelho, selecione-o de novo ou configure a pasta `postman/` como working directory.
- **No terminal, a partir da raiz do repositório:**

  ```
  postman collection run postman/collections/mini-transcrify.postman_collection.json -e postman/environments/local.postman_environment.json --working-dir postman
  ```

  A API precisa estar no ar, com `TRANSCRIBER_DRIVER=fake`.

## Como foi testado
Rodei a collection duas vezes seguidas com o Postman CLI 1.74 contra a API local. Nas duas, foram 18 requisições e 39 asserções, sem nenhuma falha. A segunda execução confirma que a collection pode ser repetida, porque o e-mail é único a cada vez.

## Observações
- **Dados no banco:** cada execução deixa um usuário de teste no MySQL de desenvolvimento. A transcrição criada é apagada pela própria collection.
- **Retry com sucesso não coberto:** o caminho de sucesso do retry precisa de uma transcrição `failed`, o que não dá para provocar pela API com o transcritor falso. Esse caminho está coberto pelo `RetryTranscriptionTest`, do Pest.
