# README com cara de projeto open source e logo miniTranscrify

## O que foi pedido e por quê
- Deixar o README com aparência profissional de projeto open source.
- Usar o logo do Transcrify (`~/Desktop/logo-branco.png`) com um "mini" na frente, formando "miniTranscrify", e dizer que é uma versão lightweight e open source do transcrify.com.br.

## O que mudou
- **Logo (`docs/assets/logo-on-dark.png` e `logo-on-light.png`):**
  - O "mini" foi inserido entre o ícone e o "TRANSCRIFY" original, em Avenir Next, alinhado à mesma linha de base.
  - Logo abaixo vem o subtítulo "A lightweight, open-source version of transcrify.com.br".
  - O original é todo branco e sumiria no tema claro do GitHub. Por isso há duas versões: branca para o tema escuro e `#1f2328` para o claro. O README troca entre elas com `<picture>` e `prefers-color-scheme`.
  - O arquivo original na Mesa não foi alterado.
- **Screenshots (`docs/assets/screenshot-list.png` e `screenshot-detail.png`):**
  - Capturas da lista e do detalhe, em 2x.
  - Os dados vêm de um usuário de demonstração temporário ("Ana Souza"), criado pelo tinker e apagado depois, junto com as transcrições dele.
- **`README.md`, reescrito em inglês:**
  - **Cabeçalho centralizado:** logo, frase curta, selos (CI, MIT, PHP, Laravel, React, TypeScript, PHPStan) e links de navegação.
  - **Seções:** About, Features (API e web app), Tech stack, Getting started (API, web app, configuração e imagem de produção), API reference (exemplo e erros em blocos recolhíveis), Architecture, Testing and quality, Project structure, Roadmap, Contributing e License.
  - O conteúdo técnico do README anterior foi mantido. Entrou também o que veio com o front: as variáveis `VITE_API_URL`, a imagem Docker e o job `frontend` do CI.
- **`LICENSE`:** MIT, em nome de Bruno Luiz. O `src/composer.json` já declarava `"license": "MIT"`.

## Acabamentos antes da publicação
- **`.DS_Store`:** o da raiz e o de `docker/` estavam versionados e saíram do Git. Um `.gitignore` na raiz passou a ignorá-los.
- **Template do front:**
  - Título "miniTranscrify", em vez de "vite-app".
  - `lang="pt-BR"`.
  - Favicon com o ícone do logo, em `frontend/public/favicon.png`.
  - O `vite.svg` e o `react.svg`, que não eram usados, foram apagados.
  - O `frontend/README.md` do shadcn foi trocado por um README do app.
- **Banco de desenvolvimento:** os usuários de teste do front foram removidos, com as transcrições e os 18 áudios deles.
- **Checagens antes do commit:** `composer check` com 39 testes; lint, 9 testes e build do front.

## Como foi testado
- **Caminhos:** os quatro arquivos de imagem e os caminhos citados na estrutura do projeto existem.
- **Visual:** o README foi renderizado com o CSS do GitHub (`github-markdown-css`) nos temas claro e escuro, e conferido por screenshot. O logo certo aparece em cada tema.

## Pendências
- **Selo do CI e link de clone:** apontam para `blzbruno/mini-transcrify`. O selo só fica verde depois do primeiro push, quando o CI rodar.
- **Licença:** se preferir outra licença, troque o `LICENSE` e o selo.
