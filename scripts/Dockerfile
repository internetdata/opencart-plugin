FROM php:8.2-apache
RUN apt-get update && apt-get install -y --no-install-recommends libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libzip-dev mariadb-server unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp && docker-php-ext-install -j4 gd zip mysqli \
    && a2enmod rewrite remoteip && rm -rf /var/lib/apt/lists/*
ARG OPENCART
ADD https://github.com/opencart/opencart/releases/download/${OPENCART}/opencart-${OPENCART}.zip /tmp/opencart.zip
