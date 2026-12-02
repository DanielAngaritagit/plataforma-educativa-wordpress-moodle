<?php
// Se incluye desde wp-config.php (WORDPRESS_CONFIG_EXTRA). Ajustes para Render + TiDB Cloud.

// URL pública que asigna Render
if ($url = getenv('RENDER_EXTERNAL_URL')) {
    define('WP_HOME', rtrim($url, '/'));
    define('WP_SITEURL', rtrim($url, '/'));
}

// Render termina HTTPS en su proxy y reenvía por HTTP: sin esto WordPress entra en bucle de redirecciones.
if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
    $_SERVER['HTTPS'] = 'on';
}

// TiDB Cloud (y la mayoría de MySQL gestionados) exige TLS
if (getenv('WORDPRESS_DB_SSL') !== '0') {
    define('MYSQL_CLIENT_FLAGS', MYSQLI_CLIENT_SSL);
}

// El disco del contenedor es temporal: nada de editar o actualizar archivos desde el panel.
define('DISALLOW_FILE_EDIT', true);
define('DISALLOW_FILE_MODS', true);
define('AUTOMATIC_UPDATER_DISABLED', true);
define('WP_POST_REVISIONS', 5);
