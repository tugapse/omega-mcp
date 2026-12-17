FROM php:8.5-fpm

RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libicu-dev \
    && docker-php-ext-install intl opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN { \
    echo 'memory_limit = 256M'; \
    echo 'max_execution_time = 60'; \
    echo 'opcache.enable = 1'; \
    echo 'opcache.validate_timestamps = 1'; \
} > /usr/local/etc/php/conf.d/omega-mcp.ini

WORKDIR /app
