# Gunakan image dasar Laravel Sail dengan PHP 8.3 + Composer
FROM laravelsail/php83-composer:latest

# Install Chromium & semua dependensi pendukung untuk Browsershot dan Puppeteer
RUN apt-get update && apt-get install -y \
    chromium \
    libxss1 libappindicator3-1 libasound2 \
    libatk-bridge2.0-0 libatk1.0-0 libcups2 libdbus-1-3 \
    libgdk-pixbuf2.0-0 libnspr4 libnss3 libxcomposite1 \
    libxdamage1 libxrandr2 xdg-utils wget curl gnupg \
    ca-certificates fonts-liberation libu2f-udev unzip zip git \
    libglib2.0-0 libgbm-dev libxshmfence1 libx11-xcb1 libgtk-3-0 \
    libicu-dev libzip-dev zip pkg-config

# Install Node.js 18 dan npm (yang cocok dengan Node 18)
RUN apt-get install -y curl gnupg && \
    curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key | gpg --dearmor -o /usr/share/keyrings/nodesource.gpg && \
    echo "deb [signed-by=/usr/share/keyrings/nodesource.gpg] https://deb.nodesource.com/node_18.x nodistro main" > /etc/apt/sources.list.d/nodesource.list && \
    apt-get update && \
    apt-get install -y nodejs && \
    npm install -g npm@10.2.4

# Buat symlink node dan npm agar bisa dipanggil global
RUN ln -s /usr/bin/node /usr/local/bin/node && \
    ln -s /usr/bin/npm /usr/local/bin/npm

# Install puppeteer secara global
RUN npm install -g puppeteer

# Browsershot akan pakai path ini untuk Chromium
ENV BROWSERSHOT_CHROME_PATH="/usr/bin/chromium"
ENV PUPPETEER_EXECUTABLE_PATH="/usr/bin/chromium"

# Izinkan composer jalan sebagai root
ENV COMPOSER_ALLOW_SUPERUSER=1

# Tentukan direktori kerja
WORKDIR /var/www/html

# Salin semua isi project ke dalam image
COPY . .

# Buat folder cache Laravel supaya tidak error saat artisan discover
RUN mkdir -p storage/framework/{cache,sessions,views,testing} && \
    chmod -R 775 storage bootstrap/cache

# Install hanya ekstensi PHP tambahan yang belum aktif di Sail
RUN docker-php-ext-install \
    intl \
    pdo_mysql \
    zip \
    bcmath \
    pcntl \
    exif

# Install dependency Laravel
RUN composer install --no-interaction --prefer-dist --optimize-autoloader --ignore-platform-reqs

# Jika pakai frontend (Tailwind/Vite), build sekarang
RUN if [ -f package.json ]; then npm install --legacy-peer-deps && npm run build; fi

# Set permission folder Laravel penting
RUN chown -R www-data:www-data \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache

# Buka port 8000
EXPOSE 8000

# Jalankan Laravel built-in server (untuk dev/testing)
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
