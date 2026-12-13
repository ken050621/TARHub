FROM php:8.4-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libpng-dev libjpeg62-turbo-dev libfreetype6-dev libonig-dev libzip-dev tesseract-ocr \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql bcmath mbstring gd zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV APACHE_DOCUMENT_ROOT=/var/www/html/TARHub/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '<Directory /var/www/html/TARHub/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/tarhub.conf \
    && a2enconf tarhub

WORKDIR /var/www/html

COPY TARHub/composer.json TARHub/composer.lock ./TARHub/
RUN cd /var/www/html/TARHub && composer install --no-interaction --prefer-dist

COPY . /var/www/html
COPY docker/entrypoint.sh /usr/local/bin/tarhub-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/tarhub-entrypoint && chmod +x /usr/local/bin/tarhub-entrypoint

EXPOSE 80
ENTRYPOINT ["tarhub-entrypoint"]
CMD ["apache2-foreground"]
