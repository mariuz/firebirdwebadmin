ARG PHP_VERSION=8.5
FROM php:${PHP_VERSION}-apache

ARG PHP_FIREBIRD_VERSION=v6.1.1

RUN apt-get update && apt-get install -y \
    firebird-dev \
    git \
    unzip \
    autoconf \
    build-essential \
    && git clone --branch ${PHP_FIREBIRD_VERSION} --depth 1 https://github.com/FirebirdSQL/php-firebird.git /tmp/php-firebird \
    && cd /tmp/php-firebird \
    && phpize \
    && ./configure \
    && make -j"$(nproc)" \
    && make install \
    && docker-php-ext-install pdo_firebird \
    && docker-php-ext-enable interbase \
    && a2enmod rewrite headers \
    && rm -rf /tmp/php-firebird \
    && apt-get purge -y --auto-remove git autoconf build-essential \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY composer.json /var/www/html/composer.json
COPY src/ /var/www/html/src/
RUN composer install --no-dev --prefer-dist --no-progress --no-interaction --optimize-autoloader

RUN { \
    echo 'error_reporting = E_ALL'; \
    echo 'display_errors = Off'; \
    echo 'display_startup_errors = Off'; \
    echo 'expose_php = Off'; \
    echo 'log_errors = On'; \
    echo 'error_log = /dev/stderr'; \
    echo 'session.use_only_cookies = 1'; \
    echo 'session.use_strict_mode = 1'; \
    echo 'session.cookie_httponly = 1'; \
    echo 'session.cookie_samesite = Lax'; \
    } > /usr/local/etc/php/conf.d/docker-php-logging.ini

RUN { \
    echo 'ServerTokens Prod'; \
    echo 'ServerSignature Off'; \
    echo '<Directory /var/www/html>'; \
    echo '    AllowOverride All'; \
    echo '</Directory>'; \
    } > /etc/apache2/conf-available/security-hardening.conf \
    && a2enconf security-hardening
