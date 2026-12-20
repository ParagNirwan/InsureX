FROM php:8.5-cli

# git + unzip: Composer needs them to download packages
# pdo_mysql: lets Doctrine talk to MySQL
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql

# Take the composer binary from the official Composer image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Same path the volume in docker-compose.yml mounts to
WORKDIR /var/www/html

EXPOSE 8000

# Built-in PHP server, serving Symfony's public/ folder
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]
