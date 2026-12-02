# Mini Transcrify

![CI](https://github.com/SEU_USUARIO/mini-transcrify/actions/workflows/ci.yml/badge.svg)

A REST API for audio transcription, built with Laravel. Users sign up, receive a balance of transcription minutes, upload audio files and get the text back. The transcription provider sits behind an interface: a fake provider for development and tests, and the OpenAI speech-to-text API in real use.

## Stack

- PHP 8.4, Laravel 13
- MySQL 8.4 (SQLite in memory for the test suite)
- Laravel Sanctum (token authentication)
- ffmpeg / ffprobe (audio duration)
- Pest, Larastan (PHPStan level 6), Laravel Pint
- Docker Compose: `app` (php-fpm), `web` (nginx), `db` (MySQL)
- GitHub Actions

## Features

- Registration, login and logout with personal access tokens.
- Audio upload (mp3, wav, m4a, ogg, up to 25 MB).
- Each upload is measured with `ffprobe` before anything is stored or sent to the provider. If the balance does not cover it, the upload is refused with `422`.
- Synchronous transcription, with minutes charged after the provider succeeds. Each minute started is charged in full, so 61 seconds cost 2 minutes.
- Listing with pagination and a `status` filter (`pending`, `processing`, `done`, `failed`).
- Viewing and deleting your own transcriptions. Deleting removes the database record and the audio file.
- Retrying a failed transcription.
- Uploads and retries are rate limited to 10 per minute per user.

## Running locally

Requirements: Docker with Compose.

```bash
git clone https://github.com/SEU_USUARIO/mini-transcrify.git
cd mini-transcrify

docker compose up -d --build

docker compose exec app composer install
docker compose exec app cp .env.example .env
docker compose exec app php artisan key:generate
```

`.env.example` defaults to SQLite. To use the MySQL container, edit `src/.env` and set:

```
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=laravel
DB_PASSWORD=secret
```

These are the throwaway local credentials defined in `compose.yaml`. Then create the tables:

```bash
docker compose exec app php artisan migrate
```

The API is now available at `http://localhost:8080/api`. Your first requests:

```bash
# Register; the response contains a token
curl -sS -X POST http://localhost:8080/api/register \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"name":"Ana","email":"ana@example.com","password":"secret1234"}'

# Upload an audio file with that token
curl -sS -X POST http://localhost:8080/api/transcriptions \
  -H "Accept: application/json" -H "Authorization: Bearer YOUR_TOKEN" \
  -F "audio=@/path/to/audio.mp3"
```

### Choosing the transcriber

| Variable | Default | Meaning |
| --- | --- | --- |
| `TRANSCRIBER_DRIVER` | `fake` | `fake` returns a fixed text and costs nothing. `openai` calls the OpenAI API. |
| `OPENAI_API_KEY` | empty | Required when the driver is `openai`. |
| `OPENAI_TRANSCRIPTION_MODEL` | `gpt-transcribe` | Model sent to the OpenAI API. |
| `FRONTEND_URL` | `http://localhost:5173` | The only origin allowed by CORS. |

After changing `.env`, run `docker compose exec app php artisan config:clear`.

## Quality checks

```bash
docker compose exec app composer check
```

This runs, in order and stopping at the first failure:

1. Pint in `--test` mode (code style).
2. PHPStan with Larastan at level 6.
3. The Pest test suite.

CI runs the same command on every push to `main` and on every pull request. The tests use SQLite in memory, `Storage::fake()`, `Process::fake()` for `ffprobe` and `Http::fake()` for OpenAI. That is why CI needs neither MySQL, ffmpeg nor an API key.

Coverage, with PCOV installed in the Docker image:

```bash
docker compose exec app php artisan test --coverage --min=80
```

## Endpoints

All endpoints are under `/api`. Every route except register and login requires `Authorization: Bearer <token>`.

| Method | Path | Description |
| --- | --- | --- |
| `POST` | `/register` | Create a user. Returns `user` and `token` (`201`). |
| `POST` | `/login` | Returns `user` and `token`. |
| `POST` | `/logout` | Revokes the token used in the request. |
| `GET` | `/me` | The authenticated user, including `minutes_balance`. |
| `GET` | `/user` | Laravel's default route; same content as `/me`. |
| `GET` | `/transcriptions` | Your transcriptions, newest first, 20 per page. Optional `?status=done` (or `pending`, `processing`, `failed`). |
| `POST` | `/transcriptions` | Multipart upload with field `audio`. Measures, transcribes and charges. Returns `201`. Rate limited. |
| `GET` | `/transcriptions/{id}` | One of your transcriptions. |
| `DELETE` | `/transcriptions/{id}` | Deletes the record and the file (`204`). Not allowed while `processing`. |
| `POST` | `/transcriptions/{id}/retry` | Reprocesses a `failed` transcription. Rate limited. |

A transcription looks like this:

```json
{
  "data": {
    "id": 12,
    "original_filename": "meeting.mp3",
    "status": "done",
    "duration_seconds": 96,
    "text": "…",
    "error": null,
    "created_at": "2026-12-02T19:36:46.000000Z",
    "can_delete": true
  }
}
```

The internal storage path is never exposed.

## Architecture decisions

**The transcriber is a contract, and the environment picks the implementation.** The application depends on `App\Contracts\Transcriber`, never on a provider. `TranscriptionServiceProvider` is the only place that reads `TRANSCRIBER_DRIVER` and binds either `FakeTranscriber` or `OpenAiTranscriber`. Changing provider means writing one class and adding one `match` arm. The default is `fake`, so a missing variable costs nothing.

**Duration is measured before transcribing.** `AudioDuration` runs `ffprobe` through Laravel's `Process` facade, with arguments passed as an array, so a file name cannot inject a shell command. The upload is refused early when the balance does not cover the audio. This means the paid API is never called for a user who cannot pay. We charge for the duration we measured and stored, not for whatever a provider reports. The measured duration is rounded to the *nearest* second, with a minimum of 1. MP3 encoders pad the last frame with silence, so a 3:00 file reads as 180.072 s, and rounding seconds up would bill a 3-minute file as 4 minutes. Rounding up happens in one place only: `Billing`, on minutes.

**The balance is debited in a locked transaction.** `ProcessTranscription` debits the balance and marks the transcription `done` inside one `DB::transaction`. It reads the user row with `lockForUpdate()`, so two transcriptions finishing at the same time cannot both spend the same minutes. The upload check is the fast path; this second check is the guarantee. If anything fails, the model is reloaded with `refresh()` before being marked `failed`. A rollback restores the database, but not the object in memory, and without the reload the response could deliver text that was never paid for. A regression test covers both ways this could happen.

**Other users' resources return 404, not 403.** The policy denies access to another user's transcription with `denyAsNotFound()`. A global exception renderer gives every API 404 the same body, so an existing ID that belongs to someone else cannot be told apart from an ID that does not exist. A `403` is used only when the owner may not perform an action right now, such as deleting while `processing`.

**Business errors and technical errors are kept apart.** A business failure, such as an insufficient balance, shows its message to the client. A technical failure, such as a provider error or a bad key, is logged with the full exception, and the client gets a generic message.

## Error responses

Every error under `/api` is JSON, whether or not the request sends `Accept: application/json`. The body always has a `message` field.

| Status | When it happens | Body |
| --- | --- | --- |
| `401` | Missing, invalid or revoked token. | `{"message":"Unauthenticated."}` |
| `403` | You own the transcription, but the action is not allowed in its current state (deleting while `processing`). | `{"message":"A transcrição está sendo processada e não pode ser apagada agora."}` |
| `404` | The ID does not exist **or** belongs to another user. Both cases return the same body on purpose. | `{"message":"Not Found."}` |
| `409` | Retrying a transcription that is not `failed`. | `{"message":"Só é possível reprocessar transcrições que falharam."}` |
| `422` | Validation failed. Examples: wrong file type, file over 25 MB, unreadable audio, balance too low for the audio, invalid `status` filter, duplicated email, wrong credentials. | `message` plus an `errors` object keyed by field (see below). |
| `429` | More than 10 uploads or retries per minute for the same user. Sent with `Retry-After` (seconds to wait) and `X-RateLimit-Remaining: 0`. Both headers are exposed to browsers through CORS. | `{"message":"Too Many Attempts."}` |
| `500` | Unexpected server error. With `APP_DEBUG=false`, no details are exposed. | `{"message":"Server Error"}` |

Validation error example (`422`):

```json
{
  "message": "Saldo insuficiente: este áudio usa 4 min e o seu saldo é 1 min.",
  "errors": {
    "audio": ["Saldo insuficiente: este áudio usa 4 min e o seu saldo é 1 min."]
  }
}
```

A transcription that fails *after* it was accepted is not an HTTP error. The upload still returns `201`, and the transcription comes back with `"status": "failed"` and a message in `error`:

- **Business failure** (the balance ran out between upload and debit): the `error` field explains it.
- **Technical failure** (provider error, invalid key): the client gets a generic message, and the details go to the application log.

Production reminder: set `APP_DEBUG=false`. With `true`, a `500` returns the full stack trace, including file paths and code.

## Frontend integration

- **CORS:** only the origin in `FRONTEND_URL` is allowed (default `http://localhost:5173`), and only for `api/*`. Authentication uses the `Authorization` header, not cookies, so `supports_credentials` is `false`.
- **`can_delete`:** each transcription includes `can_delete`, computed from the same policy that `DELETE` enforces. The UI can show or hide the delete button without duplicating the rule.
