# ==============================================================================
# Stage 1: Base PHP 8.3 + Apache + Required Extensions
# ==============================================================================
FROM php:8.3-apache-bookworm AS php-base

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    AWS_EC2_METADATA_DISABLED=true

RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libpq-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libwebp-dev \
        libfreetype6-dev \
        libzip-dev \
        libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql \
        pgsql \
        gd \
        zip \
        bcmath \
        intl \
        exif \
        opcache \
    && a2dismod mpm_event mpm_worker || true \
    && a2enmod mpm_prefork rewrite headers deflate expires \
    && sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Konfigurasi PHP produksi (mendukung upload frame PNG, foto HD sesi, & bukti transfer hingga 25MB)
RUN { \
        echo "upload_max_filesize=25M"; \
        echo "post_max_size=25M"; \
        echo "memory_limit=256M"; \
        echo "max_execution_time=60"; \
        echo "expose_php=Off"; \
        echo "opcache.enable=1"; \
        echo "opcache.memory_consumption=128"; \
        echo "opcache.interned_strings_buffer=16"; \
        echo "opcache.max_accelerated_files=10000"; \
        echo "opcache.validate_timestamps=0"; \
        echo "realpath_cache_size=4096K"; \
        echo "realpath_cache_ttl=600"; \
    } > /usr/local/etc/php/conf.d/seframe.ini

COPY docker/apache-performance.conf /etc/apache2/conf-available/seframe-performance.conf
RUN a2enconf seframe-performance

WORKDIR /var/www/html

# ==============================================================================
# Stage 2: Composer Dependencies (PHP 8.3 exact match)
# ==============================================================================
FROM php-base AS vendor-build

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

# ==============================================================================
# Stage 3: Frontend Assets (Node 22 + Vite 8 + Tailwind CSS v4)
# ==============================================================================
FROM node:22-bookworm-slim AS frontend-build

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
COPY --from=vendor-build /var/www/html/vendor ./vendor

RUN npm run build

# ==============================================================================
# Stage 4: Final Production Image for Render
# ==============================================================================
FROM php-base AS production

WORKDIR /var/www/html

COPY . .
COPY --from=vendor-build /var/www/html/vendor ./vendor
COPY --from=frontend-build /app/public ./public

# Siapkan struktur direktori writable untuk Laravel session/cache/logs
RUN mkdir -p \
        storage/framework/sessions \
        storage/framework/views \
        storage/framework/cache/data \
        storage/logs \
        storage/app/public \
        storage/app/private \
        bootstrap/cache \
    && rm -f public/hot bootstrap/cache/*.php \
    && chown -R www-data:www-data storage bootstrap/cache public \
    && chmod -R 775 storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["docker-entrypoint.sh"]
