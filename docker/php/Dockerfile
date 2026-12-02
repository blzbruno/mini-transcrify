FROM php:8.4-fpm

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libicu-dev \
    && docker-php-ext-install pdo_mysql zip intl bcmath pcntl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# ffmpeg traz o ffprobe, que lê a duração de arquivos de áudio.
# Fica antes do "USER dev" porque instalar pacote exige root.
# O rm no final apaga a lista de pacotes baixada, para a imagem não carregar
# dezenas de MB que não serão usados.
RUN apt-get update \
    && apt-get install -y --no-install-recommends ffmpeg \
    && rm -rf /var/lib/apt/lists/*

# PCOV: mede quais linhas os testes executam. Só faz sentido em
# desenvolvimento e CI; numa imagem de produção, deixaria de fora.
RUN pecl install pcov && docker-php-ext-enable pcov

RUN groupadd -g 1000 dev && useradd -u 1000 -g 1000 -m dev
USER dev
WORKDIR /var/www/html
# Copia a configuração para a pasta que o PHP lê automaticamente ao iniciar.
# Todo arquivo .ini em conf.d é carregado, sem precisar editar o php.ini.
COPY uploads.ini /usr/local/etc/php/conf.d/uploads.ini