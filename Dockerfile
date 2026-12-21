FROM php:8.3-fpm-alpine

RUN apk add --no-cache --virtual .build-deps linux-headers \
    && docker-php-ext-install pdo pdo_mysql sockets \
    && apk del .build-deps
RUN curl -sS https://getcomposer.org/installer | php -- \
    --install-dir=/usr/local/bin --filename=composer

RUN apk update && apk add libpng-dev
RUN docker-php-ext-install gd


COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html/
COPY . .
#RUN composer install

#RUN composer dump-autoload
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install