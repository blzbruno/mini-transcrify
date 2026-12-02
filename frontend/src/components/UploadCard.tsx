import { useRef, useState, type ChangeEvent } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Progress } from '@/components/ui/progress'
import { ApiError } from '@/lib/api'
import { uploadTranscription } from '@/lib/transcriptions-api'

// Os mesmos limites do StoreTranscriptionRequest no Laravel.
// Aqui são só conforto: evitam mandar 30 MB para receber um 422.
// Quem garante continua sendo a validação do back.
const MAX_BYTES = 25 * 1024 * 1024
const ALLOWED_EXTENSIONS = ['mp3', 'wav', 'm4a', 'ogg']

function validate(file: File): string | null {
  const extension = file.name.split('.').pop()?.toLowerCase() ?? ''
  if (!ALLOWED_EXTENSIONS.includes(extension)) {
    return 'Formato não aceito. Envie mp3, wav, m4a ou ogg.'
  }
  if (file.size > MAX_BYTES) {
    return 'Arquivo maior que 25 MB.'
  }
  return null
}

export function UploadCard() {
  const queryClient = useQueryClient()
  const [progress, setProgress] = useState<number | null>(null)
  const [clientError, setClientError] = useState<string | null>(null)

  // useRef: uma referência ao <input> de verdade, para limpar o arquivo escolhido
  // depois do envio. Não é state: mudar o ref não redesenha nada.
  const inputRef = useRef<HTMLInputElement>(null)

  const upload = useMutation({
    mutationFn: (file: File) => uploadTranscription(file, setProgress),
    onSuccess: (result) => {
      if (result.data.status === 'failed') {
        toast.error(result.data.error ?? 'A transcrição falhou.')
      } else {
        toast.success(`"${result.data.original_filename}" enviado.`)
      }
      // A lista e o saldo mudaram: tudo que usa essas chaves busca de novo.
      queryClient.invalidateQueries({ queryKey: ['transcriptions'] })
      queryClient.invalidateQueries({ queryKey: ['me'] })
    },
    onSettled: () => {
      setProgress(null)
      // Limpa o arquivo escolhido no sucesso E no erro. O navegador só dispara
      // "change" quando o valor muda: sem limpar depois de um 422 ou 429,
      // escolher o MESMO arquivo de novo (após recarregar o saldo ou esperar
      // o limite) não faria nada.
      if (inputRef.current) {
        inputRef.current.value = ''
      }
    },
  })

  function handleChange(event: ChangeEvent<HTMLInputElement>) {
    const file = event.target.files?.[0]
    if (!file) return

    const problem = validate(file)
    setClientError(problem)
    if (!problem) {
      upload.mutate(file)
    }
  }

  // Uma mensagem só, na ordem: erro do navegador, erro do campo (422),
  // limite de envios (429), mensagem geral da API.
  const apiError = upload.error instanceof ApiError ? upload.error : null
  const errorMessage =
    clientError ??
    apiError?.fieldErrors.audio?.[0] ??
    (apiError?.status === 429
      ? `Muitos envios seguidos. Tente de novo em ${apiError.retryAfter ?? 60} segundos.`
      : apiError?.message) ??
    null

  return (
    <Card>
      <CardHeader>
        <CardTitle>Enviar áudio</CardTitle>
      </CardHeader>
      <CardContent className="space-y-3">
        <Label htmlFor="audio">Arquivo (mp3, wav, m4a ou ogg, até 25 MB)</Label>
        <Input
          id="audio"
          ref={inputRef}
          type="file"
          accept=".mp3,.wav,.m4a,.ogg"
          onChange={handleChange}
          disabled={upload.isPending}
        />

        {progress !== null && (
          <div className="space-y-1">
            <Progress value={progress} />
            {/* O back transcreve DENTRO da requisição: depois de 100% de envio,
                ainda espera a transcrição terminar. A fila resolve isso na fase seguinte. */}
            <p className="text-xs text-muted-foreground">
              {progress < 100 ? `Enviando... ${progress}%` : 'Transcrevendo...'}
            </p>
          </div>
        )}

        {errorMessage && (
          <p className="text-sm text-destructive" role="alert">
            {errorMessage}
          </p>
        )}
      </CardContent>
    </Card>
  )
}
