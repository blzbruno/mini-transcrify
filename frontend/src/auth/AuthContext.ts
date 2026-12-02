import { createContext, useContext } from 'react'

export type AuthContextValue = {
  token: string | null
  login: (email: string, password: string) => Promise<void>
  register: (name: string, email: string, password: string) => Promise<void>
  logout: () => Promise<void>
}

// Fica num .ts separado do AuthProvider.tsx: o Vite pede que um .tsx exporte
// só componentes, para a atualização ao salvar (Fast Refresh) funcionar bem.
export const AuthContext = createContext<AuthContextValue | null>(null)

// Hook próprio: qualquer componente chama useAuth() e recebe o token e as funções.
// O erro aponta na hora quem esqueceu de envolver a aplicação no AuthProvider.
export function useAuth(): AuthContextValue {
  const context = useContext(AuthContext)
  if (!context) {
    throw new Error('useAuth precisa estar dentro de <AuthProvider>.')
  }
  return context
}
