<?php
defined('ABSPATH') || exit;

/**
 * Derechos del titular (Ley 1581, art. 8: conocer, actualizar, rectificar, suprimir).
 * Se integra con las herramientas nativas de WordPress: Herramientas → Exportar / Borrar datos personales.
 * Nota: suprimir aquí NO borra la cuenta de Moodle; hágalo también en Moodle (Privacidad y políticas → Solicitudes de datos).
 */
final class EMS_Privacidad
{
    public static function init(): void
    {
        add_filter('wp_privacy_personal_data_exporters', static function ($e) {
            $e['edu-moodle-sync'] = ['exporter_friendly_name' => 'Matrículas (aula virtual)', 'callback' => [self::class, 'exportar']];
            return $e;
        });
        add_filter('wp_privacy_personal_data_erasers', static function ($e) {
            $e['edu-moodle-sync'] = ['eraser_friendly_name' => 'Matrículas (aula virtual)', 'callback' => [self::class, 'borrar']];
            return $e;
        });
        add_action('admin_init', static function () {
            if (function_exists('wp_add_privacy_policy_content')) {
                wp_add_privacy_policy_content('EDU Moodle Sync', self::textoPolitica());
            }
        });
    }

    public static function exportar(string $email, int $pagina = 1): array
    {
        global $wpdb;
        $filas = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . EMS_Matriculas::tabla() . ' WHERE email = %s OR acudiente_email = %s', $email, $email), ARRAY_A);
        $data = [];
        foreach ($filas as $f) {
            $campos = [];
            foreach (['referencia', 'estado', 'nombres', 'apellidos', 'tipo_doc', 'num_doc', 'email', 'telefono', 'ciudad', 'fecha_nacimiento',
                      'acudiente_nombre', 'acudiente_email', 'consentimiento_version', 'consentimiento_fecha', 'creado'] as $k) {
                $campos[] = ['name' => $k, 'value' => (string) $f[$k]];
            }
            $campos[] = ['name' => 'curso', 'value' => get_the_title((int) $f['curso_post_id'])];
            $data[] = ['group_id' => 'ems_matriculas', 'group_label' => 'Matrículas', 'item_id' => 'ems-' . $f['id'], 'data' => $campos];
        }
        return ['data' => $data, 'done' => true];
    }

    /** Seudonimiza: conserva el registro contable (referencia, valor, fecha) y elimina los datos personales. */
    public static function borrar(string $email, int $pagina = 1): array
    {
        global $wpdb;
        $n = $wpdb->query($wpdb->prepare(
            'UPDATE ' . EMS_Matriculas::tabla() . " SET nombres = 'SUPRIMIDO', apellidos = 'SUPRIMIDO', num_doc = CONCAT('X', id), email = CONCAT('suprimido-', id, '@invalid'),
             telefono = '', ciudad = '', fecha_nacimiento = NULL, acudiente_nombre = '', acudiente_num_doc = '', acudiente_email = ''
             WHERE email = %s OR acudiente_email = %s", $email, $email
        ));
        return [
            'items_removed'  => (int) $n > 0,
            'items_retained' => (int) $n > 0,
            'messages'       => (int) $n > 0 ? ['Se conservan referencia, valor y fecha de pago por obligación contable/tributaria; la cuenta de Moodle debe suprimirse aparte.'] : [],
            'done'           => true,
        ];
    }

    private static function textoPolitica(): string
    {
        return '<p>Al matricularse recogemos nombres, documento de identidad, correo, celular, ciudad y fecha de nacimiento, y, para menores de 18 años, ' .
            'los datos de su representante legal. Finalidades: gestionar la matrícula y el pago, crear la cuenta del aula virtual (Moodle), hacer seguimiento académico ' .
            'y expedir la constancia de asistencia. El pago lo procesa la pasarela (no almacenamos datos de tarjetas). Guardamos evidencia de la autorización ' .
            '(versión de la política, fecha y dirección IP). Los registros sin pago se eliminan a los ' . (int) EMS_Ajustes::get('dias_purga') . ' días.</p>';
    }
}
