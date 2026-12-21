# syntax=docker/dockerfile:1
FROM dunglas/frankenphp:1-php8.5 AS base
# The binary carries a file capability for ports below 1024. The app listens on
# 8080, and the kernel refuses to start such a binary once a pod drops all
# capabilities, so the capability is removed.
RUN install-php-extensions bcmath pdo_pgsql \
    && setcap -r /usr/local/bin/frankenphp \
    && useradd --uid 10001 --no-create-home app
WORKDIR /app
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    CACHE_STORE=array \
    SERVER_NAME=:8080 \
    XDG_CONFIG_HOME=/tmp/config \
    XDG_DATA_HOME=/tmp/data

FROM base AS build
RUN apt-get update && apt-get install -y --no-install-recommends unzip
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_CACHE_DIR=/cache
COPY composer.json composer.lock ./
RUN --mount=type=cache,target=/cache composer install --no-dev --no-scripts --no-autoloader --prefer-dist
COPY . .
RUN composer dump-autoload --no-dev --optimize

FROM build AS test
ENV APP_ENV=testing
RUN --mount=type=cache,target=/cache composer install --prefer-dist
CMD ["vendor/bin/phpunit"]

FROM base AS app
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
# Files stay owned by root: the app never writes to its own code. The one
# exception is the directory where Blade puts compiled templates.
COPY --from=build /app /app
RUN chown app storage/framework/views
USER 10001
EXPOSE 8080
