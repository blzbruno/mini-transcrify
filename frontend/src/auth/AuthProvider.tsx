import { useEffect, useState, type ReactNode } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import * as authApi from '@/lib/auth-api'
import { setOnUnauthorized, tokenStorage } from '@/lib/api'
import { AuthContext } from '@/auth/AuthContext'

export function AuthProvider({ children }: { children: ReactNode }) {
  // O valor inicial vem do localStorage: recarregar a página não desloga.
  const [token, setToken] = useState<string | null>(() => tokenStorage.get())
  const queryClient = useQueryClient()

  // Toda troca de usuário (entrar, cadastrar, sair, 401) passa por aqui.
  function startSession(newToken: string | null): void {
    // Apaga tudo que estava em cache: os dados eram do usuário anterior.
    // Sem isso, o próximo a entrar neste navegador veria por um instante a lista do outro.
    queryClient.clear()
    if (newToken) {
      tokenStorage.set(newToken)
    } else {
      tokenStorage.clear()
    }
    setToken(newToken)
  }

  // Uso legítimo do useEffect: sincronizar o React com algo de fora dele.
  // O módulo da API não conhece o React; aqui registramos o que fazer num 401.
  // A rota protegida percebe o token nulo e manda para o login.
  // Sem array de dependências de propósito: o handler usa startSession, que é
  // recriada a cada renderização; registrar de novo é só trocar uma variável.
  // Com [], o lint (exhaustive-deps) apontaria a dependência faltando.
  useEffect(() => {
    setOnUnauthorized(() => startSession(null))
  })

  async function login(email: string, password: string): Promise<void> {
    const response = await authApi.login(email, password)
    startSession(response.token)
  }

  async function register(name: string, email: string, password: string): Promise<void> {
    const response = await authApi.register(name, email, password)
    startSession(response.token)
  }

  async function logout(): Promise<void> {
    try {
      await authApi.logout() // revoga o token no servidor
    } finally {
      // finally: mesmo se a API falhar, o usuário sai deste navegador.
      startSession(null)
    }
  }

  return (
    <AuthContext.Provider value={{ token, login, register, logout }}>
      {children}
    </AuthContext.Provider>
  )
}
