import { StrictMode } from "react"
import { createRoot } from "react-dom/client"
import { createBrowserRouter } from "react-router"
import { RouterProvider } from "react-router/dom"
import { QueryClient, QueryClientProvider } from "@tanstack/react-query"
import { ReactQueryDevtools } from "@tanstack/react-query-devtools"

import "./index.css"
import { ThemeProvider } from "@/components/theme-provider.tsx"
import { Toaster } from "@/components/ui/sonner"
import { AuthProvider } from "@/auth/AuthProvider"
import { ProtectedRoute } from "@/auth/ProtectedRoute"
import { ApiError } from "@/lib/api"
import { LoginPage } from "@/pages/LoginPage"
import { RegisterPage } from "@/pages/RegisterPage"
import { TranscriptionsPage } from "@/pages/TranscriptionsPage"
import { TranscriptionDetailPage } from "@/pages/TranscriptionDetailPage"

// O router é criado uma vez, FORA do React: a documentação orienta não guardá-lo em state.
const router = createBrowserRouter([
  { path: "/login", element: <LoginPage /> },
  { path: "/register", element: <RegisterPage /> },
  {
    // Rota de layout sem path: protege todas as filhas de uma vez.
    element: <ProtectedRoute />,
    children: [
      { path: "/", element: <TranscriptionsPage /> },
      // :id é o parâmetro, lido com useParams() na página (como o {transcription} do Laravel).
      { path: "/transcriptions/:id", element: <TranscriptionDetailPage /> },
    ],
  },
])

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      // Por padrão o TanStack repete uma consulta que falhou. Isso ajuda em falha
      // de rede (status 0) ou erro 5xx. Para 4xx (401, 403, 404, 422) a resposta
      // não muda tentando de novo, então não repete.
      retry: (failureCount, error) => {
        if (error instanceof ApiError && error.status >= 400 && error.status < 500) {
          return false
        }
        return failureCount < 2
      },
    },
  },
})

createRoot(document.getElementById("root")!).render(
  <StrictMode>
    <ThemeProvider>
      {/* Por fora do AuthProvider: o AuthProvider precisa do cache para limpá-lo ao trocar de usuário. */}
      <QueryClientProvider client={queryClient}>
        {/* O AuthProvider fica por fora do router: login, cadastro e rotas protegidas leem o mesmo token. */}
        <AuthProvider>
          <RouterProvider router={router} />
        </AuthProvider>
        {/* Avisos flutuantes ("Upload enviado"). */}
        <Toaster />
        {/* Painel para ver o cache: só aparece em desenvolvimento. */}
        <ReactQueryDevtools />
      </QueryClientProvider>
    </ThemeProvider>
  </StrictMode>
)
