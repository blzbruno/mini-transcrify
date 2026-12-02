import { Badge } from '@/components/ui/badge'
import type { TranscriptionStatus } from '@/types'

// Record<Chave, Valor> exige uma entrada para CADA status.
// Se a API ganhar um status novo e você esquecer de colocar aqui,
// o build falha, como o match do PHP sem um dos casos.
const labels: Record<TranscriptionStatus, string> = {
  pending: 'Na fila',
  processing: 'Processando',
  done: 'Concluída',
  failed: 'Falhou',
}

const variants: Record<TranscriptionStatus, 'default' | 'secondary' | 'destructive' | 'outline'> = {
  pending: 'outline',
  processing: 'secondary',
  done: 'default',
  failed: 'destructive',
}

// As props do componente, tipadas. Quem usar <StatusBadge> sem "status",
// ou com um status inexistente, vê o erro no editor.
type Props = {
  status: TranscriptionStatus
}

// Um componente é uma função que recebe props e devolve JSX.
export function StatusBadge({ status }: Props) {
  return <Badge variant={variants[status]}>{labels[status]}</Badge>
}