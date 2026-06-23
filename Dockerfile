# Stage 1: Build dependencies using Composer
FROM composer:2.7 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# Ignore scripts to prevent Laravel package auto-discovery from failing without full code
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# Stage 2: Final Production Image
FROM php:8.2-fpm-alpine

# Install system dependencies & Nginx & Supervisor
RUN apk add --no-cache \
    nginx \
    supervisor \
    postgresql-dev \
    libpng-dev \
    libzip-dev \
    zip \
    unzip \
    curl \
    && docker-php-ext-install pdo_pgsql gd zip pcntl

# Copy Composer dependencies from Stage 1
COPY --from=vendor /app/vendor /var/www/html/vendor

# Set working directory
WORKDIR /var/www/html

# Copy application files
COPY . .

# Set appropriate permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/storage \
    && chmod -R 775 /var/www/html/bootstrap/cache

# Copy Nginx config
COPY docker/nginx.conf /etc/nginx/http.d/default.conf

# Copy Supervisor config
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Copy Entrypoint
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Expose port 80 for Nginx
EXPOSE 80

# Entrypoint script
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
