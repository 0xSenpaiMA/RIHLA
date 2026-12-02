FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        unzip libicu-dev libonig-dev \
    && docker-php-ext-install intl mbstring pdo_mysql \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/covoiturage-entrypoint
RUN chmod +x /usr/local/bin/covoiturage-entrypoint

WORKDIR /var/www/html
COPY composer.json ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative \
    && mkdir -p var \
    && chown -R www-data:www-data var

ENTRYPOINT ["covoiturage-entrypoint"]
CMD ["apache2-foreground"]
