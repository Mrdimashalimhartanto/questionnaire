# Gunakan image dasar Laravel Sail dengan PHP 8.3 + Composer
FROM laravelsail/php83-composer:latest

# Install Chromium & semua dependensi pendukung untuk Browsershot dan Puppeteer
RUN apt-get update && apt-get install -y \
    chromium \
    fonts-liberation \
    fonts-noto-cjk \
    libappindicator3-1 \
    libasound2 \
    libatk-bridge2.0-0 \
    libatk1.0-0 \
    libcups2 \
    libdbus-1-3 \
    libgdk-pixbuf2.0-0 \
    libnspr4 \
    libnss3 \
    libx11-xcb1 \
    libxcomposite1 \
    libxdamage1 \
    libxrandr2 \
    libxss1 \
    libxtst6 \
    xdg-utils \
    wget \
    curl \
    ca-certificates \
    unzip \
    fonts-freefont-ttf \
    libzip-dev \
    libicu-dev \
    libjpeg-dev \
    libpng-dev \
    libwebp-dev \
    libxpm-dev \
    libfreetype6-dev \
    locales \
    --no-install-recommends && \
    apt-get clean && rm -rf /var/lib/apt/lists/*

# Tambahkan locale (hindari error font rendering saat PDF)
RUN locale-gen en_US.UTF-8

# Tambahkan symlink ke chromium-browser (Browsershot cari nama ini)
RUN ln -s /usr/bin/chromium /usr/bin/chromium-browser || true

# ✅ Install ekstensi PHP tambahan termasuk GD (penting untuk DomPDF)
RUN docker-php-ext-configure intl && \
    docker-php-ext-install \
    intl \
    pdo_mysql \
    zip \
    bcmath \
    pcntl \
    exif && \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp && \
    docker-php-ext-install gd

# ✅ Install Node.js 18 dan npm
RUN curl -fsSL https://deb.nodesource.com/setup_18.x | bash - && \
    apt-get install -y nodejs && \
    npm install -g npm@10.2.4

# Buat symlink agar bisa dipanggil global
RUN ln -s /usr/bin/node /usr/local/bin/node || true && \
    ln -s /usr/bin/npm /usr/local/bin/npm || true

# ✅ Install Puppeteer secara global (tanpa Chromium bawaan)
ENV PUPPETEER_SKIP_DOWNLOAD=true
RUN npm install -g puppeteer

# ENV untuk Browsershot
ENV BROWSERSHOT_CHROME_PATH="/usr/bin/chromium"
ENV PUPPETEER_EXECUTABLE_PATH="/usr/bin/chromium"
ENV DEBUG=puppeteer:*

# Composer jalan sebagai root
ENV COMPOSER_ALLOW_SUPERUSER=1

# Direktori kerja Laravel
WORKDIR /var/www/html

# Salin project ke dalam container
COPY . .

# Hapus .env lokal (opsional)
RUN rm -f .env

# Buat folder Laravel & atur permission
RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/testing \
    bootstrap/cache && \
    chmod -R 775 storage bootstrap/cache && \
    chown -R www-data:www-data storage bootstrap/cache

# ✅ Install dependency Laravel TANPA scripts
RUN composer install --no-interaction --prefer-dist --optimize-autoloader --ignore-platform-reqs --no-scripts

# Build frontend jika ada package.json
RUN if [ -f package.json ]; then npm install --legacy-peer-deps && npm run build; fi

# Laravel optimisasi & discover
RUN php artisan config:clear && \
    php artisan config:cache && \
    composer dump-autoload && \
    php artisan package:discover --ansi || true

# Set ulang permission storage & cache
RUN chown -R www-data:www-data \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache

# Buka port 8080 untuk Laravel di Savella
EXPOSE 8080

# Jalankan Laravel dev server
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8080"]
