FROM dunglas/frankenphp:1-php8.4

WORKDIR /app

RUN install-php-extensions gd intl opcache zip @composer \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

ARG APP_ENV=dev
ENV APP_ENV=$APP_ENV \
    SERVER_NAME=:80

COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-scripts --no-autoloader --no-progress

COPY . ./
RUN composer dump-autoload \
    && composer run-script post-install-cmd \
    && if [ "$APP_ENV" = "prod" ]; then php bin/console tailwind:build --minify && php bin/console asset-map:compile; fi

EXPOSE 80
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
