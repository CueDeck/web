# Installation des dépendances avec Composer
FROM composer:latest AS vendor
WORKDIR /src
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize

# Image de production
FROM php:8.3-apache

# Extensions PHP requises
RUN docker-php-ext-install pdo pdo_mysql

# On récupère le code et les dépendances propres
COPY --from=vendor /src/ /var/www/html/

# Droits d'accès pour Apache
RUN a2enmod rewrite \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && chown -R www-data:www-data /var/www/html

# ppour la redirection
RUN echo "PassEnv BASE_PATH" > /etc/apache2/conf-available/expose-env.conf && a2enconf expose-env