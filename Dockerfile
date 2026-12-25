# Version minimale de PHP prise en charge par le package
FROM php:8.3-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev \
    && docker-php-ext-install zip pcntl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Limites d'envoi de l'application de démonstration
RUN printf 'upload_max_filesize=20M\npost_max_size=100M\n' > /usr/local/etc/php/conf.d/drive.ini

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod 755 /usr/local/bin/entrypoint

ENV COMPOSER_HOME=/tmp/composer
WORKDIR /app
EXPOSE 8000

ENTRYPOINT ["entrypoint"]
CMD ["sh", "-c", "php vendor/bin/testbench workbench:build && exec php vendor/bin/testbench serve --host=0.0.0.0 --port=8000"]
