<?php
defined('ABSPATH') || exit;

/** Panel de administración: listado de matrículas, reintento manual, ajustes y prueba de conexión con Moodle. */
final class EMS_Admin
{
    public static function init(): void
    {
        add_action('admin_menu', static function () {
            add_menu_page('Matrículas', 'Matrículas', 'manage_options', 'ems-matriculas', [self::class, 'paginaListado'], 'dashicons-id-alt', 26);
            add_submenu_page('ems-matriculas', 'Ajustes de integración', 'Ajustes', 'manage_options', 'ems-ajustes', [self::class, 'paginaAjustes']);
        });
        add_action('admin_init', static function () {
            register_setting('ems_ajustes', EMS_Ajustes::OPCION, ['sanitize_callback' => [self::class, 'sanear']]);
        });
        add_action('admin_post_ems_reintentar', [self::class, 'reintentar']);
        add_action('admin_post_ems_probar', [self::class, 'probar']);
    }

    public static function sanear($in): array
    {
        $out = [];
        foreach (EMS_Ajustes::defectos() as $k => $def) {
            $v = is_array($in) ? ($in[$k] ?? $def) : $def;
            $out[$k] = is_int($def) ? absint($v) : (str_starts_with($k, 'url_') || $k === 'moodle_url' ? esc_url_raw(trim((string) $v)) : sanitize_text_field((string) $v));
        }
        // No sobreescribir secretos con vacío si el formulario los deja en blanco (campos tipo password)
        $prev = get_option(EMS_Ajustes::OPCION, []);
        foreach (['moodle_token', 'wompi_integrity', 'wompi_events_secret'] as $s) {
            if ($out[$s] === '' && !empty($prev[$s])) { $out[$s] = $prev[$s]; }
        }
        return $out;
    }

    public static function paginaAjustes(): void
    {
        if (!current_user_can('manage_options')) { return; }
        $campos = [
            'moodle_url'          => ['URL de Moodle', 'url', 'https://aula.midominio.edu.co'],
            'moodle_token'        => ['Token del servicio web', 'password', ''],
            'moodle_rol_id'       => ['ID del rol estudiante', 'number', '5'],
            'wompi_public_key'    => ['Wompi – llave pública', 'text', 'pub_test_… / pub_prod_…'],
            'wompi_integrity'     => ['Wompi – secreto de integridad', 'password', ''],
            'wompi_events_secret' => ['Wompi – secreto de eventos', 'password', ''],
            'entidad_nombre'      => ['Razón social', 'text', ''],
            'entidad_nit'         => ['NIT', 'text', '900.000.000-0'],
            'correo_datos'        => ['Correo para consultas y reclamos de datos', 'email', 'datos@…'],
            'url_politica_datos'  => ['URL Política de Tratamiento de Datos', 'url', ''],
            'url_terminos'        => ['URL Términos y condiciones', 'url', ''],
            'dias_purga'          => ['Días para eliminar registros sin pago', 'number', '30'],
        ];
        echo '<div class="wrap"><h1>Ajustes de integración WordPress ↔ Moodle</h1>';
        if ($a = get_transient('ems_aviso_' . get_current_user_id())) {
            delete_transient('ems_aviso_' . get_current_user_id());
            printf('<div class="notice notice-%s"><p>%s</p></div>', esc_attr($a[0]), esc_html($a[1]));
        }
        echo '<p>Webhook de Wompi: <code>' . esc_html(rest_url('edu/v1/wompi')) . '</code>' .
             (EMS_Ajustes::wompiSandbox() ? ' <strong style="color:#b26b00">(modo pruebas)</strong>' : '') . '</p>';
        echo '<form method="post" action="options.php">';
        settings_fields('ems_ajustes');
        echo '<table class="form-table">';
        foreach ($campos as $k => [$label, $tipo, $ph]) {
            $enConfig = EMS_Ajustes::definidaEnConfig($k);
            $valor = $tipo === 'password' ? '' : (string) EMS_Ajustes::get($k);
            printf('<tr><th><label for="ems-%1$s">%2$s</label></th><td><input id="ems-%1$s" type="%3$s" name="%4$s[%1$s]" value="%5$s" placeholder="%6$s" class="regular-text" %7$s autocomplete="off">%8$s</td></tr>',
                esc_attr($k), esc_html($label), esc_attr($tipo), esc_attr(EMS_Ajustes::OPCION), esc_attr($valor),
                esc_attr($tipo === 'password' && EMS_Ajustes::get($k) ? '•••••••• (guardado)' : $ph),
                $enConfig ? 'disabled' : '',
                $enConfig ? '<p class="description">Definido en wp-config.php</p>' : '');
        }
        echo '</table>';
        submit_button();
        echo '</form><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('ems_probar');
        echo '<input type="hidden" name="action" value="ems_probar">';
        submit_button('Probar conexión con Moodle', 'secondary');
        echo '</form></div>';
    }

    public static function probar(): void
    {
        check_admin_referer('ems_probar');
        if (!current_user_can('manage_options')) { wp_die('Sin permisos'); }
        try {
            $info = (new EMS_Moodle_Client())->llamar('core_webservice_get_site_info');
            $msg = 'Conexión correcta con "' . ($info['sitename'] ?? '?') . '" (Moodle ' . ($info['release'] ?? '?') . ').';
            $tipo = 'success';
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            $tipo = 'error';
        }
        set_transient('ems_aviso_' . get_current_user_id(), [$tipo, $msg], 60);
        wp_safe_redirect(admin_url('admin.php?page=ems-ajustes'));
        exit;
    }

    public static function reintentar(): void
    {
        $id = absint($_GET['id'] ?? 0);
        check_admin_referer('ems_reintentar_' . $id);
        if (!current_user_can('manage_options')) { wp_die('Sin permisos'); }
        global $wpdb;
        $wpdb->update(EMS_Matriculas::tabla(), ['intentos' => 0], ['id' => $id, 'estado' => 'error']);
        EMS_Matriculas::procesar($id);
        wp_safe_redirect(admin_url('admin.php?page=ems-matriculas&reintentada=' . $id));
        exit;
    }

    public static function paginaListado(): void
    {
        if (!current_user_can('manage_options')) { return; }
        global $wpdb;
        $estado = sanitize_key($_GET['estado'] ?? '');
        $where = $estado ? $wpdb->prepare('WHERE estado = %s', $estado) : '';
        $filas = $wpdb->get_results('SELECT * FROM ' . EMS_Matriculas::tabla() . " {$where} ORDER BY id DESC LIMIT 200", ARRAY_A);
        $conteo = $wpdb->get_results('SELECT estado, COUNT(*) n FROM ' . EMS_Matriculas::tabla() . ' GROUP BY estado', OBJECT_K);

        echo '<div class="wrap"><h1>Matrículas</h1>';
        if ($a = get_transient('ems_aviso_' . get_current_user_id())) {
            delete_transient('ems_aviso_' . get_current_user_id());
            printf('<div class="notice notice-%s"><p>%s</p></div>', esc_attr($a[0]), esc_html($a[1]));
        }
        echo '<ul class="subsubsub"><li><a href="' . esc_url(admin_url('admin.php?page=ems-matriculas')) . '">Todas</a></li>';
        foreach (['pendiente_pago', 'pagado', 'procesando', 'matriculado', 'error', 'rechazado'] as $e) {
            printf(' | <li><a href="%s">%s <span class="count">(%d)</span></a></li>', esc_url(admin_url('admin.php?page=ems-matriculas&estado=' . $e)), esc_html(str_replace('_', ' ', $e)), (int) ($conteo[$e]->n ?? 0));
        }
        echo '</ul><table class="widefat striped"><thead><tr><th>Referencia</th><th>Fecha (COT)</th><th>Estudiante</th><th>Curso</th><th>Valor</th><th>Estado</th><th>Menor</th><th>Detalle</th></tr></thead><tbody>';
        foreach ($filas as $f) {
            $acc = '';
            if ($f['estado'] === 'error') {
                $url = wp_nonce_url(admin_url('admin-post.php?action=ems_reintentar&id=' . $f['id']), 'ems_reintentar_' . $f['id']);
                $acc = '<a class="button button-small" href="' . esc_url($url) . '">Reintentar</a> <small>' . esc_html(mb_substr((string) $f['ultimo_error'], 0, 140)) . '</small>';
            } elseif ($f['moodle_user_id']) {
                $acc = 'Usuario Moodle #' . (int) $f['moodle_user_id'];
            }
            printf('<tr><td><code>%s</code></td><td>%s</td><td>%s<br><small>%s</small></td><td>%s</td><td>%s</td><td><strong>%s</strong></td><td>%s</td><td>%s</td></tr>',
                esc_html($f['referencia']), esc_html($f['creado']), esc_html($f['nombres'] . ' ' . $f['apellidos']), esc_html($f['email']),
                esc_html(get_the_title((int) $f['curso_post_id'])), esc_html(EMS_Cursos::cop((int) $f['valor_cop'])),
                esc_html($f['estado']), $f['es_menor'] ? 'Sí' : 'No', $acc);
        }
        echo '</tbody></table></div>';
    }
}
