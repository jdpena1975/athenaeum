FROM php:8.3-apache

RUN a2enmod rewrite \
    && docker-php-ext-install opcache

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '<Directory /var/www/html/public>\n    Options FollowSymLinks\n    AllowOverride All\n    Require all granted\n</Directory>\n' \
       > /etc/apache2/conf-available/athenaeum-unified.conf \
    && a2enconf athenaeum-unified

RUN printf 'upload_max_filesize = 16M\npost_max_size = 20M\nmemory_limit = 256M\n' \
    > /usr/local/etc/php/conf.d/athenaeum-unified.ini \
    && printf 'opcache.enable=1\nopcache.memory_consumption=128\nopcache.interned_strings_buffer=16\nopcache.max_accelerated_files=4000\nopcache.validate_timestamps=0\n' \
    > /usr/local/etc/php/conf.d/opcache.ini

WORKDIR /var/www/html

COPY flight/ ./flight/
COPY includes/ ./includes/
COPY modules/ ./modules/
COPY database/ ./database/
COPY archive-map/ ./archive-map/
COPY views/ ./views/
COPY public/ ./public/

RUN mkdir -p /var/www/html/data /var/www/html/public/uploads \
    && chown -R www-data:www-data /var/www/html/data /var/www/html/archive-map /var/www/html/public/uploads

EXPOSE 80

CMD ["sh", "-c", "mkdir -p /var/www/html/data /var/www/html/public/uploads && chown -R www-data:www-data /var/www/html/data /var/www/html/archive-map /var/www/html/public/uploads && exec apache2-foreground"]
