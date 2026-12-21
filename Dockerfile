FROM php:8.6-fpm-alpine

RUN apk add --no-cache libpng-dev linux-headers oniguruma-dev \
    && docker-php-ext-install -j4 pdo_mysql sockets gd mbstring


COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html/
COPY . .
#RUN composer install

#RUN composer dump-autoload
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install