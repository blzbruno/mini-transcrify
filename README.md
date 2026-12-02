<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/assets/logo-on-dark.png">
  <img alt="miniTranscrify: a lightweight, open-source version of transcrify.com.br" src="docs/assets/logo-on-light.png" width="520">
</picture>

<p>
  <strong>Upload audio, get text back.</strong><br>
  A Laravel API and a React app for speech-to-text with per-minute billing.
</p>

<p>
  <a href="https://github.com/blzbruno/mini-transcrify/actions/workflows/ci.yml"><img alt="CI" src="https://github.com/blzbruno/mini-transcrify/actions/workflows/ci.yml/badge.svg"></a>
  <a href="LICENSE"><img alt="License: MIT" src="https://img.shields.io/badge/license-MIT-blue.svg"></a>
  <img alt="PHP 8.4" src="https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white">
  <img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white">
  <img alt="React 19" src="https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black">
  <img alt="TypeScript" src="https://img.shields.io/badge/TypeScript-6-3178C6?logo=typescript&logoColor=white">
  <img alt="PHPStan level 6" src="https://img.shields.io/badge/PHPStan-level%206-2a5ea7">
</p>

<p>
  <a href="#features">Features</a> ·
  <a href="#getting-started">Getting started</a> ·
  <a href="#api-reference">API reference</a> ·
  <a href="#architecture">Architecture</a> ·
  <a href="#testing-and-quality">Testing</a> ·
  <a href="#roadmap">Roadmap</a>
</p>

</div>

<br>

<p align="center">
  <img alt="Transcriptions list with upload, status filters and remaining balance" src="docs/assets/screenshot-list.png" width="720">
</p>

## About

miniTranscrify is a lightweight, open-source version of [transcrify.com.br](https://transcrify.com.br): the core of a transcription product, small enough to read in an afternoon. Users sign up, receive a balance of transcription minutes, upload audio files and get the text back. Each upload is measured before it is processed, and the balance is charged in a locked database transaction.

The transcription provider sits behind an interface. A fake provider is used for development and tests, so nothing is spent and no API key is needed. In real use, the OpenAI speech-to-text API is selected with one environment variable.

The project is a monorepo:

| Directory | What it is |
| --- | --- |
| [`src/`](src) | Laravel 13 REST API, authenticated with Sanctum tokens. |
| [`frontend/`](frontend) | React 19 + TypeScript single-page app, built with Vite. |
| [`docker/`](docker) | PHP-FPM and Nginx images for local development. |
| [`postman/`](postman) | Postman collection that exercises every endpoint. |

## Features

**API**

- Registration, login and logout with personal access tokens.
- Audio upload: mp3, wav, m4a and ogg, up to 25 MB.
- Each upload is measured with `ffprobe` before anything is stored or sent to the provider. If the balance does not cover it, the upload is refused with `422`.
- Per-minute billing, charged only after the provider succeeds. Each minute started is charged in full, so 61 seconds cost 2 minutes.
- Listing with pagination and a `status` filter.
- Viewing, deleting and retrying your own transcriptions. Another user's ID behaves exactly like an ID that does not exist.
- Uploads and retries are rate limited to 10 per minute per user.
- Consistent JSON errors, with a `message` field on every response.

**Web app**

- Sign up, sign in and protected routes. A `401` from the API signs the user out automatically.
- Upload with a progress bar. The file type and size are validated in the browser before sending, and the API's `422` and `429` messages are shown when they come back.
- List with status filters and pagination, plus the remaining balance, which updates without a reload.
- Detail page with copy to clipboard, delete with confirmation, and retry for failed transcriptions.
- Polling every 3 seconds while a transcription is `pending` or `processing`, which stops on its own.
- The query cache is cleared on every sign-in and sign-out, so one user never sees another user's data.

<p align="center">
  <img alt="Transcription detail with the full text, copy and delete actions" src="docs/assets/screenshot-detail.png" width="720">
</p>

## Tech stack

| | |
| --- | --- |
| **Backend** | PHP 8.4, Laravel 13, Laravel Sanctum, MySQL 8.4, ffmpeg/ffprobe |
| **Frontend** | React 19, TypeScript, Vite, React Router, TanStack Query, Tailwind CSS, shadcn/ui (Base UI), Sonner |
| **Testing** | Pest, Vitest, Testing Library, Postman |
| **Quality** | Larastan (PHPStan level 6), Laravel Pint, ESLint |
| **Infrastructure** | Docker Compose, Nginx, GitHub Actions |

## Getting started

### Prerequisites

- Docker with Compose
- Node.js 22.12 or newer, for the web app. The exact version is in [`frontend/.nvmrc`](frontend/.nvmrc).

### 1. Start the API

```bash
git clone https://github.com/blzbruno/mini-transcrify.git
cd mini-transcrify

docker compose up -d --build

docker compose exec app composer install
docker compose exec app cp .env.example .env
docker compose exec app php artisan key:generate
```

`.env.example` defaults to SQLite. To use the MySQL container, set these values in `src/.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=laravel
DB_PASSWORD=secret
```

These are the throwaway local credentials from `compose.yaml`. Then create the tables:

```bash
docker compose exec app php artisan migrate
```

The API is now available at `http://localhost:8080/api`.

### 2. Start the web app

```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```

Open `http://localhost:5173` and create an account. Every new user starts with 60 minutes.

### Configuration

| Variable | Where | Default | Meaning |
| --- | --- | --- | --- |
| `TRANSCRIBER_DRIVER` | `src/.env` | `fake` | `fake` returns a fixed text and costs nothing. `openai` calls the OpenAI API. |
| `OPENAI_API_KEY` | `src/.env` | empty | Required when the driver is `openai`. |
| `OPENAI_TRANSCRIPTION_MODEL` | `src/.env` | `gpt-transcribe` | Model sent to the OpenAI API. |
| `FRONTEND_URL` | `src/.env` | `http://localhost:5173` | The only origin allowed by CORS. |
| `VITE_API_URL` | `frontend/.env` | `http://localhost:8080/api` | API base URL. It is written into the JavaScript at build time and is **public**: never put a secret in a `VITE_` variable. |

After changing `src/.env`, run `docker compose exec app php artisan config:clear`.

### Production image for the web app

The web app ships as a static build served by Nginx. The multi-stage image compiles with Node and keeps only Nginx and the built files.

```bash
docker build -t mini-transcrify-frontend \
  --build-arg VITE_API_URL=https://api.example.com/api \
  frontend

docker run --rm -p 8081:80 mini-transcrify-frontend
```

Nginx falls back to `index.html` for unknown paths, so deep links such as `/transcriptions/5` work on reload. Hashed assets are cached for one year. The API URL is fixed at build time, so pointing the app at another API requires a new build.

## API reference

All endpoints are under `/api`. Every route except register and login requires `Authorization: Bearer <token>`.

| Method | Path | Description |
| --- | --- | --- |
| `POST` | `/register` | Create a user. Returns `user` and `token` (`201`). |
| `POST` | `/login` | Returns `user` and `token`. |
| `POST` | `/logout` | Revokes the token used in the request (`204`). |
| `GET` | `/me` | The authenticated user, including `minutes_balance`. |
| `GET` | `/transcriptions` | Your transcriptions, newest first, 20 per page. Optional `?status=pending\|processing\|done\|failed`. |
| `POST` | `/transcriptions` | Multipart upload with the field `audio`. Measures, transcribes and charges (`201`). Rate limited. |
| `GET` | `/transcriptions/{id}` | One of your transcriptions. |
| `DELETE` | `/transcriptions/{id}` | Deletes the record and the audio file (`204`). Not allowed while `processing`. |
| `POST` | `/transcriptions/{id}/retry` | Reprocesses a `failed` transcription. Rate limited. |

<details>
<summary><strong>Example transcription</strong></summary>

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

The internal storage path is never exposed. `can_delete` is computed from the same policy that `DELETE` enforces, so the UI never has to repeat the rule.

</details>

<details>
<summary><strong>Error responses</strong></summary>

Every error under `/api` is JSON, whether or not the request sends `Accept: application/json`. The body always has a `message` field.

| Status | When it happens | Body |
| --- | --- | --- |
| `401` | Missing, invalid or revoked token. | `{"message":"Unauthenticated."}` |
| `403` | You own the transcription, but the action is not allowed in its current state (deleting while `processing`). | `{"message":"A transcrição está sendo processada e não pode ser apagada agora."}` |
| `404` | The ID does not exist **or** belongs to another user. Both cases return the same body on purpose. | `{"message":"Not Found."}` |
| `409` | Retrying a transcription that is not `failed`. | `{"message":"Só é possível reprocessar transcrições que falharam."}` |
| `422` | Validation failed. Examples: wrong file type, file over 25 MB, unreadable audio, balance too low, invalid `status` filter, duplicated email, wrong credentials. | `message` plus an `errors` object keyed by field. |
| `429` | More than 10 uploads or retries per minute. Sent with `Retry-After` and `X-RateLimit-Remaining: 0`, both exposed through CORS. | `{"message":"Too Many Attempts."}` |
| `500` | Unexpected server error. With `APP_DEBUG=false`, no details are exposed. | `{"message":"Server Error"}` |

```json
{
  "message": "Saldo insuficiente: este áudio usa 4 min e o seu saldo é 1 min.",
  "errors": {
    "audio": ["Saldo insuficiente: este áudio usa 4 min e o seu saldo é 1 min."]
  }
}
```

A transcription that fails *after* it was accepted is not an HTTP error. The upload still returns `201`, and the transcription comes back with `"status": "failed"` and a message in `error`. Business failures, such as the balance running out between the upload and the debit, show their message. Technical failures, such as a provider error, show a generic message, and the details go to the application log.

</details>

A ready-to-run Postman collection is available in [`postman/`](postman).

## Architecture

**The transcriber is a contract, and the environment picks the implementation.** The application depends on `App\Contracts\Transcriber`, never on a provider. `TranscriptionServiceProvider` is the only place that reads `TRANSCRIBER_DRIVER`. Adding a provider means writing one class and adding one `match` arm. The default is `fake`, so a missing variable costs nothing.

**Duration is measured before transcribing.** `AudioDuration` runs `ffprobe` through Laravel's `Process` facade, with the arguments passed as an array, so a file name cannot inject a shell command. The paid API is never called for a user who cannot pay. The duration is rounded to the *nearest* second, with a minimum of 1: MP3 encoders pad the last frame, so a 3:00 file reads as 180.072 s, and rounding up would bill it as 4 minutes. Rounding up happens in one place only, `Billing`, on minutes.

**The balance is debited in a locked transaction.** `ProcessTranscription` debits the balance and marks the transcription `done` inside one `DB::transaction`, reading the user row with `lockForUpdate()`. Two transcriptions finishing at the same time cannot spend the same minutes. If anything fails, the model is reloaded with `refresh()` before being marked `failed`: a rollback restores the database but not the object in memory. A regression test covers this.

**Another user's resources return 404, not 403.** The policy uses `denyAsNotFound()`, and a global renderer gives every API 404 the same body. An existing ID that belongs to someone else cannot be told apart from one that does not exist.

**The web app treats the API as the source of truth.**

- Server state lives in TanStack Query, under keys such as `['transcriptions', { status, page }]` and `['me']`. Mutations invalidate those keys, or write the response straight into the cache when it already holds the new data.
- Validation in the browser only saves a round trip. Every rule is still enforced by the API.
- The token is stored in `localStorage`. This is simple and survives reloads, at the cost of being readable by an XSS payload. The safer alternative is Sanctum's cookie-based SPA mode, which requires the app and the API on the same site plus CSRF protection.

## Testing and quality

**Backend.** One command runs Pint, then PHPStan, then the Pest suite, and stops at the first failure:

```bash
docker compose exec app composer check
```

The tests use SQLite in memory, `Storage::fake()`, `Process::fake()` for `ffprobe` and `Http::fake()` for OpenAI. They need neither MySQL, ffmpeg nor an API key.

```bash
docker compose exec app php artisan test --coverage --min=80
```

**Frontend.** Lint, then component tests with Vitest and Testing Library, then the build. The API is mocked with `vi.mock`.

```bash
cd frontend
npm run lint
npm run test
npm run build
```

**CI.** GitHub Actions runs two jobs on every push to `main` and on every pull request: `checks` for the API and `frontend` for the web app.

## Project structure

```
.
├── src/                          Laravel API
│   ├── app/Actions/              ProcessTranscription (billing + transcription)
│   ├── app/Contracts/            Transcriber interface
│   ├── app/Services/             OpenAI and fake transcribers, ffprobe wrapper
│   ├── app/Policies/             Ownership and state rules
│   └── tests/                    Pest feature and unit tests
├── frontend/                     React app
│   ├── src/lib/                  API client and endpoint functions
│   ├── src/auth/                 Auth context, provider and protected route
│   ├── src/pages/                Login, register, list and detail pages
│   ├── src/components/           Upload card, table, status badge, shadcn/ui
│   ├── Dockerfile                Multi-stage production image
│   └── nginx.conf                SPA fallback and asset caching
├── docker/                       Development images (php-fpm, nginx)
├── postman/                      Collection, environment and fixtures
└── .github/workflows/ci.yml      API and frontend jobs
```

## Roadmap

- [x] Token authentication, upload, per-minute billing
- [x] OpenAI speech-to-text behind a provider contract
- [x] Pest suite, PHPStan level 6, CI
- [x] React app with upload progress, polling and component tests
- [ ] Background processing with queues and Redis: the upload returns immediately with `pending`, and the existing polling picks up the result

## Contributing

Issues and pull requests are welcome. Before opening a pull request, make sure both checks pass locally:

```bash
docker compose exec app composer check
cd frontend && npm run lint && npm run test && npm run build
```

## License

Released under the [MIT License](LICENSE).
