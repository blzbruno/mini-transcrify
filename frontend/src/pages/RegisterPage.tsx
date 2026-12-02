import { useState, type FormEvent } from 'react'
import { Link, Navigate } from 'react-router'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useAuth } from '@/auth/AuthContext'
import { ApiError } from '@/lib/api'

// Mostra o primeiro erro da API para um campo, embaixo dele.
// Componente pequeno no mesmo arquivo: só esta tela usa.
function FieldError({ messages }: { messages?: string[] }) {
  if (!messages?.length) return null
  return <p className="text-sm text-destructive">{messages[0]}</p>
}

export function RegisterPage() {
  const { token, register } = useAuth()

  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState<ApiError | null>(null)
  const [submitting, setSubmitting] = useState(false)

  // Cadastro deu certo: o register() grava o token, a tela redesenha e cai aqui.
  if (token) {
    return <Navigate to="/" replace />
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    setSubmitting(true)
    setError(null)

    try {
      await register(name, email, password)
    } catch (err) {
      setError(err instanceof ApiError ? err : new ApiError(0, 'Não foi possível conectar à API.'))
    } finally {
      setSubmitting(false)
    }
  }

  // Diferente do login, o cadastro pode errar em VÁRIOS campos de uma vez
  // (e-mail já usado e senha curta). Cada erro vai embaixo do seu campo;
  // a mensagem geral só aparece quando não há erro por campo (rede, 500, 429).
  const fieldErrors = error?.fieldErrors ?? {}
  const hasFieldErrors = Object.keys(fieldErrors).length > 0

  return (
    <main className="mx-auto flex min-h-screen max-w-sm items-center p-6">
      <Card className="w-full">
        <CardHeader>
          <CardTitle>Criar conta</CardTitle>
        </CardHeader>
        <CardContent>
          {/* Sem minLength na senha de propósito: a regra (mínimo 8) é do back,
              e o erro dele aparece embaixo do campo. Uma regra, um lugar. */}
          <form onSubmit={handleSubmit} className="space-y-4">
            <div className="space-y-2">
              <Label htmlFor="name">Nome</Label>
              <Input
                id="name"
                autoComplete="name"
                value={name}
                onChange={(e) => setName(e.target.value)}
                aria-invalid={Boolean(fieldErrors.name)}
                required
              />
              <FieldError messages={fieldErrors.name} />
            </div>
            <div className="space-y-2">
              <Label htmlFor="email">E-mail</Label>
              <Input
                id="email"
                type="email"
                autoComplete="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                aria-invalid={Boolean(fieldErrors.email)}
                required
              />
              <FieldError messages={fieldErrors.email} />
            </div>
            <div className="space-y-2">
              <Label htmlFor="password">Senha</Label>
              <Input
                id="password"
                type="password"
                // new-password: o gerenciador de senhas sugere uma senha nova
                // em vez de preencher uma existente.
                autoComplete="new-password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                aria-invalid={Boolean(fieldErrors.password)}
                required
              />
              <FieldError messages={fieldErrors.password} />
            </div>

            {error && !hasFieldErrors && (
              <p className="text-sm text-destructive" role="alert">
                {error.message}
              </p>
            )}

            <Button type="submit" className="w-full" disabled={submitting}>
              {submitting ? 'Criando...' : 'Criar conta'}
            </Button>

            <p className="text-center text-sm text-muted-foreground">
              Já tem conta?{' '}
              <Link to="/login" className="underline">
                Entrar
              </Link>
            </p>
          </form>
        </CardContent>
      </Card>
    </main>
  )
}
