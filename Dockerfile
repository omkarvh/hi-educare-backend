# ProjectWorlds Multi-School ERP — production image
# PHP 8.4 FPM + Nginx + Chromium (for spatie/browsershot PDF generation)
FROM php:8.4-fpm-bookworm

# --- System deps + PHP extension build libs + Chromium (for browsershot) ---
RUN apt-get update && apt-get install -y --no-install-recommends \
        nginx supervisor \
        libicu-dev libzip-dev libpng-dev libjpeg-dev libfreetype6-dev \
        libonig-dev zip unzip git curl \
        chromium fonts-liberation \
        fonts-noto-core fonts-noto-color-emoji fonts-noto-devanagari fonts-indic \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql mysqli mbstring gd zip intl bcmath sockets exif pcntl opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# --- Node.js 20 (for `npm run build` of the Vite/AdminLTE assets) ---
RUN curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# --- Composer ---
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# v3.6.0 renders PDFs through chrome-php (PHP drives Chrome over the DevTools
# protocol) instead of Node + Puppeteer. The system Chromium serves both.
#
# BROWSERSHOT_CHROME_PATH stays so PDF_DRIVER=browsershot remains a working
# rollback. PDF_CHROME_PATH would fall back to it anyway; set explicitly so it
# is obvious which binary renders.
#
# Debian's chromium is a real .deb, not the Ubuntu snap stub that cannot launch
# from inside a service — this path is safe in a container.
ENV PUPPETEER_SKIP_CHROMIUM_DOWNLOAD=true \
    BROWSERSHOT_CHROME_PATH=/usr/bin/chromium \
    PDF_DRIVER=chrome \
    PDF_CHROME_PATH=/usr/bin/chromium \
    PDF_CHROME_NO_SANDBOX=true \
    PDF_CHROME_FLAGS=--disable-dev-shm-usage

WORKDIR /var/www/html

# --- PHP production config ---
RUN { \
      echo "memory_limit=512M"; \
      echo "upload_max_filesize=64M"; \
      echo "post_max_size=64M"; \
      echo "max_execution_time=300"; \
      echo "opcache.enable=1"; \
      echo "opcache.jit=tracing"; \
      echo "opcache.jit_buffer_size=64M"; \
      echo "opcache.validate_timestamps=0"; \
    } > /usr/local/etc/php/conf.d/zz-app.ini

# --- Dependencies first (better layer caching) ---
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY package.json package-lock.json* ./
RUN npm install --legacy-peer-deps --no-audit --no-fund

# --- Application code ---
COPY . .

# --- Finalize: autoload, build assets, prune node_modules ---
RUN composer dump-autoload --optimize --no-scripts \
    && npm run build \
    && rm -rf node_modules \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/nginx.conf      /etc/nginx/sites-available/default
COPY docker/supervisord.conf /etc/supervisor/conf.d/app.conf
COPY docker/entrypoint.sh    /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

EXPOSE 80
ENTRYPOINT ["entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisor/conf.d/app.conf", "-n"]
