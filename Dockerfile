FROM php:8.3-apache

EXPOSE 10000

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq5 libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && a2enmod rewrite \
    && apt-get purge -y --auto-remove libpq-dev \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

COPY . .
COPY images/ /opt/mdrrmo-image-seed/
COPY docker-entrypoint.sh /usr/local/bin/mdrrmo-entrypoint

RUN chmod +x /usr/local/bin/mdrrmo-entrypoint \
    && mkdir -p images/uploads images/profile_pics images/report_pictures \
    && chown -R www-data:www-data images/uploads images/profile_pics images/report_pictures

ENTRYPOINT ["mdrrmo-entrypoint"]
CMD ["apache2-foreground"]
