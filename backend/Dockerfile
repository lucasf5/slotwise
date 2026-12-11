FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev

FROM dunglas/frankenphp:1-php8.3-alpine
RUN install-php-extensions pdo_pgsql redis intl pcntl opcache \
    && apk add --no-cache libcap \
    && setcap -r /usr/local/bin/frankenphp
WORKDIR /app
COPY --from=vendor /app /app
COPY docker/php.ini $PHP_INI_DIR/conf.d/zz-slotwise.ini
COPY docker/entrypoint.sh /usr/local/bin/slotwise-entrypoint
RUN chmod +x /usr/local/bin/slotwise-entrypoint \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /var/lib/slotwise \
    && chown -R www-data:www-data storage bootstrap/cache /var/lib/slotwise /data/caddy /config/caddy
USER www-data
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr SERVER_NAME=:8000
EXPOSE 8000
ENTRYPOINT ["slotwise-entrypoint"]
CMD ["frankenphp", "php-server", "--root", "public/", "--listen", ":8000"]
