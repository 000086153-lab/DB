FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install pdo_mysql opcache mbstring \
    && rm -rf /var/lib/apt/lists/*

# La imagen de Apache debe arrancar con un solo MPM. Algunos rebuilds de la
# etiqueta base dejan habilitado event junto con prefork, lo que hace que
# Apache termine con "More than one MPM loaded".
RUN a2dismod -f mpm_event >/dev/null 2>&1 || true
RUN a2dismod -f mpm_worker >/dev/null 2>&1 || true
RUN a2enmod mpm_prefork rewrite headers

COPY docker/php.ini /usr/local/etc/php/conf.d/galaxy.ini
COPY docker/apache-security.conf /etc/apache2/conf-available/galaxy-security.conf
COPY . /var/www/html
COPY docker-entrypoint.sh /usr/local/bin/galaxy-entrypoint

RUN chmod +x /usr/local/bin/galaxy-entrypoint \
    && a2enconf galaxy-security \
    && chown -R www-data:www-data /var/www/html

EXPOSE 80

CMD ["galaxy-entrypoint"]
