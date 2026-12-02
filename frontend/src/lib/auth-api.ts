import { apiFetch } from '@/lib/api'
import type { AuthResponse } from '@/types'

// Uma função por rota da API. As telas não conhecem URLs nem métodos HTTP.
export function login(email: string, password: string): Promise<AuthResponse> {
  return apiFetch<AuthResponse>('/login', {
    method: 'POST',
    body: JSON.stringify({ email, password }),
  })
}

export function register(name: string, email: string, password: string): Promise<AuthResponse> {
  return apiFetch<AuthResponse>('/register', {
    method: 'POST',
    body: JSON.stringify({ name, email, password }),
  })
}

export function logout(): Promise<void> {
  return apiFetch<void>('/logout', { method: 'POST' })
}
