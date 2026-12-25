# Version minimale de PHP prise en charge par le package
FROM php:8.3-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev \
    && docker-php-ext-install zip pcntl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod 755 /usr/local/bin/entrypoint

ENV COMPOSER_HOME=/tmp/composer
WORKDIR /app
EXPOSE 8000

ENTRYPOINT ["entrypoint"]
CMD ["php", "vendor/bin/testbench", "serve", "--host=0.0.0.0", "--port=8000"]
