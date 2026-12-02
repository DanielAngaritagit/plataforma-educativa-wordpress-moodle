<?php
defined('ABSPATH') || exit;

/**
 * Ajustes del plugin. Los secretos pueden (y en producción DEBEN) definirse en wp-config.php
 * como constantes, para que no queden en la base de datos:
 *
 *   define('EMS_MOODLE_URL',          'https://aula.midominio.edu.co');
 *   define('EMS_MOODLE_TOKEN',        '...');   // token del servicio externo
 *   define('EMS_WOMPI_PUBLIC_KEY',    'pub_prod_...');
 *   define('EMS_WOMPI_INTEGRITY',     'prod_integrity_...');
 *   define('EMS_WOMPI_EVENTS_SECRET', 'prod_events_...');
 */
final class EMS_Ajustes
{
    public const OPCION = 'ems_ajustes';

    private const DEFECTOS = [
        'moodle_url'          => '',
        'moodle_token'        => '',
        'moodle_rol_id'       => 5,        // 5 = student en una instalación estándar
        'wompi_public_key'    => '',
        'wompi_integrity'     => '',
        'wompi_events_secret' => '',
        'url_politica_datos'  => '',
        'url_terminos'        => '',
        'entidad_nombre'      => '',
        'entidad_nit'         => '',
        'correo_datos'        => '',      // canal para consultas y reclamos (Ley 1581, arts. 14–15)
        'dias_purga'          => 30,
    ];

    private const CONSTANTES = [
        'moodle_url'          => 'EMS_MOODLE_URL',
        'moodle_token'        => 'EMS_MOODLE_TOKEN',
        'wompi_public_key'    => 'EMS_WOMPI_PUBLIC_KEY',
        'wompi_integrity'     => 'EMS_WOMPI_INTEGRITY',
        'wompi_events_secret' => 'EMS_WOMPI_EVENTS_SECRET',
    ];

    public static function get(string $clave)
    {
        if (isset(self::CONSTANTES[$clave]) && defined(self::CONSTANTES[$clave])) {
            return constant(self::CONSTANTES[$clave]);
        }
        $op = get_option(self::OPCION, []);
        return $op[$clave] ?? self::DEFECTOS[$clave] ?? null;
    }

    public static function definidaEnConfig(string $clave): bool
    {
        return isset(self::CONSTANTES[$clave]) && defined(self::CONSTANTES[$clave]);
    }

    public static function defectos(): array
    {
        return self::DEFECTOS;
    }

    public static function wompiSandbox(): bool
    {
        return str_starts_with((string) self::get('wompi_public_key'), 'pub_test_');
    }

    /**
     * Modo demostración (define('EMS_MODO_DEMO', true) o variable de entorno EMS_MODO_DEMO=1):
     * el pago se simula con un botón y la contraseña del aula se muestra en pantalla en vez de enviarse
     * por correo. Pensado para portafolios y pruebas; NUNCA en un sitio con estudiantes reales.
     */
    public static function modoDemo(): bool
    {
        return defined('EMS_MODO_DEMO') && EMS_MODO_DEMO;
    }
}
