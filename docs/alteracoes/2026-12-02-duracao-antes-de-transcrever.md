# Duração medida antes de transcrever (etapa 2)

## O que foi pedido e por quê
- **Medir antes:** a duração do áudio agora é medida com o `ffprobe` no upload, antes de salvar o arquivo e de chamar o transcritor.
- **Recusar na hora:** se o saldo não cobrir a duração, o upload é recusado com `422`. Com a OpenAI (etapa 3), isso evita pagar a API e só depois descobrir que faltava saldo.
- **Cobrar pelo que medimos:** a cobrança usa a duração medida e gravada no upload, e não a informada pelo fornecedor.

## O que mudou
- **`docker/php/Dockerfile`:** instala o `ffmpeg`, que traz o `ffprobe`, antes do `USER dev`.
- **`src/app/Support/Billing.php`:** a regra `minutesFor()`, com arredondamento para cima, num lugar só. O upload e o débito usam a mesma conta.
- **`src/app/Services/Audio/AudioDuration.php`:** roda o `ffprobe` pela facade `Process`, com os argumentos em array. Arquivo ilegível vira `RuntimeException`.
- **`src/app/Http/Controllers/TranscriptionController.php`:** o `store` mede o arquivo temporário e recusa com `422` no campo `audio` se a duração não puder ser lida ou se faltar saldo. A duração vai gravada em `duration_seconds`.
- **`src/app/Data/TranscriptionResult.php` e `FakeTranscriber`:** o DTO ficou só com `text`.
- **`src/app/Actions/ProcessTranscription.php`:** cobra pelo `duration_seconds` gravado, usando o `Billing`. A segunda checagem de saldo, com `lockForUpdate`, continua sendo a garantia.

## Deploy
A imagem precisa ser reconstruída com `docker compose up -d --build app`. Não há migration.

## Como foi testado
Contra a API real, com áudios de silêncio gerados pelo ffmpeg:
- **Medição:** o `AudioDuration` mediu o áudio de 180 s como **181**. O ffprobe lê 180,072 s, e o `ceil()` arredonda para cima.
- **Upload que cabe no saldo:** com saldo 2, o áudio de 30 s resultou em `201` e `done`, com `duration_seconds: 31` (o ffprobe leu 30,096 s). O saldo foi para 1.
- **Upload recusado por saldo:** com saldo 1, o áudio de 180 s resultou em `422`, com "Saldo insuficiente: este áudio usa 4 min e o seu saldo é 1 min.". A contagem de transcrições e de arquivos em disco não mudou.
- **Arquivo ilegível:** um WAV corrompido resultou em `422`, com "Não foi possível ler a duração do áudio.".

O saldo do usuário de teste voltou para 60.

## Pendências
- **Decisão do Bruno sobre o arredondamento:** o MP3 completa o último bloco de áudio com silêncio. Por isso o ffprobe mede alguns milissegundos a mais (180 s viram 180,072 s), e o `ceil()` em segundos transforma isso em 181 s. Um áudio de exatamente 3 min acaba **cobrado como 4 min**. Uma alternativa é usar `round()` em vez de `ceil()` no `AudioDuration`, mantendo o arredondamento para cima só no `Billing`, em minutos. O código atual segue o roteiro.
