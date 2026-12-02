# Front: cliente da API e autenticação (etapa 11)

## O que foi pedido e por quê
- **Uma função única para chamar a API** (`apiFetch`): põe o `Accept`, o token e trata os erros num lugar só.
- **Login e cadastro de verdade**, ligados a `POST /api/login` e `POST /api/register`.
- **Rotas** `/login`, `/register` e `/`, esta protegida: sem token, vai para o login.
- **Sair**, revogando o token na API.

## O que mudou (tudo em `frontend/`)
- **`.env.example`** com `VITE_API_URL=http://localhost:8080/api`, copiado para `.env`. O `.gitignore` passou a ignorar o `.env`.
- **`src/vite-env.d.ts`:** tipa a `VITE_API_URL`.
- **`src/types.ts`:** tipos `User` e `AuthResponse`.
- **`src/lib/api.ts`:** `apiFetch<T>`, `ApiError` (status, mensagem, erros por campo, `Retry-After`), o token no `localStorage` e o gancho para o 401.
- **`src/lib/auth-api.ts`:** `login`, `register` e `logout`.
- **`src/auth/AuthContext.ts`, `AuthProvider.tsx` e `ProtectedRoute.tsx`:** o token em Context, o 401 limpando a sessão e a rota de layout que protege as filhas.
- **`src/pages/LoginPage.tsx` e `RegisterPage.tsx`:** formulários controlados. O cadastro mostra cada erro da API embaixo do seu campo.
- **`src/pages/TranscriptionsPage.tsx`:** é o antigo `App.tsx` (apagado), agora com export nomeado e o botão "Sair".
- **`src/main.tsx`:** `createBrowserRouter`. O `ThemeProvider` do template foi mantido por fora.
- **Dependências:** `react-router`, e os componentes `input` e `label` do shadcn.

## Diferenças em relação ao roteiro
- O `ThemeProvider` que o template já tinha continua envolvendo a aplicação.
- O campo de senha do cadastro não tem `minLength`: a regra de 8 caracteres é do back, e o erro dele aparece embaixo do campo.

## Como foi testado
Com `npm run build && npm run lint` limpos, e no navegador (Chromium headless pelo Playwright) contra a API local:
1. `/` sem token redireciona para `/login`.
2. O cadastro entra direto na lista e grava `mini-transcrify-token` no `localStorage`.
3. Cadastro repetido com senha de 3 caracteres mostra os dois erros da API: "The email has already been taken." e "The password field must be at least 8 characters.".
4. Recarregar mantém o login.
5. "Sair" volta para `/login`, o `logout` vai com `Authorization: Bearer` e responde `204`, e o token some do `localStorage`.
6. Senha errada mostra "Credenciais inválidas." e o botão volta a ficar clicável.
7. Com `docker compose stop web`, o login mostra "Não foi possível conectar à API.". O `web` foi religado em seguida.

O CORS respondeu `Access-Control-Allow-Origin: http://localhost:5173`.
