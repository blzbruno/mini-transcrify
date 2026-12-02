/// <reference types="vite/client" />

// Declara as variáveis VITE_ que o projeto usa. Sem isso,
// import.meta.env.VITE_API_URL seria "any" e um erro de digitação passaria.
interface ImportMetaEnv {
  readonly VITE_API_URL: string
}

interface ImportMeta {
  readonly env: ImportMetaEnv
}
