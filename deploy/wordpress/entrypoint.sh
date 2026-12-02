#!/bin/bash
# Arranque de WordPress en Render: Apache en $PORT y, en segundo plano, instalación/configuración idempotente.
set -euo pipefail

PORT="${PORT:-80}"
sed -i "s/^Listen 80\$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

/usr/local/bin/configurar-wp.sh &

# El entrypoint oficial copia WordPress a /var/www/html, genera wp-config.php y arranca Apache.
exec docker-entrypoint.sh apache2-foreground
