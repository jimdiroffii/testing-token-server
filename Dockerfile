FROM php:8.4-apache

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY .apache/app.conf /etc/apache2/conf-enabled/zz-app.conf
COPY src/ /var/www/html/

EXPOSE 80