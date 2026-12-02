// Espelha o TranscriptionResource da API, campo a campo.
// Se o Resource mudar no Laravel, este tipo tem que mudar junto:
// o TypeScript não confere a resposta real da API ao executar.

// Union de literais: o equivalente ao enum do PHP.
export type TranscriptionStatus = 'pending' | 'processing' | 'done' | 'failed'

export type Transcription = {
  id: number
  original_filename: string
  status: TranscriptionStatus
  duration_seconds: number | null
  text: string | null
  error: string | null
  can_delete: boolean
  created_at: string // a API manda a data como texto (ISO 8601)
}

// Espelha o model User que a API devolve no register, login e /me.
export type User = {
  id: number
  name: string
  email: string
  minutes_balance: number
}

// Formato da paginação de um Resource do Laravel (TranscriptionResource::collection(...->paginate())).
export type Paginated<T> = {
  data: T[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

// Resposta de /register e /login.
export type AuthResponse = {
  user: User
  token: string
}