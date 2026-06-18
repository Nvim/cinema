FROM php:8.2.4-apache AS build

RUN apt-get update && \
    apt-get install -y --no-install-recommends curl unzip && \
    docker-php-ext-install mysqli pdo pdo_mysql && \
    rm -rf /var/lib/apt/lists/*

COPY --from=composer:2.6 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock* ./

RUN composer install --no-dev --no-interaction --no-progress --no-scripts

FROM php:8.2.4-apache AS runtime

RUN apt-get update && \
    apt-get install -y --no-install-recommends curl && \
    docker-php-ext-install mysqli pdo pdo_mysql && \
    rm -rf /var/lib/apt/lists/*

COPY --from=build /var/www/html/vendor /var/www/html/vendor
COPY app/ /var/www/html/

# Structured logging: PHP errors -> stderr, Apache access log -> JSON.
# Metrics: mod_status served on the unpublished port 8090 for apache-exporter.
COPY build/php/php.ini /usr/local/etc/php/conf.d/zz-cinema.ini
COPY build/php/apache-json-log.conf /etc/apache2/conf-available/json-log.conf
COPY build/php/apache-status.conf /etc/apache2/sites-available/apache-status.conf

RUN echo 'ServerName localhost' >> /etc/apache2/apache2.conf && \
    sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf && \
    echo 'Listen 8090' >> /etc/apache2/ports.conf && \
    sed -i 's/<VirtualHost \*:80>/<VirtualHost \*:8080>/' /etc/apache2/sites-available/000-default.conf && \
    a2enconf json-log && \
    a2enmod status && \
    a2ensite apache-status && \
    sed -i 's|CustomLog \${APACHE_LOG_DIR}/access.log combined|CustomLog ${APACHE_LOG_DIR}/access.log json_access|' /etc/apache2/sites-available/000-default.conf && \
    rm -f /var/log/apache2/access.log /var/log/apache2/error.log /var/log/apache2/other_vhosts_access.log && \
    useradd -m -u 1000 appuser && \
    mkdir -p /var/run/apache2 /var/log/apache2 /var/lock/apache2 /var/log/app && \
    chown -R appuser:appuser /var/run/apache2 /var/log/apache2 /var/lock/apache2 /var/log/app /var/www/html && \
    chmod 1777 /var/log/app

USER appuser
