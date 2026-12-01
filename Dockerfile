# ==============================================================================
# Dockerfile — Local Development Container for Laravel 12 + Vite
# ==============================================================================
# This image bundles everything needed to run Laravel 12 and Vite locally
# without requiring PHP, Composer, or Node to be installed on your host OS:
#   - PHP 8.4 CLI + common Laravel extensions (SQLite, Zip, Mbstring, XML, Curl)
#   - Composer 2 (PHP dependency manager)
#   - Node.js 22 LTS + npm (for Vite & Tailwind CSS asset bundling)
# ==============================================================================

FROM php:8.4-cli

# 1. Install system packages required by PHP extensions and Composer.
#    - git & unzip: Composer uses these to download and extract packages.
#    - libsqlite3-dev: Required for PHP's pdo_sqlite extension (our zero-config DB).
#    - libzip-dev, libonig-dev, libxml2-dev, libcurl4-openssl-dev: Standard Laravel deps.
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    curl \
    ca-certificates \
    gnupg \
    libsqlite3-dev \
    libzip-dev \
    libonig-dev \
    libxml2-dev \
    libcurl4-openssl-dev \
    && rm -rf /var/lib/apt/lists/*

# 2. Compile and enable the PHP extensions Laravel & Socialite need.
RUN docker-php-ext-install \
    pdo_sqlite \
    zip \
    mbstring \
    xml \
    curl \
    bcmath

# 3. Copy Composer 2 directly from the official Composer Docker image.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# 4. Install Node.js 22 LTS so we can run Vite (`npm run dev` / `npm run build`).
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

# 5. Set the working directory inside the container to match our bind mount.
WORKDIR /var/www/html

# Expose Laravel's dev server port (8000) and Vite's HMR dev port (5173).
EXPOSE 8000 5173
