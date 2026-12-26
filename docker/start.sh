#!/bin/sh
set -e
mkdir -p /data/sesje /var/www/html/uploads
chown -R www-data:www-data /data /var/www/html/uploads
exec apache2-foreground
