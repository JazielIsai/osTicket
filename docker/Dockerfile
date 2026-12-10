# osTicket — development image
FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libicu-dev \
        libzip-dev libxml2-dev curl msmtp \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd mysqli intl zip opcache \
    && pecl install apcu && docker-php-ext-enable apcu \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY php.ini /usr/local/etc/php/conf.d/osticket.ini
COPY entrypoint.sh /usr/local/bin/osticket-entrypoint
RUN chmod +x /usr/local/bin/osticket-entrypoint

WORKDIR /var/www/html
ENTRYPOINT ["osticket-entrypoint"]
CMD ["apache2-foreground"]
