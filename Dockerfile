# Gunakan image dasar Laravel Sail dengan PHP 8.3 + Composer
FROM laravelsail/php83-composer:latest

# Install Chromium & semua dependensi pendukung untuk Browsershot dan Puppeteer
RUN apt-get update && apt-get install -y \
    chromium \
    libxss1 libappindicator3-1 libasound2 \
    libatk-bridge2.0-0 libatk1.0-0 libcups2 libdbus-1-3 \
    libgdk-pixbuf2.0-0 libnspr4 libnss3 libxcomposite1 \
    libxdamage1 libxrandr2 xdg-utils wget curl gnupg \
    ca-certificates fonts-liberation fonts-freefont-ttf \
    libu2f-udev unzip zip git \
    libglib2.0-0 libgbm-dev libxshmfence1 libx11-xcb1 libgtk-3-0 \
    libicu-dev libzip-dev zip pkg-config && \
    mkdir -p /dev/shm

# Install Node.js 18 dan npm
RUN apt-get install -y curl gnupg && \
    curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key | gpg --dearmor -o /usr/share/keyrings/nodesource.gpg && \
    echo "deb [signed-by=/usr/share/keyrings/nodesource.gpg] https://deb.nodesource.com/node_18.x nodistro main" > /etc/apt/sources.list.d/nodesource.list && \
    apt-get update && \
    apt-get install -y nodejs && \
    npm install -g npm@10.2.4

# Buat symlink node dan npm agar bisa dipanggil global
RUN ln -s /usr/bin/node /usr/local/bin/node && \
    ln -s /usr/bin/npm /usr/local/bin/npm

# Install Puppeteer secara global
RUN npm install -g puppeteer

# ENV untuk path Chromium (wajib untuk Browsershot)
ENV BROWSERSHOT_CHROME_PATH="/usr/bin/chromium"
ENV PUPPETEER_EXECUTABLE_PATH="/usr/bin/chromium"

# (Optional) Debug Puppeteer jika butuh log detail
ENV DEBUG=puppeteer:*

# Izinkan composer jalan sebagai root
ENV COMPOSER_ALLOW_SUPERUSER=1

# Tentukan direktori kerja aplikasi Laravel
WORKDIR /var/www/html

# Salin semua isi project ke dalam image
COPY . .

# Hapus .env lokal agar ENV dari deploy tidak ketimpa
RUN rm -f .env

# Buat folder cache Laravel & set permission
RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/testing \
    bootstrap/cache && \
    chmod -R 775 storage bootstrap/cache && \
    chown -R www-data:www-data storage bootstrap/cache

# Install ekstensi PHP tambahan
RUN docker-php-ext-install \
    intl \
    pdo_mysql \
    zip \
    bcmath \
    pcntl \
    exif

# Install dependency Laravel TANPA scripts
RUN composer install --no-interaction --prefer-dist --optimize-autoloader --ignore-platform-reqs --no-scripts

# Build frontend jika menggunakan Tailwind/Vite
RUN if [ -f package.json ]; then npm install --legacy-peer-deps && npm run build; fi

# Jalankan ulang script discover dan cache config
RUN php artisan config:clear && \
    php artisan config:cache && \
    composer dump-autoload && \
    php artisan package:discover --ansi || true

# Set ulang permission untuk folder penting
RUN chown -R www-data:www-data \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache

# Buka port 8080 (untuk Savella)
EXPOSE 8080

# Jalankan Laravel built-in server
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8080"]
