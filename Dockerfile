# ==============================================================================
# Stage 1: Build aset Vite (CSS / JS)
# ==============================================================================
FROM node:20-alpine AS frontend
WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY resources/ ./resources/
COPY vite.config.* ./
COPY public/ ./public/

RUN npm run build

# ==============================================================================
# Stage 2: Runtime PHP 8.3 + Apache untuk Laravel (LabCare)
# ==============================================================================
FROM php:8.3-apache
WORKDIR /var/www/html

# Install dependensi sistem & ekstensi PHP yang umum dipakai Laravel + MySQL
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libzip-dev \
        libpng-dev \
        libonig-dev \
        libxml2-dev \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Set DocumentRoot Apache ke /var/www/html/public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/*.conf \
        /etc/apache2/conf-available/*.conf

# Pastikan AllowOverride All aktif untuk public/ (mendukung .htaccess Laravel)
RUN printf '<Directory /var/www/html/public>\n\tOptions Indexes FollowSymLinks\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n' \
    > /etc/apache2/conf-available/laravel-public.conf \
    && a2enconf laravel-public

# Salin Composer dari image resmi
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copy composer files dulu agar layer vendor bisa di-cache
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# Copy seluruh source code aplikasi
COPY . .

# Salin hasil build Vite dari Stage 1
COPY --from=frontend /app/public/build ./public/build

# Jalankan post-install scripts Composer (jika ada) & rapikan permission
RUN composer dump-autoload --optimize \
    && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 80

CMD ["apache2-foreground"]