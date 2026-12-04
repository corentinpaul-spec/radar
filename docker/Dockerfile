# syntax=docker/dockerfile:1.7
FROM dunglas/frankenphp:1-php8.5.12-bookworm AS app

# gd : visuels d'aperçu (webp) et favicons (png) ; pcntl : arrêt propre du worker Messenger sur SIGTERM ; zip : paquet de l'extension.
RUN install-php-extensions gd intl pcntl pdo_sqlite zip \
    && apt-get update \
    && apt-get install -y --no-install-recommends curl unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

ENV SERVER_NAME=:80 \
    APP_ENV=prod \
    APP_DEBUG=0 \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

COPY php.ini /usr/local/etc/php/conf.d/zz-radar.ini

WORKDIR /app

COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-progress --prefer-dist \
    && composer clear-cache

COPY . .

# Les auto-scripts Composer lancent vendor/bin/mate, absent sans les dépendances de dev :
# les étapes utiles sont rejouées ici, importmap avant Tailwind qui scanne assets/vendor.
RUN composer dump-autoload --no-dev --classmap-authoritative \
    && bin/console assets:install public \
    && bin/console importmap:install \
    && bin/console tailwind:build --minify \
    && bin/console asset-map:compile \
    && bin/console cache:warmup

# Sans root : www-data. FrankenPHP garde le port 80 par la capacité CAP_NET_BIND_SERVICE ; var/ (cache, base,
# visuels) et la configuration de Caddy lui appartiennent. Un volume nommé neuf hérite de ces droits ; un volume
# existant est rendu à www-data par le service `migrate` (environments/prod/compose.yaml).
RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && mkdir -p var/data var/storage \
    && chown -R www-data:www-data /app/var /config/caddy /data/caddy

USER www-data

EXPOSE 80
