import '@testing-library/jest-dom/vitest'
import { afterEach } from 'vitest'
import { cleanup } from '@testing-library/react'

// jest-dom acrescenta asserções como toBeInTheDocument() e toBeDisabled().
// cleanup desmonta o que um teste desenhou, para não vazar para o próximo.
afterEach(() => {
  cleanup()
})
