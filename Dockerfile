# Use PHP with Apache
FROM php:8.4-apache

# Install MySQL support and required packages
RUN apt-get update && apt-get install -y unzip \
    && docker-php-ext-install mysqli \
    && rm -rf /var/lib/apt/lists/*

# Verify required PHP extensions
RUN php -r 'exit(extension_loaded("curl") && extension_loaded("mysqli") ? 0 : 1);'
# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy Composer files
COPY composer.json composer.lock ./

# Install production dependencies
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
# Copy website files into Apache
COPY . /var/www/html/

# Configure production security and error logging
RUN printf 'display_errors=Off\nlog_errors=On\nerror_log=/dev/stderr\nexpose_php=Off\nsession.cookie_httponly=1\nsession.cookie_samesite=Lax\nsession.use_strict_mode=1\n' \
    > /usr/local/etc/php/conf.d/production.ini

# Reduce Apache version disclosure
RUN printf 'ServerTokens Prod\nServerSignature Off\n' \
    > /etc/apache2/conf-available/security-hardening.conf \
    && a2enconf security-hardening

# Enable Apache to use Render's port
RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf
RUN sed -i 's/<VirtualHost *:80>/<VirtualHost *:10000>/' /etc/apache2/sites-available/000-default.conf

# Start Apache
CMD ["apache2-foreground"]