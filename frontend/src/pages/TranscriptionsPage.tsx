import { useState } from 'react'
import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { AccountHeader } from '@/components/AccountHeader'
import { TranscriptionTable } from '@/components/TranscriptionTable'
import { UploadCard } from '@/components/UploadCard'
import { isInProgress, listTranscriptions } from '@/lib/transcriptions-api'
import type { TranscriptionStatus } from '@/types'

// "all" não é um status da API, é uma opção só da tela.
type Filter = TranscriptionStatus | 'all'

const filters: { value: Filter; label: string }[] = [
  { value: 'all', label: 'Todas' },
  { value: 'done', label: 'Concluídas' },
  { value: 'processing', label: 'Processando' },
  { value: 'pending', label: 'Na fila' },
  { value: 'failed', label: 'Com erro' },
]

export function TranscriptionsPage() {
  const [filter, setFilter] = useState<Filter>('all')
  const [page, setPage] = useState(1)

  // "all" vira ausência do parâmetro: a API só filtra quando recebe ?status=.
  const status = filter === 'all' ? undefined : filter

  const list = useQuery({
    // Filtro e página fazem parte da chave: cada combinação tem o seu cache.
    queryKey: ['transcriptions', { status, page }],
    queryFn: () => listTranscriptions({ status, page }),
    // Ao trocar de página, mantém a anterior na tela até a nova chegar,
    // em vez de piscar para o estado de carregamento.
    placeholderData: keepPreviousData,
    // Polling: enquanto algum item da página estiver em andamento, pergunta de novo
    // a cada 3 s. A função recebe a query; o último dado fica em query.state.data.
    // Devolve o intervalo em ms, ou false para parar e não martelar a API à toa.
    refetchInterval: (query) => {
      const items = query.state.data?.data ?? []
      return items.some((t) => isInProgress(t.status)) ? 3000 : false
    },
  })

  // Trocar o filtro volta para a página 1. Isso é feito no EVENTO,
  // e não num useEffect que observa o filtro.
  function changeFilter(next: Filter) {
    setFilter(next)
    setPage(1)
  }

  return (
    <main className="mx-auto max-w-3xl space-y-6 p-6">
      <AccountHeader />
      <UploadCard />

      <Card>
        <CardHeader>
          <CardTitle>Minhas transcrições</CardTitle>
        </CardHeader>
        <CardContent className="space-y-4">
          <div className="flex flex-wrap gap-2">
            {filters.map((f) => (
              <Button
                key={f.value}
                size="sm"
                variant={filter === f.value ? 'default' : 'outline'}
                onClick={() => changeFilter(f.value)}
              >
                {f.label}
              </Button>
            ))}
          </div>

          {/* Os três estados de toda lista vinda da API: carregando, erro, dados. */}
          {list.isPending ? (
            <div className="space-y-2">
              <Skeleton className="h-8 w-full" />
              <Skeleton className="h-8 w-full" />
              <Skeleton className="h-8 w-full" />
            </div>
          ) : list.isError ? (
            <div className="space-y-2">
              <p className="text-sm text-destructive">Não foi possível carregar as transcrições.</p>
              <Button size="sm" variant="outline" onClick={() => list.refetch()}>
                Tentar de novo
              </Button>
            </div>
          ) : (
            <>
              <TranscriptionTable items={list.data.data} />

              <div className="flex items-center justify-between text-sm">
                <span className="text-muted-foreground">
                  Página {list.data.meta.current_page} de {list.data.meta.last_page}
                  {/* Busca em segundo plano, com os dados antigos ainda na tela. */}
                  {list.isFetching && ' · atualizando...'}
                </span>
                <div className="flex gap-2">
                  <Button
                    size="sm"
                    variant="outline"
                    disabled={page <= 1}
                    onClick={() => setPage((p) => p - 1)}
                  >
                    Anterior
                  </Button>
                  <Button
                    size="sm"
                    variant="outline"
                    // isPlaceholderData: ainda mostrando a página anterior; evita pular duas.
                    disabled={list.isPlaceholderData || page >= list.data.meta.last_page}
                    onClick={() => setPage((p) => p + 1)}
                  >
                    Próxima
                  </Button>
                </div>
              </div>
            </>
          )}
        </CardContent>
      </Card>
    </main>
  )
}
