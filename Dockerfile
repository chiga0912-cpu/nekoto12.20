FROM composer:2 AS composer
FROM php:8.3-cli-bookworm
ENV LANG=C.UTF-8 LC_ALL=C.UTF-8
RUN docker-php-ext-install pdo_mysql \
    && apt-get update && apt-get install -y --no-install-recommends git unzip bubblewrap socat ripgrep \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /workspace
