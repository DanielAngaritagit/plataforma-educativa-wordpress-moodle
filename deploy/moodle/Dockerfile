# syntax=docker/dockerfile:1
# Aula virtual Moodle 4.5 LTS para Render (plan gratis) con base de datos PostgreSQL en Neon.
# Se instala y configura sola en el primer arranque (ver entrypoint.sh). Contexto de build: raíz del repositorio.
FROM php:8.3-apache-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libxml2-dev \
        unzip ca-certificates \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pgsql intl zip gd soap exif opcache \
    && rm -rf /var/lib/apt/lists/*

# Código de Moodle 4.5 LTS y paquete de idioma español (fuera de moodledata: el disco de Render es temporal)
ARG MOODLE_VERSION=405
RUN curl -fsSL "https://download.moodle.org/download.php/direct/stable${MOODLE_VERSION}/moodle-latest-${MOODLE_VERSION}.tgz" -o /tmp/moodle.tgz \
    && rm -rf /var/www/html && tar -xzf /tmp/moodle.tgz -C /var/www && mv /var/www/moodle /var/www/html && rm /tmp/moodle.tgz \
    && mkdir -p /var/www/langpacks \
    && curl -fsSL "https://download.moodle.org/download.php/direct/langpack/4.5/es.zip" -o /tmp/es.zip \
    && unzip -q /tmp/es.zip -d /var/www/langpacks && rm /tmp/es.zip

# Plugin de constancias + scripts de configuración
COPY moodle/local_educert /var/www/html/local/educert
COPY deploy/moodle/configurar_render.php /var/www/html/local/educert/cli/configurar_render.php
COPY deploy/moodle/config.php /var/www/html/config.php
COPY deploy/moodle/db.php deploy/moodle/instalado.php deploy/moodle/mantenimiento.html /opt/moodle/
COPY deploy/moodle/moodle.ini /usr/local/etc/php/conf.d/zz-moodle.ini
COPY deploy/moodle/apache-moodle.conf /etc/apache2/conf-enabled/zz-moodle.conf
COPY deploy/moodle/entrypoint.sh /usr/local/bin/entrypoint-moodle.sh

RUN echo ok > /var/www/html/salud.txt \
    && sed -i 's/\r$//' /usr/local/bin/entrypoint-moodle.sh \
    && chmod +x /usr/local/bin/entrypoint-moodle.sh \
    && mkdir -p /var/moodledata \
    && chown -R www-data:www-data /var/www/html /var/www/langpacks /var/moodledata

EXPOSE 80
ENTRYPOINT ["entrypoint-moodle.sh"]
