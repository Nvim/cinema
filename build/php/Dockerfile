FROM php:8.2.4-apache AS build

RUN apt-get update && \
    apt-get install -y --no-install-recommends curl unzip && \
    docker-php-ext-install mysqli pdo pdo_mysql && \
    rm -rf /var/lib/apt/lists/*

COPY --from=composer:2.6 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock* ./

RUN if [ -f composer.lock ]; then \
        composer install --no-dev --no-interaction --no-progress --no-scripts; \
    else \
        composer install --no-dev --no-interaction --no-progress --no-scripts; \
    fi

FROM php:8.2.4-apache AS runtime

RUN apt-get update && \
    apt-get install -y --no-install-recommends curl && \
    docker-php-ext-install mysqli pdo pdo_mysql && \
    rm -rf /var/lib/apt/lists/*

COPY --from=build /var/www/html/vendor /var/www/html/vendor

RUN echo 'ServerName localhost' >> /etc/apache2/apache2.conf && \
    sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf && \
    sed -i 's/<VirtualHost \*:80>/<VirtualHost \*:8080>/' /etc/apache2/sites-available/000-default.conf && \
    useradd -m -u 1000 appuser && \
    chown -R appuser:appuser /var/www/html

USER appuser
