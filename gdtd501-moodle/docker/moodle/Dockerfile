# Multi-stage build: one Moodle source tree, two runtime images.
#   target "php" -> PHP-FPM 8.3 with every extension Moodle 5.3 requires
#   target "web" -> nginx serving only the /public directory (Moodle 5.1+ layout)

ARG MOODLE_VERSION=v5.3.2

# ---------- 1. Fetch Moodle source (official GitHub tag) ----------
FROM alpine:3.22 AS source
ARG MOODLE_VERSION
RUN apk add --no-cache curl tar \
 && mkdir -p /var/www/moodle \
 && curl -fsSL "https://github.com/moodle/moodle/archive/refs/tags/${MOODLE_VERSION}.tar.gz" \
    | tar -xz --strip-components=1 -C /var/www/moodle
COPY config.php /var/www/moodle/config.php

# ---------- 2. PHP-FPM runtime ----------
FROM php:8.3-fpm-bookworm AS php
# Required by admin/environment.xml for 5.3: iconv mbstring curl openssl ctype zip zlib gd
# simplexml spl pcre dom xml xmlreader intl json hash fileinfo sodium filter (+ pgsql driver).
# Already compiled into the official image: iconv mbstring curl openssl ctype zlib simplexml
# spl pcre dom xml xmlreader json hash fileinfo sodium filter.
RUN apt-get update && apt-get install -y --no-install-recommends \
      libpq-dev libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
      libwebp-dev libxml2-dev ghostscript \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" gd intl zip pgsql soap exif opcache \
 && rm -rf /var/lib/apt/lists/*
COPY moodle-php.ini /usr/local/etc/php/conf.d/moodle.ini
COPY fpm-pool.conf  /usr/local/etc/php-fpm.d/zz-moodle.conf
COPY --from=source --chown=root:root /var/www/moodle /var/www/moodle
# moodledata lives in its own volume, outside the web root
RUN mkdir -p /var/moodledata && chown www-data:www-data /var/moodledata
WORKDIR /var/www/moodle

# ---------- 3. nginx (static files + routing) ----------
FROM nginx:1.28-alpine AS web
COPY --from=source /var/www/moodle/public /var/www/moodle/public
COPY nginx.conf /etc/nginx/conf.d/default.conf
