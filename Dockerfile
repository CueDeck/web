# Installation des dépendances avec Composer
FROM composer:latest AS vendor
WORKDIR /src
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --ignore-platform-reqs
COPY . .
RUN composer dump-autoloader --no-dev --optimize

# Image de production
FROM php:8.3-apache

# Extensions PHP requises
RUN docker-php-ext-install pdo pdo_mysql

# On récupère le code et les dépendances propres
COPY --from=vendor /src/ /var/www/html/

# Droits d'accès pour Apache
RUN chown -R www-data:www-data /var/www/html \
    && a2enmod rewrite