# ============================================================
#                   PHP Dependencies builder
# ============================================================

FROM composer:2.1.5 as vendor

WORKDIR /builder

# In the composer.json there is a "classmap: database". So we copy:
COPY database/ database/
COPY ["composer.json","composer.lock","./"]

# composer.json dependencies are installed 
# --no-interaction: It doesn't suppose user interaction 
# --no-dev: Ignores the installment of require-dev defined packages
RUN composer install \
    --ignore-platform-reqs \
    --no-interaction \
    --no-plugins \
    --no-scripts \
    --prefer-dist

# ============================================================
#                          Application
# ============================================================

# The app uses PHP 8.1
FROM php:8.1-fpm-alpine3.21

ARG php_port

WORKDIR /var/www

# Set up PHP configuration
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && sed -i 's/^memory_limit = .*/memory_limit = 1G/' "$PHP_INI_DIR/php.ini"
RUN sed -i \
    -e "s/^pm = .*/pm = ondemand/g" \
    -e "s/^pm.max_children = .*/pm.max_children = 30/g" \
    -e "s/^pm.start_servers = .*/pm.start_servers = 10/g" \
    -e "s/^pm.min_spare_servers = .*/pm.min_spare_servers = 10/g" \
    -e "s/^pm.max_spare_servers = .*/pm.max_spare_servers = 25/g" \
    /usr/local/etc/php-fpm.d/www.conf

# Update and install dependencies
RUN apk update \
    && apk add --no-cache --repository http://dl-cdn.alpinelinux.org/alpine/edge/testing/ --allow-untrusted php81-dev \
    php81-common \
    php81-gd \
    php81-curl \
    php81-mbstring \
    php81-xml \
    php81-zip \
    php81-calendar \
    php81-fpm \
    build-base \
    unixodbc \
    unixodbc-dev \
    libzip-dev \
    libtool \
    make \
    curl \
    gnupg \
    autoconf \
    libpng \
    libpng-dev \
    openssl-dev \
    vim \
    git \
    zip \
    unzip

# Install PHP Extension
RUN docker-php-ext-install calendar
RUN docker-php-ext-install gd
RUN docker-php-ext-install zip

# Install MongoDB extension for PHP
RUN pecl install mongodb-1.19.4 \
    && echo "extension=mongodb.so" >> $PHP_INI_DIR/conf.d/php.ini
    
# Change PHP-FPM to listen on port 9001
RUN sed -i "s/^listen = .*/listen = 0.0.0.0:$php_port/" /usr/local/etc/php-fpm.d/www.conf \
    && sed -i "s/^listen = .*/listen = 0.0.0.0:$php_port/" /usr/local/etc/php-fpm.d/zz-docker.conf

# Install required dependencies and download the Microsoft ODBC package along with its signature
RUN apk update && apk add --no-cache \
    bash \
    ca-certificates \
    --virtual .build-deps \
    && curl -O https://download.microsoft.com/download/e/4/e/e4e67866-dffd-428c-aac7-8d28ddafb39b/msodbcsql17_17.10.6.1-1_amd64.apk \
    && curl -O https://download.microsoft.com/download/e/4/e/e4e67866-dffd-428c-aac7-8d28ddafb39b/mssql-tools_17.10.1.1-1_amd64.apk \
    && curl -O https://download.microsoft.com/download/e/4/e/e4e67866-dffd-428c-aac7-8d28ddafb39b/msodbcsql17_17.10.6.1-1_amd64.sig \
    && curl -O https://download.microsoft.com/download/e/4/e/e4e67866-dffd-428c-aac7-8d28ddafb39b/mssql-tools_17.10.1.1-1_amd64.sig \
    && curl https://packages.microsoft.com/keys/microsoft.asc | gpg --import - \
    && gpg --verify msodbcsql17_17.10.6.1-1_amd64.sig msodbcsql17_17.10.6.1-1_amd64.apk \
    && gpg --verify mssql-tools_17.10.1.1-1_amd64.sig mssql-tools_17.10.1.1-1_amd64.apk \
    && apk add --no-cache --allow-untrusted msodbcsql17_17.10.6.1-1_amd64.apk \
    && apk add --no-cache --allow-untrusted mssql-tools_17.10.1.1-1_amd64.apk \
    && rm -f msodbcsql17_17.10.6.1-1_amd64.apk \
    && rm -f mssql-tools_17.10.1.1-1_amd64.apk \
    && rm -f msodbcsql17_17.10.6.1-1_amd64.sig \
    && rm -f mssql-tools_17.10.1.1-1_amd64.sig \
    && apk del .build-deps

# Instalar dependencias necesarias para compilar extensiones
RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS linux-headers \
    && pecl install xdebug \
    && docker-php-ext-enable xdebug \
    # Limpiar archivos temporales para ahorrar espacio
    && apk del .build-deps

COPY xdebug.ini /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini

# Install Microsoft Drivers for PHP for SQL Server
RUN pecl install sqlsrv-5.11.1 \
    && pecl install pdo_sqlsrv-5.11.1

# Enable SQL Server extensions in PHP
RUN echo "extension=sqlsrv.so" > /usr/local/etc/php/conf.d/sqlsrv.ini \
    && echo "extension=pdo_sqlsrv.so" > /usr/local/etc/php/conf.d/pdo_sqlsrv.ini

# Install and enable Redis (without igbinary)
RUN pecl install redis \
    && echo "extension=redis.so" > /usr/local/etc/php/conf.d/redis.ini

# Copy composer dependencies from the vendor stage
COPY --from=vendor /builder/vendor/ ./vendor/
COPY --from=vendor /usr/bin/composer /usr/bin/composer

# Create system's user
RUN adduser --disabled-password -u 1000 -h /home/php php \
    && addgroup php www-data \
    && addgroup php root

# Copy the application files
COPY --chown=php:www-data . .

# Set proper permissions
RUN chown -R php:www-data public/ storage/ bootstrap/cache/ && \
    chmod -R 0777 storage/ bootstrap/cache/ public/

# Expose the default PHP-FPM port, for the sake of documentation
EXPOSE $php_port

# Start the PHP-FPM process
CMD ["php-fpm", "-F", "-R"]
