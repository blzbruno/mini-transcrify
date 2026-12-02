import { useQuery } from '@tanstack/react-query'
import { Button } from '@/components/ui/button'
import { useAuth } from '@/auth/AuthContext'
import { getMe } from '@/lib/transcriptions-api'

export function AccountHeader() {
  const { logout } = useAuth()

  // A chave ['me'] é o "endereço" deste dado no cache. O upload vai invalidá-la,
  // porque muda o saldo, e este componente atualiza sozinho.
  const me = useQuery({ queryKey: ['me'], queryFn: getMe })

  return (
    <header className="flex items-center justify-between gap-4">
      <div className="text-sm">
        {me.data ? (
          <>
            <span className="font-medium">{me.data.name}</span>
            <span className="text-muted-foreground"> · saldo: {me.data.minutes_balance} min</span>
          </>
        ) : (
          <span className="text-muted-foreground">Carregando...</span>
        )}
      </div>
      <Button variant="outline" size="sm" onClick={() => logout()}>
        Sair
      </Button>
    </header>
  )
}
