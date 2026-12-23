FROM php:8.4-cli

# Install system dependencies and PHP extensions required by Laravel 13, PostgreSQL (Neon), and SQLite
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    curl \
    libpq-dev \
    libsqlite3-dev \
    libcurl4-openssl-dev \
    libonig-dev \
    libzip-dev \
    libxml2-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql zip \
    && for ext in pdo_sqlite curl mbstring xml; do \
        php -r "exit(extension_loaded('$ext') ? 0 : 1);" || docker-php-ext-install -j"$(nproc)" "$ext"; \
    done \
    && php -m | grep -E '^(pdo_pgsql|pdo_sqlite|curl|mbstring|zip|xml)$' \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install Composer from official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP dependencies first for better Docker layer caching
COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts --prefer-dist

# Copy application source
COPY . .

# Finish Composer autoload & package discovery without requiring runtime .env
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && sed -i 's/\r$//' /var/www/html/start.sh \
    && chmod +x /var/www/html/start.sh

ENV PORT=8000
EXPOSE 8000

CMD ["/var/www/html/start.sh"]
