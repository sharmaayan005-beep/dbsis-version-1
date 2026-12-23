FROM php:8.3-apache

ENV DEBIAN_FRONTEND=noninteractive \
    APACHE_DOCUMENT_ROOT=/var/www/html/public

# Install system dependencies and PHP extensions required by CodeIgniter 4 and DBSIS ERP
RUN apt-get update && apt-get install -y --no-install-recommends \
        curl \
        git \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libxml2-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        gd \
        intl \
        mbstring \
        mysqli \
        opcache \
        pdo_mysql \
        zip \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache modules and tune MPM prefork for 512MB container limits (Render Free tier)
RUN a2enmod rewrite headers \
    && printf "ServerName localhost\n" > /etc/apache2/conf-available/servername.conf \
    && printf "<IfModule mpm_prefork_module>\n    StartServers 2\n    MinSpareServers 2\n    MaxSpareServers 4\n    MaxRequestWorkers 15\n    MaxConnectionsPerChild 500\n</IfModule>\n" > /etc/apache2/conf-available/mpm-limits.conf \
    && a2enconf servername mpm-limits

# Configure PHP for production container execution
RUN { \
        echo "expose_php = Off"; \
        echo "display_errors = Off"; \
        echo "log_errors = On"; \
        echo "error_log = /dev/stderr"; \
        echo "memory_limit = 128M"; \
        echo "upload_max_filesize = 20M"; \
        echo "post_max_size = 24M"; \
        echo "max_execution_time = 30"; \
        echo "default_socket_timeout = 10"; \
        echo "date.timezone = UTC"; \
        echo "opcache.enable = 1"; \
        echo "opcache.memory_consumption = 64"; \
        echo "opcache.interned_strings_buffer = 16"; \
        echo "opcache.max_accelerated_files = 10000"; \
        echo "opcache.validate_timestamps = 1"; \
        echo "opcache.revalidate_freq = 60"; \
    } > /usr/local/etc/php/conf.d/dbsis.ini

# Install Composer from official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP dependencies first for better layer caching
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress

# Copy application source
COPY . .

# Generate optimized autoloader after all app/ files are present
RUN composer dump-autoload --optimize --no-dev --no-interaction

# Configure Apache DocumentRoot to public/
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf

# Prepare writable directories and entrypoint
COPY docker/entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh \
    && mkdir -p writable/cache writable/debugbar writable/logs writable/session writable/uploads \
    && chown -R www-data:www-data /var/www/html/writable \
    && chmod -R 775 /var/www/html/writable

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD sh -c 'curl -fsS "http://127.0.0.1:${PORT:-80}/healthz" >/dev/null || exit 1'

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
