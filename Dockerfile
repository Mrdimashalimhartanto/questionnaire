FROM php:8.2-fpm

# Arguments
ARG user=www
ARG uid=1000

WORKDIR /var/www

# ✅ Pastikan kita pakai user root untuk install apt packages
USER root

# Install dependencies
RUN apt-get update && apt-get install -y \
  libzip-dev \
  unzip zip \
  libicu-dev \
  libpng-dev \
  libjpeg-dev \
  libfreetype6-dev \
  libjpeg62-turbo-dev \
  libmariadb-dev \
  git curl \
  && docker-php-ext-configure zip \
  && docker-php-ext-install zip intl pdo_mysql gd \
  && rm -rf /var/lib/apt/lists/*
# RUN apt-get update && apt-get install -y \
#     libicu-dev \
#     libmariadb-dev \
#     unzip zip \
#     zlib1g-dev \
#     libzip-dev \  
#     libpng-dev \
#     libjpeg-dev \
#     libfreetype6-dev \
#     libjpeg62-turbo-dev \
#     git curl \
#     && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install gettext intl pdo_mysql

RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
  && docker-php-ext-install -j$(nproc) gd

# Copy Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Tambah user non-root
RUN groupadd -g ${uid} ${user} \
  && useradd -u ${uid} -ms /bin/bash -g ${user} ${user} \
  && mkdir -p /home/${user}/.composer \
  && chown -R ${user}:${user} /home/${user}

# Jangan buat group baru kalau sudah ada
RUN getent group ${user} || groupadd -g ${uid} ${user} && \
  id -u ${user} || useradd -u ${uid} -ms /bin/bash -g ${user} ${user} && \
  mkdir -p /home/${user}/.composer && \
  chown -R ${user}:${user} /home/${user}


# Copy project files
COPY . /var/www
RUN chown -R ${user}:${user} /var/www

# Ganti ke user non-root setelah semua beres
USER ${user}

EXPOSE 9000
CMD ["php-fpm"]
