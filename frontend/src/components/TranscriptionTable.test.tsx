import { describe, expect, it } from 'vitest'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import { TranscriptionTable } from '@/components/TranscriptionTable'
import type { Transcription } from '@/types'

const item: Transcription = {
  id: 7,
  original_filename: 'reuniao.mp3',
  status: 'done',
  duration_seconds: 96,
  text: 'olá',
  error: null,
  can_delete: true,
  created_at: '2026-12-02T14:10:00Z',
}

// A tabela tem <Link>, que precisa de um roteador em volta.
// MemoryRouter: um roteador em memória, sem URL de navegador.
function renderTable(items: Transcription[]) {
  return render(
    <MemoryRouter>
      <TranscriptionTable items={items} />
    </MemoryRouter>,
  )
}

describe('TranscriptionTable', () => {
  it('mostra o estado vazio', () => {
    renderTable([])
    expect(screen.getByText('Nenhuma transcrição encontrada.')).toBeInTheDocument()
  })

  it('mostra o arquivo com link para o detalhe e a duração formatada', () => {
    renderTable([item])
    expect(screen.getByRole('link', { name: 'reuniao.mp3' })).toHaveAttribute('href', '/transcriptions/7')
    expect(screen.getByText('1:36')).toBeInTheDocument()
  })
})
