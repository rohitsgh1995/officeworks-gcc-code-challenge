# syntax=docker/dockerfile:1

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
RUN composer dump-autoload --no-dev --no-scripts --classmap-authoritative

FROM php:8.4-cli-alpine
WORKDIR /var/www/html

COPY --from=vendor /app ./
COPY docker/entrypoint.sh /usr/local/bin/entrypoint

RUN php artisan package:discover \
    && chmod +x /usr/local/bin/entrypoint \
    && chown -R www-data:www-data storage bootstrap/cache

USER www-data

# PHP's built-in server with several workers is plenty for a local PoC. In AWS this image
# would run FrankenPHP/Octane or php-fpm behind nginx instead; nothing else changes.
ENV PHP_CLI_SERVER_WORKERS=4
EXPOSE 8000

HEALTHCHECK --interval=5s --timeout=3s --retries=12 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1:8000/up') === false ? 1 : 0);"

ENTRYPOINT ["entrypoint"]
# --no-reload: without it artisan serve drops env vars it doesn't know about and ignores
# PHP_CLI_SERVER_WORKERS.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]
