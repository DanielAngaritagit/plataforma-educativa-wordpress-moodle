#!/bin/bash
# Instala y configura WordPress (idempotente: se ejecuta en cada arranque del contenedor).
set -u
WP="runuser -u www-data -- env HOME=/tmp wp --path=/var/www/html"
URL="${RENDER_EXTERNAL_URL:-http://localhost}"

# 1) Esperar a que la imagen oficial copie WordPress y cree wp-config.php
for i in $(seq 1 90); do
    [ -f /var/www/html/wp-config.php ] && [ -f /var/www/html/wp-includes/version.php ] && break
    sleep 2
done

# 2) Esperar la base de datos (TiDB puede tardar unos segundos en "despertar")
for i in $(seq 1 60); do
    php -r '
        mysqli_report(MYSQLI_REPORT_OFF);
        [$h, $p] = array_pad(explode(":", trim((string) getenv("WORDPRESS_DB_HOST"))), 2, "3306");
        if ($h === "" || ctype_digit($h)) {
            fwrite(STDERR, "[wordpress] WORDPRESS_DB_HOST no es válido (\"" . getenv("WORDPRESS_DB_HOST") . "\"). Debe ser host:puerto, p. ej. gateway01.us-east-1.prod.aws.tidbcloud.com:4000\n");
            exit(1);
        }
        $m = mysqli_init();
        $m->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
        $flags = getenv("WORDPRESS_DB_SSL") === "0" ? 0 : MYSQLI_CLIENT_SSL;
        if (@$m->real_connect($h, getenv("WORDPRESS_DB_USER"), getenv("WORDPRESS_DB_PASSWORD"),
                getenv("WORDPRESS_DB_NAME"), (int) $p, null, $flags)) {
            exit(0);
        }
        fwrite(STDERR, "[wordpress] Sin conexión a $h:$p → " . mysqli_connect_error() . "\n");
        exit(1);
    ' && break
    echo "[wordpress] Esperando la base de datos ($i)…"
    sleep 5
done

# 3) Instalar (sólo la primera vez)
if ! $WP core is-installed 2>/dev/null; then
    echo "[wordpress] Instalando WordPress…"
    $WP core install --url="$URL" --title="Academia Andina Digital (demostración)" \
        --admin_user="${WP_ADMIN_USER:-admin}" --admin_password="${WP_ADMIN_PASSWORD:?Falta WP_ADMIN_PASSWORD}" \
        --admin_email="${WP_ADMIN_EMAIL:-admin@example.com}" --skip-email || { echo "[wordpress] ERROR en la instalación"; exit 1; }
fi

# 4) Tema, plugin, enlaces permanentes y contenido de demostración
$WP theme activate andina-demo
$WP plugin activate edu-moodle-sync
$WP option update timezone_string "America/Bogota" >/dev/null
$WP option update blogdescription "Cursos virtuales con constancia verificable por código QR" >/dev/null
$WP rewrite structure '/%postname%/' >/dev/null
$WP rewrite flush >/dev/null
$WP eval-file /usr/local/share/edu/contenido.php
echo "[wordpress] Sitio listo en $URL"
