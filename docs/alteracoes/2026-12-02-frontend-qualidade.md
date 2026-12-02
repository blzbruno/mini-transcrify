# Front: testes, CI e Docker de produção (etapa 14)

## O que foi pedido e por quê
- **Testes do front** com Vitest e Testing Library, que procuram os elementos pelo que o usuário vê (texto, rótulo, papel), e não por classe CSS.
- **Job `frontend` no CI**, ao lado do `checks` do back: um PR que quebra o front não entra.
- **Imagem Docker de produção:** build multi-stage. O Node compila, e a imagem final só tem o Nginx e os arquivos estáticos, com fallback de SPA.

## O que mudou
- **`frontend/.nvmrc`** (novo, `22.15.0`, a versão da máquina): o roteiro dizia que ele vinha da etapa 10, mas não existia. O CI lê a versão dele, e o Vitest 5 exige Node 22.12 ou mais novo.
- **Dependências de dev:** `vitest` 5.1, `jsdom`, `@testing-library/react`, `@testing-library/jest-dom` e `@testing-library/user-event`. Os scripts `test` (`vitest run`) e `test:watch` foram para o `package.json`.
- **`frontend/vite.config.ts`:** a chave `test`, com `jsdom`, o setup e `VITE_API_URL=http://api.test`.
- **`frontend/src/test/setup.ts`** (jest-dom e `cleanup`) e **`render-with-providers.tsx`** (`QueryClient` novo por teste e sem retry, `AuthProvider` e `MemoryRouter`).
- **Testes:**
  - `StatusBadge.test.tsx`: um caso por status.
  - `TranscriptionTable.test.tsx`: o estado vazio, o link para o detalhe e a duração `1:36`.
  - `LoginPage.test.tsx`: o erro da API e o token salvo, com `vi.mock` no `auth-api`.
  - `UploadCard.test.tsx`: um arquivo de 30 MB é recusado sem chamar a API.
- **`.github/workflows/ci.yml`:** job `frontend` com `npm ci`, lint, testes e build (com uma `VITE_API_URL` qualquer).
- **`frontend/Dockerfile`, `frontend/nginx.conf` e `frontend/.dockerignore`:**
  - O build usa `node:22-slim` e a imagem final é `nginx:1.27-alpine`.
  - O Nginx tem o `try_files $uri /index.html` e cache de 1 ano em `/assets/`.

## Como foi testado
- **`npm run test`:** 4 arquivos e 9 testes passando.
- **Prova:** com "Concluída" trocada por "Pronta" no `StatusBadge`, falhou exatamente um caso ("mostra o rótulo de done"). Com o rótulo de volta, os 9 passam.
- **Job do CI simulado:** numa cópia limpa do `frontend/`, sem `node_modules`, `dist` e `.env`, passaram `npm ci`, `npm run lint`, `npm run test` (9 testes) e `npm run build` com `VITE_API_URL=https://api.exemplo.invalid`. O endereço aparece dentro do JS gerado.
- **Imagem:**
  - O build com `--build-arg VITE_API_URL=http://localhost:8080/api` gerou uma imagem de 76,8 MB.
  - `docker run --rm mini-transcrify-frontend node -v` falha com `node: not found`. A mensagem vem do entrypoint do Nginx, e não do "executable file not found" do roteiro, mas prova o mesmo: não há Node na imagem.
- **Fallback de SPA:**
  - Com o container na porta 5174 (a 5173 estava ocupada pelo `npm run dev`), `/`, `/login` e `/transcriptions/5` respondem `200 text/html`.
  - O asset com hash volta com `Cache-Control: max-age=31536000` e `public, immutable`.
  - Controle negativo: o mesmo container com uma conf sem o `try_files` responde **404** em `/transcriptions/5`. A conf foi montada por volume, sem editar o arquivo do projeto.
- **App servido pela imagem**, com Playwright: login, lista, upload e recarga do detalhe funcionaram. Como o CORS da API só libera a 5173, este teste na 5174 usou o Chromium com `--disable-web-security`. O CORS em si foi verificado na etapa 11.

## Pendências
- **Os dois jobs verdes no GitHub:** só dá para ver depois da publicação do repositório. Depois disso, acrescentar o status check `frontend` na proteção da `main`.
