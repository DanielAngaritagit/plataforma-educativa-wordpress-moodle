<?php
/**
 * Plugin Name: Configuración de Render
 * Description: Pasa las variables de entorno de Render al plugin EDU Moodle Sync (URL de Moodle, token, modo demo, SMTP).
 */
defined('ABSPATH') || exit;

$edu_env = static fn(string $k): ?string => (($v = getenv($k)) !== false && $v !== '') ? $v : null;

if ($v = $edu_env('EMS_MOODLE_URL')) {
    define('EMS_MOODLE_URL', rtrim($v, '/'));
}
// Mismo cálculo que hace Moodle (configurar_render.php): el secreto nunca viaja, sólo su hash.
if ($v = $edu_env('EMS_SECRETO_WS')) {
    define('EMS_MOODLE_TOKEN', hash('sha256', $v));
}
if ($edu_env('EMS_MODO_DEMO') === '1') {
    define('EMS_MODO_DEMO', true);
}
foreach (['EMS_WOMPI_PUBLIC_KEY', 'EMS_WOMPI_INTEGRITY', 'EMS_WOMPI_EVENTS_SECRET'] as $k) {
    if ($v = $edu_env($k)) {
        define($k, $v);
    }
}

// Correo saliente opcional (Render no tiene servidor de correo propio)
if ($edu_env('SMTP_HOST')) {
    add_action('phpmailer_init', static function ($m) use ($edu_env) {
        $m->isSMTP();
        $m->Host = $edu_env('SMTP_HOST');
        $m->Port = (int) ($edu_env('SMTP_PORT') ?? 587);
        $m->SMTPSecure = $edu_env('SMTP_SECURE') ?? 'tls';
        $m->SMTPAuth = true;
        $m->Username = $edu_env('SMTP_USER') ?? '';
        $m->Password = $edu_env('SMTP_PASSWORD') ?? '';
        if ($from = $edu_env('SMTP_FROM')) {
            $m->setFrom($from, get_bloginfo('name'));
        }
    });
}
