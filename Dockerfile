# syntax=docker/dockerfile:1
# arr-dashboard: Laravel on FrankenPHP, one container, state in /data (SQLite + app key).

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev --no-scripts

FROM dunglas/frankenphp:1-php8.4-alpine

ARG APP_VERSION=dev
ARG UID=1000
LABEL org.opencontainers.image.title="arr-dashboard" \
      org.opencontainers.image.description="One dashboard for Sonarr, Radarr, Lidarr, Readarr, Prowlarr, Emby, Jellyfin and Plex" \
      org.opencontainers.image.source="https://github.com/jwklijnsma/arr-dashboard" \
      org.opencontainers.image.licenses="MIT" \
      org.opencontainers.image.version="${APP_VERSION}"

RUN install-php-extensions intl opcache pdo_sqlite \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && adduser -D -u "${UID}" app \
 && setcap -r /usr/local/bin/frankenphp \
 && mkdir -p /data /config/caddy /data/caddy \
 && chown -R app:app /data /config/caddy

WORKDIR /app
COPY --from=vendor --chown=app:app /app /app
COPY --chmod=0755 docker/entrypoint.sh /usr/local/bin/arr-dashboard-entrypoint

ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_VERSION=${APP_VERSION} \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/database.sqlite \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    LOG_CHANNEL=stderr \
    SERVER_NAME=:8080 \
    XDG_DATA_HOME=/data \
    XDG_CONFIG_HOME=/config

USER app
VOLUME ["/data"]
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=30s CMD wget -qO- http://127.0.0.1:8080/up >/dev/null || exit 1

ENTRYPOINT ["arr-dashboard-entrypoint"]
CMD ["frankenphp", "php-server", "--listen", ":8080", "--root", "/app/public"]
