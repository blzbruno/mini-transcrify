// Endereço da API. Falha alto se não estiver configurado, em vez de
// fazer chamadas para "undefined/login" e confundir quem está depurando.
export const API_URL: string = import.meta.env.VITE_API_URL
if (!API_URL) {
  throw new Error('VITE_API_URL não configurada. Copie frontend/.env.example para frontend/.env.')
}

// Erro da API com o que a tela precisa para reagir: o status (401, 422, 429...),
// a mensagem, os erros por campo (validação 422) e o Retry-After (limite 429).
export class ApiError extends Error {
  status: number
  fieldErrors: Record<string, string[]>
  retryAfter: number | null

  constructor(
    status: number,
    message: string,
    fieldErrors: Record<string, string[]> = {},
    retryAfter: number | null = null,
  ) {
    super(message)
    this.status = status
    this.fieldErrors = fieldErrors
    this.retryAfter = retryAfter
  }
}

// O token fica no localStorage: sobrevive a recarregar a página.
// Risco conhecido: um script malicioso na página (XSS) conseguiria lê-lo.
const TOKEN_KEY = 'mini-transcrify-token'

export const tokenStorage = {
  get: (): string | null => localStorage.getItem(TOKEN_KEY),
  set: (token: string): void => localStorage.setItem(TOKEN_KEY, token),
  clear: (): void => localStorage.removeItem(TOKEN_KEY),
}

// O que fazer quando a API responder 401 (token expirado ou apagado).
// Quem decide é o AuthProvider, que registra a função aqui.
let unauthorizedHandler: () => void = () => {}

export function setOnUnauthorized(handler: () => void): void {
  unauthorizedHandler = handler
}

export function handleUnauthorized(): void {
  unauthorizedHandler()
}

// Lê o corpo de erro do Laravel: {"message": "...", "errors": {"campo": ["..."]}}
export function toApiError(status: number, body: unknown, retryAfterHeader: string | null): ApiError {
  const data = (body ?? {}) as { message?: string; errors?: Record<string, string[]> }
  return new ApiError(
    status,
    data.message ?? 'Erro inesperado.',
    data.errors ?? {},
    retryAfterHeader ? Number(retryAfterHeader) : null,
  )
}

// A função única para chamar a API.
// <T>: quem chama diz o tipo esperado da resposta, ex.: apiFetch<AuthResponse>('/login', ...)
export async function apiFetch<T>(path: string, init: RequestInit = {}): Promise<T> {
  const headers = new Headers(init.headers)
  // Sem o Accept, alguns erros do Laravel viriam como redirecionamento ou HTML.
  headers.set('Accept', 'application/json')

  const token = tokenStorage.get()
  if (token) {
    headers.set('Authorization', `Bearer ${token}`)
  }

  // JSON no corpo precisa avisar o tipo. FormData (upload) define o próprio tipo sozinho.
  if (init.body && !(init.body instanceof FormData)) {
    headers.set('Content-Type', 'application/json')
  }

  const response = await fetch(`${API_URL}${path}`, { ...init, headers })

  // 204 No Content: sucesso sem corpo (ex.: DELETE).
  if (response.status === 204) {
    return undefined as T
  }

  // .catch: uma resposta sem JSON (ex.: 502 do Nginx) não pode quebrar o tratamento de erro.
  const body: unknown = await response.json().catch(() => null)

  if (!response.ok) {
    if (response.status === 401) {
      handleUnauthorized()
    }
    throw toApiError(response.status, body, response.headers.get('Retry-After'))
  }

  // O "as T" diz ao TypeScript "confie em mim": ele não confere a resposta real.
  // Se a API mudar, o tipo mente em silêncio (validar com zod fica como próximo passo).
  return body as T
}
