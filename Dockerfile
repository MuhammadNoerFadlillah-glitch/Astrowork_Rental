FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql

COPY . /var/www/html/

# Berkas yang tidak boleh ikut tersaji ke publik dihapus dari image.
RUN rm -rf /var/www/html/.git /var/www/html/rental_nusantara.sql \
 && mkdir -p /var/www/html/assets/img/docs /var/www/html/assets/img/payments \
 && chown -R www-data:www-data /var/www/html/assets/img

# Konfigurasi PHP untuk lingkungan produksi.
# display_errors dimatikan agar pesan kesalahan tidak pernah tampil ke
# pengunjung; kesalahan tetap dicatat ke log server lewat log_errors.
RUN printf '%s\n' \
    'upload_max_filesize=10M' \
    'post_max_size=25M' \
    'display_errors=Off' \
    'display_startup_errors=Off' \
    'log_errors=On' \
    'error_reporting=E_ALL' \
    'expose_php=Off' \
    > /usr/local/etc/php/conf.d/app.ini

EXPOSE 80
