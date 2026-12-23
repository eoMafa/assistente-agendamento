FROM php:8.4-cli

RUN apt-get update && apt-get install -y unzip libpq-dev \
    && docker-php-ext-install pdo_pgsql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload

CMD ["php", "artisan", "serve", "--host=0.0.0.0"]