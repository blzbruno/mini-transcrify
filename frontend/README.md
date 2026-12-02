# miniTranscrify: web app

The React single-page app for [miniTranscrify](../README.md). It talks to the Laravel API in [`../src`](../src) over HTTP, using a Bearer token.

## Stack

React 19, TypeScript, Vite, React Router, TanStack Query, Tailwind CSS, shadcn/ui (Base UI), Sonner, Vitest and Testing Library.

## Development

Requires Node.js 22.12 or newer (see [`.nvmrc`](.nvmrc)) and the API running at `http://localhost:8080`. See the root README for how to start it.

```bash
cp .env.example .env
npm install
npm run dev
```

The app runs at `http://localhost:5173`, the only origin the API allows through CORS by default.

| Script | What it does |
| --- | --- |
| `npm run dev` | Development server with hot reload. |
| `npm run build` | Type-checks and builds to `dist/`. |
| `npm run lint` | ESLint. |
| `npm run test` | Vitest, once. `npm run test:watch` keeps it running. |
| `npm run typecheck` | TypeScript only, without building. |

## Configuration

| Variable | Default | Meaning |
| --- | --- | --- |
| `VITE_API_URL` | `http://localhost:8080/api` | API base URL. It is written into the JavaScript at build time and is **public**. Never put a secret in a `VITE_` variable. |

## Code layout

| Path | What it holds |
| --- | --- |
| `src/lib/api.ts` | `apiFetch`, the single entry point to the API: headers, token, errors and `401` handling. |
| `src/lib/*-api.ts` | One function per endpoint. Pages never build URLs. |
| `src/auth/` | Auth context, provider and the protected route. |
| `src/pages/` | Login, register, transcriptions list and detail. |
| `src/components/` | Upload card, table, status badge, account header and `ui/` (shadcn/ui). |
| `src/test/` | Test setup and `renderWithProviders`. |

## Production image

```bash
docker build -t mini-transcrify-frontend --build-arg VITE_API_URL=https://api.example.com/api .
docker run --rm -p 8081:80 mini-transcrify-frontend
```

This is a multi-stage build. Node compiles the app, and the final image contains only Nginx and the static files. [`nginx.conf`](nginx.conf) falls back to `index.html` for client-side routes and caches hashed assets for one year.
