# Cobrança de minutos

## O que foi pedido e por quê
Todo usuário começa com 60 minutos, mas até aqui nada debitava o saldo nem impedia transcrever sem saldo. Esta etapa fecha a regra de cobrança:
- **Minutos cobrados:** a duração, arredondada para cima (90 s = 2 min).
- **Quando debitar:** só depois de a transcrição dar certo.
- **Saldo insuficiente:** a transcrição vira `failed` com o motivo, e nada é debitado.

## O que mudou
`src/app/Actions/ProcessTranscription.php`:
- **Transação:** o débito do saldo e a gravação do `done` agora ficam dentro de `DB::transaction`. Ou as duas gravações acontecem, ou nenhuma.
- **Lock de linha:** o usuário é lido com `lockForUpdate()`. Assim, duas transcrições terminando ao mesmo tempo não leem o mesmo saldo.
- **Saldo insuficiente:** a action lança um `RuntimeException`, o que desfaz a transação. O `catch` grava `failed` e a mensagem.
- **Débito pelo banco:** `decrement('minutes_balance', $minutes)` faz a conta direto no banco.
- **`refresh()` no início do `catch`:** a transação desfaz o banco, mas não o objeto `$transcription` em memória. Sem essa linha, o texto vazava de dois jeitos. Se o `update()` falhasse antes de gravar, o `update()` do `catch` gravava o texto que ficou no objeto. Se gravasse e algo falhasse depois, ainda dentro da transação, o banco ficava correto, mas a resposta da API trazia o texto. O `refresh()` relê a linha do banco depois do rollback e cobre os dois casos. O `discardChanges()` só cobriria o primeiro.
- O controller não mudou.

## Migrations e deploy
Nenhuma migration nem passo extra de deploy.

## Como foi testado
Testado contra a API real (`localhost:8080`, MySQL de desenvolvimento), com o usuário `bruno@teste.com`:
1. **Débito normal:** com saldo 3, o upload voltou `done`, e o `/api/me` passou a mostrar `minutes_balance: 1`.
2. **Saldo insuficiente:** um segundo upload voltou `failed`, com "Saldo insuficiente: a transcrição usa 2 min e o saldo é 1 min.". O saldo continuou 1.
3. **Lock:** um processo travou a linha do usuário por 5 s. Um segundo processo, iniciado 1 s depois, esperou cerca de 4 s até o commit do primeiro. Sem a concorrência, a mesma leitura foi imediata.
4. **Rollback:** em SQLite em memória, forcei uma falha ao gravar o `done`, depois do débito. O saldo continuou intacto e a transcrição ficou `failed`.

   Na primeira versão, sem o `refresh()`, a transcrição desse teste ficou `failed`, mas com `text` e `duration_seconds` preenchidos. Foi isso que levou à correção.
5. **Correção do `refresh()`:** pela API real, troquei temporariamente o `update()` de dentro da transação por duas falhas simuladas:
   - **Caminho 1:** `fill()` seguido de exceção, ou seja, valores atribuídos sem salvar.
   - **Caminho 2:** `update()` seguido de exceção, ou seja, valores salvos e depois desfeitos.

   | Simulação | Resposta da API | Banco | Saldo |
   |---|---|---|---|
   | Caminho 1 com `refresh()` | `failed`, sem texto | `failed`, sem texto | inalterado |
   | Caminho 2 com `refresh()` | `failed`, sem texto | `failed`, sem texto | inalterado |
   | Caminho 2 com `discardChanges()` | `failed`, **com texto** | `failed`, sem texto | inalterado |
   | Caminho 1 com `discardChanges()` | `failed`, sem texto | `failed`, sem texto | inalterado |

   Com o código final restaurado, o caminho feliz continuou `done`, debitando 2 minutos.

Depois dos testes, o saldo do usuário de teste voltou para 60. As transcrições 5 a 11, criadas nesses testes, ficaram no banco de desenvolvimento.

## Pendências
- **Custo da API antes de saber o saldo:** com o transcritor real, a API já terá sido paga quando faltar saldo, porque a duração só vem na resposta. Isso deve ser resolvido na etapa da OpenAI, medindo a duração antes (com o ffprobe, por exemplo).
- **Testes automáticos:** não há testes no PHPUnit para esse fluxo.
