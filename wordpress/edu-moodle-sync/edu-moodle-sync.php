<?php
/**
 * Plugin Name:       EDU Moodle Sync (Colombia)
 * Description:       Matrícula desde WordPress con pago (Wompi o WooCommerce) y sincronización automática con Moodle vía REST Web Services. Incluye autorización de datos personales (Ley 1581 de 2012) y consentimiento de acudiente para menores.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Equipo EdTech
 * License:           GPL-2.0-or-later
 * Text Domain:       edu-moodle-sync
 */

defined('ABSPATH') || exit;

define('EMS_VERSION', '1.0.0');
define('EMS_FILE', __FILE__);
define('EMS_DIR', plugin_dir_path(__FILE__));
define('EMS_URL', plugin_dir_url(__FILE__));
/** Versión del texto de autorización de tratamiento de datos. Cámbiela cada vez que modifique la política. */
define('EMS_VERSION_POLITICA', '2026-01');

require_once EMS_DIR . 'includes/class-ems-ajustes.php';
require_once EMS_DIR . 'includes/class-ems-moodle-client.php';
require_once EMS_DIR . 'includes/class-ems-matriculas.php';
require_once EMS_DIR . 'includes/class-ems-cursos.php';
require_once EMS_DIR . 'includes/class-ems-formulario.php';
require_once EMS_DIR . 'includes/class-ems-wompi.php';
require_once EMS_DIR . 'includes/class-ems-woocommerce.php';
require_once EMS_DIR . 'includes/class-ems-privacidad.php';
require_once EMS_DIR . 'includes/class-ems-admin.php';

register_activation_hook(__FILE__, ['EMS_Matriculas', 'instalar']);
register_deactivation_hook(__FILE__, static function () {
    wp_clear_scheduled_hook('ems_purgar_pendientes');
});

add_action('plugins_loaded', static function () {
    EMS_Cursos::init();
    EMS_Formulario::init();
    EMS_Wompi::init();
    EMS_WooCommerce::init();
    EMS_Matriculas::init();
    EMS_Privacidad::init();
    if (is_admin()) {
        EMS_Admin::init();
    }
});
