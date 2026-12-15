FROM php:8.3-apache

# mod_rewrite: o .htaccess encaminha todas as rotas para public/index.php.
# pdo_mysql: driver que o PHP usa para falar com o MySQL.
RUN a2enmod rewrite \
    && docker-php-ext-install pdo_mysql

COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint.sh
RUN chmod +x /usr/local/bin/app-entrypoint.sh

WORKDIR /var/www/html
COPY . /var/www/html

ENTRYPOINT ["/usr/local/bin/app-entrypoint.sh"]
CMD ["apache2-foreground"]
