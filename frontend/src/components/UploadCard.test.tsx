import { describe, expect, it, vi } from 'vitest'
import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { UploadCard } from '@/components/UploadCard'
import { uploadTranscription } from '@/lib/transcriptions-api'
import { renderWithProviders } from '@/test/render-with-providers'

vi.mock('@/lib/transcriptions-api', () => ({
  uploadTranscription: vi.fn(),
}))

describe('UploadCard', () => {
  it('recusa arquivo grande sem chamar a API', async () => {
    const user = userEvent.setup()
    renderWithProviders(<UploadCard />)

    // Um File de 1 byte que "diz" ter 30 MB: não precisa criar 30 MB de verdade.
    const file = new File(['x'], 'longo.mp3', { type: 'audio/mpeg' })
    Object.defineProperty(file, 'size', { value: 30 * 1024 * 1024 })

    await user.upload(screen.getByLabelText(/Arquivo/), file)

    expect(screen.getByRole('alert')).toHaveTextContent('Arquivo maior que 25 MB.')
    expect(uploadTranscription).not.toHaveBeenCalled()
  })
})
