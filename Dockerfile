FROM php:8.2-apache

# Use production PHP configuration so warnings/deprecations are logged instead of breaking HTML/headers
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Install required PHP MySQL extensions
RUN docker-php-ext-install mysqli pdo_mysql \
    && a2enmod rewrite headers

# Set Apache DocumentRoot to /var/www/html/public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf 'ServerName localhost\n<Directory /var/www/html/public>\n\tOptions Indexes FollowSymLinks\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/phphr.conf \
    && a2enconf phphr

WORKDIR /var/www/html

# Copy application source and CA certificates
COPY phphr-main/phphr-main/ /var/www/html/
COPY certs/ /var/www/html/certs/

# Copy entrypoint script (strip CRLF in case edited on Windows)
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh \
    && chown -R www-data:www-data /var/www/html \
    && chmod 755 /var/www/html/certs \
    && chmod 644 /var/www/html/certs/*

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
CMD ["apache2-foreground"]
