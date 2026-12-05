FROM php:8.3-apache

# Match www-data to the host user so bind-mounted uploads/ stay writable
ARG UID=1000
ARG GID=1000
RUN usermod -u ${UID} www-data && groupmod -g ${GID} www-data

# pdo_mysql is the only extension not bundled (mbstring, fileinfo, json, ctype are built in)
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers remoteip \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-compass.ini
COPY docker/apache-proxy.conf /etc/apache2/conf-enabled/zz-proxy.conf

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .

EXPOSE 80
