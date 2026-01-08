# Installation des dépendances avec Composer
FROM composer:latest AS vendor
WORKDIR /src
COPY composer.json composer.phar ./
RUN composer install --no-dev --no-scripts --no-autoloader --ignore-platform-reqs
COPY . .
RUN composer dump-autoloader --no-dev --optimize