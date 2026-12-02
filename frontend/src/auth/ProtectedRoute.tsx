import { Navigate, Outlet } from 'react-router'
import { useAuth } from '@/auth/AuthContext'

// Rota "de layout": não tem tela própria. Se não houver token, redireciona;
// se houver, desenha a rota filha no lugar do <Outlet />.
// É o equivalente ao grupo Route::middleware('auth:sanctum') do Laravel.
// Atenção: isso só esconde telas. Quem impede de verdade o acesso aos dados é a API.
export function ProtectedRoute() {
  const { token } = useAuth()

  if (!token) {
    // replace: o /login substitui a entrada no histórico, e o "voltar"
    // do navegador não leva de novo para a página protegida.
    return <Navigate to="/login" replace />
  }

  return <Outlet />
}
