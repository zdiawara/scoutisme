FROM php:8.1-fpm-alpine

RUN printf 'upload_max_filesize=10M\npost_max_size=55M\nmax_file_uploads=5\n' > /usr/local/etc/php/conf.d/uploads.ini
RUN docker-php-ext-install pdo pdo_mysql sockets
RUN curl -sS https://getcomposer.org/installer | php -- \
    --install-dir=/usr/local/bin --filename=composer

RUN apk update && apk add libpng-dev
RUN docker-php-ext-install gd


COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html/
COPY . .
#RUN composer install

#RUN composer dump-autoload
RUN COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_VENDOR_DIR="/var/www/html" composer install