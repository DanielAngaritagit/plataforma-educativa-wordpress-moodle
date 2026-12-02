#!/bin/bash
# Arranque de Moodle en Render:
#  1. Apache escucha en $PORT de inmediato (Render ve el servicio "Live"; /salud.txt responde).
#  2. En segundo plano: espera la base de datos → instala Moodle si la base está vacía → aplica
#     actualizaciones pendientes → configura servicio web, token y curso plantilla → cron cada minuto.
#  Mientras instala o actualiza, los visitantes ven la página de mantenimiento (climaintenance.html).
set -uo pipefail

PORT="${PORT:-80}"
sed -i "s/^Listen 80\$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p /var/moodledata && chown -R www-data:www-data /var/moodledata
MANT=/var/moodledata/climaintenance.html
PHP="runuser -u www-data -- php"

(
    cd /var/www/html || exit 1

    for i in $(seq 1 60); do
        php /opt/moodle/instalado.php; rc=$?
        [ "$rc" -ne 2 ] && break
        echo "[moodle] Esperando la base de datos ($i)…"; sleep 5
    done

    if [ "$rc" -eq 1 ]; then
        cp /opt/moodle/mantenimiento.html "$MANT" && chown www-data:www-data "$MANT"
        echo "[moodle] Base vacía: instalando Moodle (tarda varios minutos)…"
        if ! $PHP -d memory_limit=512M admin/cli/install_database.php --agree-license --lang=en \
                --adminuser=admin --adminpass="${MOODLE_ADMIN_PASSWORD:?Falta MOODLE_ADMIN_PASSWORD}" \
                --adminemail="${MOODLE_ADMIN_EMAIL:-admin@example.com}" \
                --fullname="Aula virtual · Academia Andina Digital (demostración)" --shortname="Aula demo"; then
            echo "[moodle] ERROR: la instalación falló. Revise MOODLE_DATABASE_URL y MOODLE_ADMIN_PASSWORD."
            exit 1
        fi
    elif [ "$rc" -eq 2 ]; then
        echo "[moodle] ERROR: no hay conexión con la base de datos. Revise MOODLE_DATABASE_URL."
        exit 1
    fi

    $PHP admin/cli/upgrade.php --is-pending >/dev/null 2>&1
    if [ $? -eq 2 ]; then
        cp /opt/moodle/mantenimiento.html "$MANT" && chown www-data:www-data "$MANT"
        echo "[moodle] Aplicando actualizaciones de plugins…"
        $PHP -d memory_limit=512M admin/cli/upgrade.php --non-interactive
    fi

    $PHP local/educert/cli/configurar_render.php
    rm -f "$MANT"
    echo "[moodle] Aula lista."

    # Cron (finalización de cursos → constancias, contraseñas, limpieza). Sólo corre mientras el servicio está despierto.
    while true; do
        $PHP admin/cli/cron.php >/dev/null 2>&1
        sleep 60
    done
) &

exec apache2-foreground
