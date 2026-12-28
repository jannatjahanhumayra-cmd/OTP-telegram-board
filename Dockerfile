FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    libcurl4-openssl-dev libsqlite3-dev \
    && docker-php-ext-install curl pdo_sqlite sqlite3 \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY MiahSMS_V5_Premium.php /var/www/html/index.php

RUN chown -R www-data:www-data /var/www/html
EXPOSE 80
