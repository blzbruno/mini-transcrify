import { Link, useNavigate, useParams } from 'react-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/components/ui/alert-dialog'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { StatusBadge } from '@/components/StatusBadge'
import { ApiError } from '@/lib/api'
import {
  deleteTranscription,
  getTranscription,
  isInProgress,
  retryTranscription,
} from '@/lib/transcriptions-api'

export function TranscriptionDetailPage() {
  // O :id da rota vem como texto. Number() converte para a chamada da API.
  const { id } = useParams()
  const transcriptionId = Number(id)

  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const queryKey = ['transcription', transcriptionId]

  const detail = useQuery({
    queryKey,
    queryFn: () => getTranscription(transcriptionId),
    // Mesmo polling da lista: enquanto estiver em andamento, consulta a cada 3 s.
    refetchInterval: (query) => {
      const status = query.state.data?.data.status
      return status && isInProgress(status) ? 3000 : false
    },
  })

  const remove = useMutation({
    mutationFn: () => deleteTranscription(transcriptionId),
    onSuccess: () => {
      toast.success('Transcrição excluída.')
      // O detalhe não existe mais: tira do cache em vez de tentar buscar de novo.
      queryClient.removeQueries({ queryKey })
      queryClient.invalidateQueries({ queryKey: ['transcriptions'] })
      navigate('/', { replace: true })
    },
    onError: (error) => {
      // 403: a Policy recusou (em processamento). A mensagem vem da API.
      toast.error(error instanceof ApiError ? error.message : 'Não foi possível excluir.')
    },
  })

  const retry = useMutation({
    mutationFn: () => retryTranscription(transcriptionId),
    onSuccess: (result) => {
      // A resposta já traz a transcrição atualizada: grava direto no cache,
      // sem uma segunda requisição para buscar o que acabou de chegar.
      queryClient.setQueryData(queryKey, result)
      queryClient.invalidateQueries({ queryKey: ['transcriptions'] })
      queryClient.invalidateQueries({ queryKey: ['me'] }) // o saldo mudou
      if (result.data.status === 'failed') {
        toast.error(result.data.error ?? 'Falhou de novo.')
      } else {
        toast.success('Reprocessada.')
      }
    },
    onError: (error) => {
      // 409: não está mais "failed" (outra aba já reprocessou). 422: saldo insuficiente.
      if (error instanceof ApiError) {
        toast.error(error.fieldErrors.audio?.[0] ?? error.message)
        if (error.status === 409) {
          detail.refetch() // o estado mudou no servidor: mostra o atual
        }
      } else {
        toast.error('Não foi possível reprocessar.')
      }
    },
  })

  async function copyText(text: string) {
    try {
      await navigator.clipboard.writeText(text)
      toast.success('Texto copiado.')
    } catch {
      // O navegador pode recusar (permissão, página sem foco).
      toast.error('Não foi possível copiar. Selecione o texto e copie manualmente.')
    }
  }

  if (detail.isPending) {
    return (
      <main className="mx-auto max-w-3xl space-y-4 p-6">
        <Skeleton className="h-8 w-1/2" />
        <Skeleton className="h-40 w-full" />
      </main>
    )
  }

  if (detail.isError) {
    // 404 vale tanto para "não existe" quanto para "é de outro usuário".
    const notFound = detail.error instanceof ApiError && detail.error.status === 404
    return (
      <main className="mx-auto max-w-3xl space-y-4 p-6">
        <p className="text-sm text-destructive">
          {notFound ? 'Transcrição não encontrada.' : 'Não foi possível carregar a transcrição.'}
        </p>
        <Link to="/" className="text-sm underline">
          Voltar para a lista
        </Link>
      </main>
    )
  }

  const t = detail.data.data

  return (
    <main className="mx-auto max-w-3xl space-y-4 p-6">
      <Link to="/" className="text-sm text-muted-foreground hover:underline">
        ← Voltar
      </Link>

      <Card>
        <CardHeader className="space-y-2">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <CardTitle className="break-all">{t.original_filename}</CardTitle>
            <StatusBadge status={t.status} />
          </div>
        </CardHeader>

        <CardContent className="space-y-4">
          {t.status === 'done' && t.text && (
            <>
              <p className="leading-relaxed whitespace-pre-wrap">{t.text}</p>
              <Button size="sm" variant="outline" onClick={() => copyText(t.text ?? '')}>
                Copiar texto
              </Button>
            </>
          )}

          {isInProgress(t.status) && (
            <p className="text-sm text-muted-foreground">
              Em andamento. Esta tela atualiza sozinha.
            </p>
          )}

          {t.status === 'failed' && (
            <div className="space-y-2">
              <p className="text-sm text-destructive">{t.error}</p>
              <Button size="sm" onClick={() => retry.mutate()} disabled={retry.isPending}>
                {retry.isPending ? 'Reprocessando...' : 'Tentar de novo'}
              </Button>
            </div>
          )}

          {/* A Policy decide; o front só lê o can_delete. A proteção real
              continua no Gate::authorize do destroy, no back. */}
          {t.can_delete && (
            <AlertDialog>
              {/* Base UI não tem asChild (isso é do Radix). O equivalente é a prop
                  render: o Trigger desenha o NOSSO botão no lugar do <button> dele,
                  juntando os comportamentos (abrir o diálogo + visual do Button). */}
              <AlertDialogTrigger
                render={<Button size="sm" variant="destructive" disabled={remove.isPending} />}
              >
                Excluir
              </AlertDialogTrigger>
              <AlertDialogContent>
                <AlertDialogHeader>
                  <AlertDialogTitle>Excluir esta transcrição?</AlertDialogTitle>
                  <AlertDialogDescription>
                    O áudio e o texto serão apagados. Não dá para desfazer.
                  </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                  <AlertDialogCancel>Cancelar</AlertDialogCancel>
                  {/* disabled durante o envio: dois cliques não viram dois DELETE. */}
                  <AlertDialogAction
                    variant="destructive"
                    onClick={() => remove.mutate()}
                    disabled={remove.isPending}
                  >
                    Excluir
                  </AlertDialogAction>
                </AlertDialogFooter>
              </AlertDialogContent>
            </AlertDialog>
          )}
        </CardContent>
      </Card>
    </main>
  )
}
