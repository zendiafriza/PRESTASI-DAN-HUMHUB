FROM php:8.2-cli-alpine

# Install system dependencies and PHP extensions required by Laravel 12 + MySQL
RUN apk add --no-cache \
        bash \
        curl \
        git \
        unzip \
        icu-dev \
        libzip-dev \
        oniguruma-dev \
        mysql-client \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        bcmath \
        intl \
        zip \
        opcache

# Copy Composer from official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy composer files first for better layer caching
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# Copy application source
COPY . .

# Finish composer autoload & ensure writable storage/cache directories
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache \
    && chmod +x /var/www/html/docker-entrypoint.sh

# Tune PHP CLI server for production memory & responsiveness
RUN printf "memory_limit=256M\nupload_max_filesize=16M\npost_max_size=16M\nopcache.enable=1\nopcache.enable_cli=1\nopcache.memory_consumption=64\nopcache.max_accelerated_files=4000\n" > /usr/local/etc/php/conf.d/app.ini

ENV PORT=8080 \
    PHP_CLI_SERVER_WORKERS=4 \
    LOG_CHANNEL=stderr

EXPOSE 8080

CMD ["/var/www/html/docker-entrypoint.sh"]
