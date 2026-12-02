import { Link } from 'react-router'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { StatusBadge } from '@/components/StatusBadge'
import type { Transcription } from '@/types'

type Props = {
  items: Transcription[]
}

export function TranscriptionTable({ items }: Props) {
  // Renderização condicional: um return antecipado para o estado vazio.
  // Toda lista precisa de um estado vazio; sem ele, o usuário vê uma tabela sem linhas
  // e não sabe se está carregando, se deu erro ou se não há nada.
  if (items.length === 0) {
    return <p className="text-sm text-muted-foreground">Nenhuma transcrição encontrada.</p>
  }

  return (
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Arquivo</TableHead>
          <TableHead>Status</TableHead>
          <TableHead className="text-right">Duração</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        {items.map((t) => (
          // key: identifica cada linha entre uma renderização e outra.
          // Sem ela, ao filtrar, o React pode reaproveitar a linha errada.
          // Use o id do registro, nunca o índice do array.
          <TableRow key={t.id}>
            <TableCell className="font-medium">
              {/* Link, e não <a href>: troca de tela sem recarregar a página inteira. */}
              <Link to={`/transcriptions/${t.id}`} className="hover:underline">
                {t.original_filename}
              </Link>
            </TableCell>
            <TableCell>
              <StatusBadge status={t.status} />
            </TableCell>
            <TableCell className="text-right tabular-nums">
              {formatDuration(t.duration_seconds)}
            </TableCell>
          </TableRow>
        ))}
      </TableBody>
    </Table>
  )
}

// Função comum, fora do componente: não depende de props nem de state.
function formatDuration(seconds: number | null): string {
  if (seconds === null) return '—'
  const minutes = Math.floor(seconds / 60)
  const rest = seconds % 60
  return `${minutes}:${String(rest).padStart(2, '0')}`
}