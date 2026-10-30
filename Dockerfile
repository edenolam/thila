FROM php:8.4-apache AS base
RUN apt-get update && apt-get install -y --no-install-recommends libicu-dev libzip-dev libonig-dev libsqlite3-dev unzip \
    && docker-php-ext-install intl pdo_mysql pdo_sqlite mbstring opcache zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf \
    && printf '<Directory /var/www/html/public>\nAllowOverride All\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/thila.conf \
    && a2enconf thila
COPY docker/php.ini /usr/local/etc/php/conf.d/thila.ini
WORKDIR /var/www/html

FROM base AS production
ENV APP_ENV=prod APP_DEBUG=0
COPY . .
RUN composer install --no-dev --no-interaction --optimize-autoloader --no-scripts \
    && php bin/console assets:install public --env=prod --no-debug \
    && chmod +x docker/production-entrypoint.sh
ENTRYPOINT ["/var/www/html/docker/production-entrypoint.sh"]
CMD ["apache2-foreground"]

FROM base AS development
COPY . .
RUN mkdir -p var public/uploads/images && chown -R www-data:www-data var public/uploads
