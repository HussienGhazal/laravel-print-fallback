FROM php:8.3-cli-alpine

RUN apk add --no-cache git unzip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json phpunit.xml ./
RUN composer install --no-interaction --prefer-dist --no-progress

COPY config ./config
COPY src ./src
COPY tests ./tests
COPY resources ./resources

CMD ["./vendor/bin/phpunit"]
