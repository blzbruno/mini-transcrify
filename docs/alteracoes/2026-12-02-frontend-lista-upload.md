# Front: lista e upload com TanStack Query (etapa 12)

## O que foi pedido e por quê
- **Lista vinda da API**, com o filtro `?status=` e a paginação do Laravel.
- **Cabeçalho** com o nome e o saldo de minutos (`GET /api/me`).
- **Upload** com barra de progresso, validação no navegador e as mensagens da API (422 e 429).
- **Troca de usuário:** nenhum dado do usuário anterior pode aparecer.
- **Por que o TanStack Query:** carregamento, erro, cache e recarga prontos, sem `useEffect` por tela. Depois do upload, `invalidateQueries` em `['transcriptions']` e `['me']` faz a lista e o saldo se atualizarem sozinhos.

## O que mudou (tudo em `frontend/`)
- **Dependências:** `@tanstack/react-query`, `@tanstack/react-query-devtools` (dev), `sonner`, e os componentes `progress`, `skeleton` e `sonner` do shadcn.
- **`src/main.tsx`:** `QueryClient` sem novas tentativas para 4xx, `QueryClientProvider` por fora do `AuthProvider`, `<Toaster />` e o painel do TanStack.
- **`src/auth/AuthProvider.tsx`:** `startSession()` concentra toda troca de usuário (entrar, cadastrar, sair e 401) e faz `queryClient.clear()`.
- **`src/types.ts`:** tipo `Paginated<T>`.
- **`src/lib/transcriptions-api.ts`:** `getMe`, `listTranscriptions` e `uploadTranscription`, este com `XMLHttpRequest` por causa do progresso de envio.
- **`src/components/AccountHeader.tsx`:** nome, saldo e o botão "Sair", que saiu da página.
- **`src/components/UploadCard.tsx`:** validação de extensão e tamanho, barra de progresso, toasts e as mensagens de erro.
- **`src/pages/TranscriptionsPage.tsx`:** lista com `useQuery`, filtro, paginação com `keepPreviousData` e os estados de carregando, erro e dados.
- **`src/mock-data.ts`:** apagado.

## Diferenças em relação ao roteiro
- **`src/components/ui/sonner.tsx`:** o shadcn gerou o componente usando o `useTheme` do `next-themes`, que o projeto não usa. Passou a usar o `useTheme` do `ThemeProvider` do template, e o `next-themes` foi desinstalado.
- **`AuthProvider`:** o `useEffect` que registra o handler do 401 ficou sem array de dependências. Com `[]`, o lint (`exhaustive-deps`) apontaria o `startSession` faltando. Registrar de novo a cada renderização é só trocar uma variável.
- **Bug corrigido no `UploadCard`:**
  - **Problema:** o roteiro limpava o `<input type="file">` só no `onSuccess`. Depois de um 422 ou 429, escolher o **mesmo arquivo** de novo não fazia nada, porque o navegador só dispara `change` quando o valor muda. O teste automatizado travou exatamente aí.
  - **Correção:** a limpeza foi para o `onSettled`, que roda no sucesso e no erro.

## Como foi testado
- **Build e lint:** `npm run build && npm run lint` limpos.
- **No navegador** (Chromium headless pelo Playwright), com um usuário de teste com 24 transcrições criadas pela factory:
  1. **Lista:** mostra 20 linhas, as mesmas da API (`total: 24`). O cabeçalho mostra "saldo: 60 min".
  2. **Paginação e filtro:** "Próxima" busca `?page=2`, com 4 linhas. "Com erro" busca `?page=1&status=failed`, com 3 linhas.
  3. **Upload** do `audio-5s.mp3`: aparece "Transcrevendo...", depois o toast "enviado", e o item vai para o topo. O saldo foi de 60 para 59 sem recarregar a página.
  4. **Validação no navegador:** um `.pdf` mostra "Formato não aceito..." e não sai nenhuma requisição.
  5. **Saldo 0** (alterado pelo tinker): aparece "Saldo insuficiente: este áudio usa 1 min e o seu saldo é 0 min.".
  6. **Limite de envios:** com envios seguidos do mesmo arquivo, veio `429` com `Retry-After: 54`, e a tela mostrou "Muitos envios seguidos. Tente de novo em 54 segundos.".
  7. **Troca de usuário:** com A saindo e B entrando, nenhuma linha de A foi desenhada durante a troca (conferido com um `MutationObserver`).
  8. **Token apagado no servidor:** com o token apagado e uma troca de filtro, a tela voltou para `/login` e o `localStorage` ficou vazio. Apaguei só os tokens do usuário de teste, e não todos como no roteiro, para não derrubar outras sessões.
- **Durante os testes:** o `TRANSCRIBER_DRIVER` do `src/.env` ficou em `fake`, para não gastar a OpenAI.

## Pendências
- **Dados de teste:** os usuários de teste `front+...@mini-transcrify.test` e as transcrições deles ficaram no MySQL de desenvolvimento.
