# Dockerfile — how Render builds SafeMed: PHP 8.2 + Apache, with the mysqli extension.
FROM php:8.2-apache

# mysqli = the MySQL driver the classes use. (curl, needed for Paystack, is already included.)
RUN docker-php-ext-install mysqli

# Production PHP settings + bigger upload limit for prescription photos
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && { echo 'upload_max_filesize = 5M'; echo 'post_max_size = 8M'; echo 'expose_php = Off'; echo 'date.timezone = Africa/Accra'; } \
    > "$PHP_INI_DIR/conf.d/safemed.ini"

# Render sends traffic to the port in $PORT (10000 by default). Make Apache listen there,
# and let the .htaccess files (which block core/, classes/, error/ ...) take effect.
ENV PORT=10000
RUN sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf \
 && sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && echo 'ServerName localhost' >> /etc/apache2/apache2.conf \
 && a2enmod headers

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/error

EXPOSE 10000
