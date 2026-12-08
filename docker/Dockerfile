# Imagem de DESENVOLVIMENTO (PHP 8.3 + Composer + Node 24). Não é usada em produção (HostGator).
FROM php:8.3-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip zip curl libpng-dev libjpeg-dev libfreetype6-dev libonig-dev \
        libxml2-dev libzip-dev libicu-dev default-mysql-client \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd intl zip soap \
    && rm -rf /var/lib/apt/lists/*

RUN { echo "memory_limit=1G"; echo "upload_max_filesize=64M"; echo "post_max_size=64M"; } > /usr/local/etc/php/conf.d/dev.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=node:24-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

ARG UID=1000
ARG GID=1000
RUN groupadd -g ${GID} dev && useradd -m -u ${UID} -g ${GID} -s /bin/bash dev
USER dev
ENV COMPOSER_HOME=/home/dev/.composer PATH="/home/dev/.composer/vendor/bin:${PATH}"
RUN composer global require laravel/installer --no-interaction

WORKDIR /var/www
EXPOSE 8000 5173
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
