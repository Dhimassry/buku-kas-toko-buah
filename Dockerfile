FROM php:8.4-apache-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev \
    && docker-php-ext-install -j2 pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/* \
    && sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:8080>/' /etc/apache2/sites-available/000-default.conf \
    && chmod 0755 /var/www/html

ENV APACHE_RUN_DIR=/tmp/apache2 \
    APACHE_LOCK_DIR=/tmp/apache2 \
    APACHE_PID_FILE=/tmp/apache2/apache2.pid

COPY docker/apache.conf /etc/apache2/conf-enabled/tokobuah.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/tokobuah.ini
COPY api.php auth.php config.php export_excel.php index.php login.php logout.php /var/www/html/
COPY assets/logo.png /var/www/html/assets/logo.png

USER www-data
EXPOSE 8080
