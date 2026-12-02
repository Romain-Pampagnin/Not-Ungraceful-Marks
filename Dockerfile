# Image de production : FrankenPHP (Caddy + PHP) sert le dossier public/ en HTTP sur le port 8080.
# Le HTTPS est assuré par le Caddy du serveur, placé devant.
FROM dunglas/frankenphp:1-php8.5-bookworm

# pdftotext (lecture des relevés PDF) et unzip (installation des dépendances)
RUN apt-get update \
    && apt-get install -y --no-install-recommends poppler-utils unzip \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions opcache pdo_sqlite \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Dépendances d'abord (mises en cache tant que composer.lock ne change pas)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && php artisan package:discover --ansi

COPY docker/Caddyfile /etc/frankenphp/Caddyfile

# Utilisateur sans privilèges
RUN useradd --create-home --uid 1000 notes \
    && chown -R notes:notes /app/storage /app/bootstrap/cache /config/caddy /data/caddy \
    && chmod +x docker/entrypoint.sh
USER notes

EXPOSE 8080
ENTRYPOINT ["/app/docker/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
