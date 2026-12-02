# Front: detalhe, exclusão e reprocessamento (etapa 13)

## O que foi pedido e por quê
- **Tela de detalhe** em `/transcriptions/:id`, com o texto completo e um botão de copiar.
- **Exclusão** com diálogo de confirmação. O botão só aparece quando `can_delete` permite: a Policy decide, e o front só lê a resposta.
- **Reprocessamento** de uma transcrição que falhou, tratando o 409 e o 422.
- **Polling:** enquanto houver transcrição `pending` ou `processing`, a tela consulta a API a cada 3 s, e para quando nada está em andamento. Fica pronto para a fase de filas.

## O que mudou (tudo em `frontend/`)
- **`src/lib/transcriptions-api.ts`:** `getTranscription`, `deleteTranscription`, `retryTranscription` e `isInProgress`.
- **`src/components/TranscriptionTable.tsx`:** o nome do arquivo virou um `<Link>` para o detalhe.
- **`src/pages/TranscriptionsPage.tsx`:** `refetchInterval` na lista.
- **`src/pages/TranscriptionDetailPage.tsx`** (novo): o detalhe, a cópia do texto, excluir com `AlertDialog`, reprocessar com `setQueryData` e o polling.
- **`src/main.tsx`:** rota `/transcriptions/:id` dentro do `ProtectedRoute`.

## Diferenças em relação ao roteiro
- **`AlertDialogTrigger` sem `asChild`:** o shadcn deste projeto usa o Base UI (estilo `base-nova`), e não o Radix. O Base UI não tem `asChild`; o equivalente é a prop `render={<Button ... />}`, o mesmo padrão que o `AlertDialogCancel` gerado já usa.
- **Botão de confirmar:** o `AlertDialogAction` recebeu `variant="destructive"` e `disabled` enquanto a exclusão está em andamento, para dois cliques não virarem dois `DELETE`.
- **Aviso do build:** o bundle passou de 500 kB (507 kB, 161 kB com gzip). É só um aviso do Vite, e não um erro. Dividir o código com `import()` fica para quando fizer diferença.

## Como foi testado
- **Build e lint:** `npm run build && npm run lint` sem erros.
- **No navegador** (Chromium headless pelo Playwright), com o `TRANSCRIBER_DRIVER=fake`:
  1. **Detalhe:** o clique no nome muda a URL para `/transcriptions/72` sem recarregar a página, e o texto aparece. "Copiar texto" mostra o aviso, e a área de transferência recebe o texto.
  2. **Endereço direto:** recarregar a página mantém o detalhe.
  3. **Outro usuário:** o id de outro usuário e um id inexistente mostram a mesma mensagem, "Transcrição não encontrada.".
  4. **Excluir:** "Cancelar" não faz nada. "Excluir" envia o `DELETE`, que responde `204`, mostra o aviso e volta para a lista, já sem o item.
  5. **`can_delete`:** com o status `processing` (alterado pelo tinker), o botão de excluir some e aparece "Em andamento. Esta tela atualiza sozinha.".
  6. **Polling:** foram 3 consultas em cerca de 7 s. Depois de mudar para `done` pelo tinker, o texto apareceu em 1,8 s, e nenhuma consulta foi feita nos 7 s seguintes.
  7. **Reprocessar** (status `failed` pelo tinker): "Tentar de novo" mostrou "Reprocessada." e o status "Concluída". O saldo caiu de 51 para 41, o que corresponde à duração de 10 min gravada pela factory.
  8. **409:** numa segunda aba aberta antes do reprocessamento, "Tentar de novo" mostrou "Só é possível reprocessar transcrições que falharam.", e a tela se atualizou para "Concluída".
