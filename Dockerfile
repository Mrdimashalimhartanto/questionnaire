FROM php:8.2-fpm

# -------- Base setup --------
ARG user=www
ARG uid=1000
WORKDIR /var/www
USER root

# System deps + PHP extensions
RUN apt-get update && apt-get install -y \
  libzip-dev unzip zip \
  libicu-dev libpng-dev libjpeg-dev libfreetype6-dev \
  libjpeg62-turbo-dev libmariadb-dev \
  git curl \
  && docker-php-ext-configure zip \
  && docker-php-ext-install zip intl pdo_mysql \
  && docker-php-ext-configure gd --with-freetype --with-jpeg \
  && docker-php-ext-install -j$(nproc) gd \
  && docker-php-ext-install gettext \
  && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Non-root user
RUN getent group ${user} || groupadd -g ${uid} ${user} && \
  id -u ${user} || useradd -u ${uid} -ms /bin/bash -g ${user} ${user} && \
  mkdir -p /home/${user}/.composer && chown -R ${user}:${user} /home/${user}

# -------- App code --------
# Salin seluruh project (agar artisan & config tersedia sebelum composer install)
COPY . .

# Pastikan folder cache/logs ada (mencegah "Please provide a valid cache path")
RUN mkdir -p storage/framework/views \
  && mkdir -p storage/framework/cache \
  && mkdir -p storage/logs \
  && mkdir -p bootstrap/cache \
  && chown -R ${user}:${user} storage bootstrap

# Jika .env tidak ada, buat .env minimal (tanpa bergantung .env.example)
# Penting: sertakan APP_KEY= kosong agar artisan key:generate bisa jalan
RUN bash -lc '\
  if [ ! -f ".env" ]; then \
  echo "Membuat .env minimal..."; \
  printf "APP_NAME=Laravel\nAPP_ENV=local\nAPP_KEY=\nAPP_DEBUG=true\nAPP_URL=http://localhost\nLOG_CHANNEL=stack\n" > .env; \
  fi'

# Install dependencies (akan memanggil script composer, aman karena artisan & storage siap)
RUN composer install --no-interaction --prefer-dist --optimize-autoloader

# Generate APP_KEY (sekarang .env sudah ada & punya APP_KEY= kosong)
RUN php artisan key:generate --force

# Ownership final
RUN chown -R ${user}:${user} /var/www

# -------- Runtime --------
USER ${user}
EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
