# Etapa 1: compilar. Tem Node e node_modules, e nada disso vai para a imagem final.
FROM node:22-slim AS build
WORKDIR /app

# Copia só os arquivos de dependência primeiro: se o código mudar e as
# dependências não, o Docker reaproveita esta camada e não reinstala tudo.
COPY package.json package-lock.json ./
RUN npm ci

COPY . .

# O endereço da API entra no BUILD: o Vite o escreve dentro do JavaScript.
# Trocar de API exige um build novo; mudar variável no container não adianta.
ARG VITE_API_URL
ENV VITE_API_URL=$VITE_API_URL
RUN npm run build

# Etapa 2: servir. Só o Nginx e os arquivos estáticos.
FROM nginx:1.27-alpine
COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist /usr/share/nginx/html
