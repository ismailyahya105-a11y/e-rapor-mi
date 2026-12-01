# syntax=docker/dockerfile:1

# Stage 1: Build frontend assets with Vite
FROM node:20-alpine AS frontend-builder
WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN npm run build

# Stage 2: Production FrankenPHP container
FROM dunglas/frankenphp:1-php8.4-alpine AS runner

# Install essential PHP extensions for Laravel + PostgreSQL + PDF + ZIP + Image
RUN install-php-extensions \
    pdo_pgsql \
    pdo_mysql \
    gd \
    zip \
    intl \
    bcmath \
    opcache \
    pcntl

# Install Composer binary from official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory to Laravel app root
WORKDIR /app

# Production PHP OPcache & Caddy configuration
COPY docker/php-opcache.ini /usr/local/etc/php/conf.d/99-opcache.ini
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

# Configure FrankenPHP and Laravel runtime environment
ENV SERVER_NAME=":80"
ENV APP_ENV="production"
ENV APP_DEBUG="false"
ENV LOG_CHANNEL="stderr"
ENV LARAVEL_STORAGE_PATH="/tmp/storage"
ENV VIEW_COMPILED_PATH="/app/storage/framework/views"
ENV APP_CONFIG_CACHE="/tmp/storage/bootstrap/config.php"
ENV SESSION_DRIVER="cookie"
ENV CACHE_STORE="file"

# Copy application files
COPY . /app

# Copy compiled frontend assets from Vite build stage
COPY --from=frontend-builder /app/public/build /app/public/build

# Install production Composer dependencies
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# Ensure storage and bootstrap cache directories exist, then pre-compile Laravel caches
RUN mkdir -p \
    /app/storage/framework/cache/data \
    /app/storage/framework/sessions \
    /app/storage/framework/views \
    /app/storage/logs \
    /app/bootstrap/cache \
    && php artisan route:cache --no-interaction \
    && php artisan view:cache --no-interaction \
    && php artisan event:cache --no-interaction \
    && chown -R www-data:www-data /app/storage /app/bootstrap/cache \
    && chmod -R 775 /app/storage /app/bootstrap/cache

# Expose HTTP port 80
EXPOSE 80

# Warm config cache on boot and run FrankenPHP with optimized Caddyfile
CMD ["/usr/local/bin/docker-entrypoint.sh"]
