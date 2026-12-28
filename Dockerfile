FROM php:8.2-apache
RUN docker-php-ext-install pdo_mysql
COPY . /var/www/html/
RUN rm -rf /var/www/html/.git /var/www/html/rental_nusantara.sql \
 && mkdir -p /var/www/html/assets/img/docs /var/www/html/assets/img/payments \
 && chown -R www-data:www-data /var/www/html/assets/img
RUN printf 'upload_max_filesize=10M\npost_max_size=25M\n' > /usr/local/etc/php/conf.d/uploads.ini
EXPOSE 80
