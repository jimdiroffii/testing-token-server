FROM php:8.4-apache

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
	&& mkdir /data \
	&& chown www-data:www-data /data

COPY .apache/app.conf /etc/apache2/conf-enabled/zz-app.conf
COPY lib/ /app/lib/
COPY cli/ /app/cli/
COPY src/ /var/www/html/

EXPOSE 80