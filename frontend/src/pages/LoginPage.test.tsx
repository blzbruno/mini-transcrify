import { beforeEach, describe, expect, it, vi } from 'vitest'
import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { LoginPage } from '@/pages/LoginPage'
import { ApiError } from '@/lib/api'
import { login } from '@/lib/auth-api'
import { renderWithProviders } from '@/test/render-with-providers'

// Substitui o módulo inteiro de chamadas por funções falsas.
// É o Http::fake() do front: nenhuma requisição real sai.
vi.mock('@/lib/auth-api', () => ({
  login: vi.fn(),
  register: vi.fn(),
  logout: vi.fn(),
}))

describe('LoginPage', () => {
  beforeEach(() => {
    vi.mocked(login).mockReset()
    localStorage.clear()
  })

  it('mostra o erro devolvido pela API', async () => {
    vi.mocked(login).mockRejectedValue(
      new ApiError(422, 'The given data was invalid.', { email: ['Credenciais inválidas.'] }),
    )
    const user = userEvent.setup()
    renderWithProviders(<LoginPage />)

    // Interage como o usuário: pelo rótulo do campo e pelo nome do botão.
    await user.type(screen.getByLabelText('E-mail'), 'ana@teste.com')
    await user.type(screen.getByLabelText('Senha'), 'errada')
    await user.click(screen.getByRole('button', { name: 'Entrar' }))

    // findBy espera o elemento aparecer (a chamada é assíncrona).
    expect(await screen.findByRole('alert')).toHaveTextContent('Credenciais inválidas.')
    expect(login).toHaveBeenCalledWith('ana@teste.com', 'errada')
  })

  it('guarda o token quando o login dá certo', async () => {
    vi.mocked(login).mockResolvedValue({
      user: { id: 1, name: 'Ana', email: 'ana@teste.com', minutes_balance: 60 },
      token: 'token-de-teste',
    })
    const user = userEvent.setup()
    renderWithProviders(<LoginPage />)

    await user.type(screen.getByLabelText('E-mail'), 'ana@teste.com')
    await user.type(screen.getByLabelText('Senha'), 'senha12345')
    await user.click(screen.getByRole('button', { name: 'Entrar' }))

    await vi.waitFor(() => {
      expect(localStorage.getItem('mini-transcrify-token')).toBe('token-de-teste')
    })
  })
})
