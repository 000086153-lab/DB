FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install pdo_mysql opcache mbstring \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/galaxy.ini
COPY . /var/www/html
COPY docker-entrypoint.sh /usr/local/bin/galaxy-entrypoint

RUN chmod +x /usr/local/bin/galaxy-entrypoint \
    && chown -R www-data:www-data /var/www/html

EXPOSE 80

ENTRYPOINT ["galaxy-entrypoint"]
