# syntax=docker/dockerfile:1
# Sitio WordPress (landing + matrícula) para Render, con base MySQL compatible (TiDB Cloud).
# Se instala y configura solo en el primer arranque. Contexto de build: raíz del repositorio.
FROM wordpress:php8.3-apache

# WP-CLI para instalar y configurar sin pasar por el asistente web
RUN curl -fsSL -o /usr/local/bin/wp https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar \
    && chmod +x /usr/local/bin/wp

# Plugin de matrículas, tema (con los estilos de la landing) y configuración por variables de entorno.
# Se copian a /usr/src/wordpress: la imagen oficial los pasa a /var/www/html al arrancar.
COPY wordpress/edu-moodle-sync /usr/src/wordpress/wp-content/plugins/edu-moodle-sync
COPY wordpress/tema-andina /usr/src/wordpress/wp-content/themes/andina-demo
COPY landing/css/landing.css /usr/src/wordpress/wp-content/themes/andina-demo/assets/landing.css
COPY deploy/wordpress/mu-render.php /usr/src/wordpress/wp-content/mu-plugins/render.php
COPY deploy/wordpress/wp-config-extra.php /usr/src/wp-config-extra.php
COPY deploy/wordpress/contenido.php /usr/local/share/edu/contenido.php
COPY deploy/wordpress/entrypoint.sh /usr/local/bin/entrypoint-wp.sh
COPY deploy/wordpress/configurar-wp.sh /usr/local/bin/configurar-wp.sh

RUN sed -i 's/\r$//' /usr/local/bin/entrypoint-wp.sh /usr/local/bin/configurar-wp.sh \
    && chmod +x /usr/local/bin/entrypoint-wp.sh /usr/local/bin/configurar-wp.sh \
    && chown -R www-data:www-data /usr/src/wordpress/wp-content

# Lo lee el wp-config.php que genera la imagen oficial: HTTPS tras el proxy de Render, URL y TLS hacia la base.
ENV WORDPRESS_CONFIG_EXTRA="require '/usr/src/wp-config-extra.php';"

# TiDB se anuncia como MySQL 8 y WordPress intenta crear las tablas con utf8mb4_unicode_520_ci,
# intercalación que TiDB no soporta (todos los CREATE TABLE fallan). Se fija una compatible.
ENV WORDPRESS_DB_CHARSET=utf8mb4 \
    WORDPRESS_DB_COLLATE=utf8mb4_general_ci

ENTRYPOINT ["entrypoint-wp.sh"]
