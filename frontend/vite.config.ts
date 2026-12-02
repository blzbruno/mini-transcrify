/// <reference types="vitest/config" />
// A linha acima ensina o TypeScript a aceitar a chave "test" neste arquivo.
import { resolve } from "node:path"
import tailwindcss from "@tailwindcss/vite"
import react from "@vitejs/plugin-react"
import { defineConfig } from "vite"

// https://vite.dev/config/
export default defineConfig({
  plugins: [react(), tailwindcss()],
  resolve: {
    alias: {
      "@": resolve(import.meta.dirname, "./src"),
    },
  },
  test: {
    // jsdom: um navegador simulado, para os componentes terem document e window.
    environment: "jsdom",
    setupFiles: ["./src/test/setup.ts"],
    // O módulo da API exige a VITE_API_URL. Nos testes, um endereço falso:
    // nenhuma requisição real sai daqui.
    env: {
      VITE_API_URL: "http://api.test",
    },
  },
})
