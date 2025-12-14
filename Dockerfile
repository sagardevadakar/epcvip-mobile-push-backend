# ------------------------------
# Dockerfile for PHP 8.3 + Symfony 6 (Production-ready)
# ------------------------------

FROM php:8.3-fpm

# ------------------------------
# Set working directory
# ------------------------------
WORKDIR /app

# ------------------------------
# Install system dependencies
# ------------------------------
RUN apt-get update && apt-get install -y \
    gnupg \
    g++ \
    procps \
    openssl \
    git \
    unzip \
    curl \
    zlib1g-dev \
    libzip-dev \
    libfreetype6-dev \
    libpng-dev \
    libjpeg-dev \
    libicu-dev \
    libonig-dev \
    libxslt1-dev \
    libpq-dev \
    acl \
    zip \
    pkg-config \
    && rm -rf /var/lib/apt/lists/* \
    && echo 'alias sf="php bin/console"' >> ~/.bashrc

# ------------------------------
# Configure GD
# ------------------------------
RUN docker-php-ext-configure gd --with-jpeg --with-freetype

# ------------------------------
# Install PHP extensions
# ------------------------------
RUN docker-php-ext-install \
    pdo \
    pdo_pgsql \
    zip \
    xsl \
    gd \
    intl \
    opcache \
    exif \
    mbstring

# ------------------------------
# Install APCu and Xdebug
# ------------------------------
RUN pecl install apcu xdebug \
    && docker-php-ext-enable apcu xdebug

# ------------------------------
# Install Composer
# ------------------------------
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# ------------------------------
# Copy project files
# ------------------------------
COPY --chown=www-data:www-data . /app

# ------------------------------
# Custom PHP configuration
# ------------------------------
COPY ./docker/php.ini /usr/local/etc/php/conf.d/custom.ini

# ------------------------------
# Set environment for production
# ------------------------------
ENV APP_ENV=prod
ENV COMPOSER_ALLOW_SUPERUSER=1

# ------------------------------
# Install composer dependencies (production)
# ------------------------------
# --no-dev avoids dev packages like DebugBundle
# --no-scripts prevents running cache:clear which would fail without DebugBundle
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist --no-scripts

# ------------------------------
# Copy ECS environment file if exists
# ------------------------------
RUN mv /app/.env_ecs /app/.env || true

# ------------------------------
# Expose PHP-FPM port
# ------------------------------
EXPOSE 9000
