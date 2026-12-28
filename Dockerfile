FROM php:8.4-apache AS base
RUN docker-php-ext-install -j"$(nproc)" pdo_mysql opcache \
    && a2enmod rewrite \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
RUN apt-get update && apt-get install -y --no-install-recommends libicu-dev \
    && docker-php-ext-install -j"$(nproc)" intl \
    && apt-get purge -y libicu-dev && apt-get clean && rm -rf /var/lib/apt/lists/*
RUN apt-get update && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd \
    && apt-get clean && rm -rf /var/lib/apt/lists/*
RUN printf '%s\n' 'upload_max_filesize=5M' 'post_max_size=52M' 'max_file_uploads=20' > "$PHP_INI_DIR/conf.d/uploads.ini" \
    && mkdir -p /var/www/html/storage/app/public && chown -R www-data:www-data /var/www/html/storage/app
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
WORKDIR /var/www/html

FROM base AS composer-base
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY api/composer.json api/composer.lock ./

FROM composer-base AS development
RUN echo 'opcache.enable=0' > "$PHP_INI_DIR/conf.d/zz-development.ini" \
    && mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data bootstrap/cache storage
RUN --mount=type=cache,target=/root/.composer/cache \
    composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

FROM composer-base AS build
RUN --mount=type=cache,target=/root/.composer/cache \
    composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader
COPY api/ ./
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-dev --optimize --no-interaction

FROM base AS server
COPY --from=build /var/www/html/ ./
COPY database/queries/ /var/www/database/queries/
RUN mkdir -p storage/app/public storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache
EXPOSE 80
