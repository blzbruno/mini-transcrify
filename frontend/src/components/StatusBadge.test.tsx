import { describe, expect, it } from 'vitest'
import { render, screen } from '@testing-library/react'
import { StatusBadge } from '@/components/StatusBadge'
import type { TranscriptionStatus } from '@/types'

describe('StatusBadge', () => {
  // Um caso por status: se o Record perder uma entrada, o teste aponta qual.
  it.each<[TranscriptionStatus, string]>([
    ['pending', 'Na fila'],
    ['processing', 'Processando'],
    ['done', 'Concluída'],
    ['failed', 'Falhou'],
  ])('mostra o rótulo de %s', (status, label) => {
    render(<StatusBadge status={status} />)
    // Procura pelo texto que o usuário vê, não por classe CSS.
    expect(screen.getByText(label)).toBeInTheDocument()
  })
})
