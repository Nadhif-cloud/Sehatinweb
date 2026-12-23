FROM php:8.4-apache

# Install system dependencies & PHP extensions for Laravel 13 + SQLite + Image uploads
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libsqlite3-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    libfreetype6-dev \
    libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) pdo pdo_sqlite gd zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Point Apache DocumentRoot to Laravel /public and listen on port 7860 (Hugging Face Spaces default)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf \
    && sed -ri -e 's/Listen 80/Listen 7860/g' /etc/apache2/ports.conf \
    && sed -ri -e 's/:80>/:7860>/g' /etc/apache2/sites-available/000-default.conf \
    && sed -ri -e 's!ErrorLog .*!ErrorLog /dev/stderr!g' /etc/apache2/sites-available/000-default.conf \
    && sed -ri -e 's!CustomLog .*!CustomLog /dev/stdout combined!g' /etc/apache2/sites-available/000-default.conf

# Create non-root UID 1000 user (standard for Hugging Face Spaces)
RUN useradd -m -u 1000 user

WORKDIR /var/www/html

# Copy project files and install production Composer dependencies
COPY . .
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# Normalize line endings, prepare writable directories & public storage symlink for non-root UID 1000
RUN sed -i 's/\r$//' docker/start.sh \
    && chmod +x docker/start.sh \
    && mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache storage/app/public/programs bootstrap/cache database \
    && touch database/database.sqlite \
    && php artisan storage:link --force || true \
    && chown -R 1000:1000 /var/www/html /var/run/apache2 /var/lock/apache2 /var/log/apache2 /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf \
    && chmod -R a+rwX /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && chmod a+rw /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf

USER 1000

EXPOSE 7860

CMD ["bash", "docker/start.sh"]
