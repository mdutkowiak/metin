FROM php:8.3-apache
RUN a2enmod remoteip headers && a2dismod -f autoindex status
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/metin.ini
COPY docker/start.sh /usr/local/bin/metin-start
COPY index.php google.php config.php /var/www/html/
COPY app /var/www/html/app
COPY assets /var/www/html/assets
RUN chmod +x /usr/local/bin/metin-start
WORKDIR /var/www/html
ENV METIN_DATA=/data
HEALTHCHECK --interval=60s --timeout=5s --start-period=10s CMD curl -fsS -o /dev/null http://127.0.0.1/ || exit 1
CMD ["metin-start"]
