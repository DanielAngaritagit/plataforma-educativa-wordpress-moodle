<?php
defined('ABSPATH') || exit;

/**
 * Formulario de matrícula: [edu_matricula curso="123"]
 *  - Autorización expresa, previa e informada de tratamiento de datos (Ley 1581, art. 9) con evidencia
 *    (versión de la política, fecha/hora de Colombia e IP).
 *  - Menores de 18: datos y autorización del representante legal (Ley 1581 art. 7; Decreto 1377 de 2013, art. 12,
 *    compilado en el Decreto 1074 de 2015).
 *  - Aviso de educación informal (Decreto 1075 de 2015, art. 2.6.6.8): constancia de asistencia, no título.
 */
final class EMS_Formulario
{
    private const TIPOS_DOC = ['CC' => 'Cédula de ciudadanía', 'TI' => 'Tarjeta de identidad', 'CE' => 'Cédula de extranjería',
                               'PPT' => 'Permiso por Protección Temporal', 'PA' => 'Pasaporte', 'RC' => 'Registro civil'];
    private const PARENTESCOS = ['Madre', 'Padre', 'Tutor(a) legal', 'Otro representante legal'];

    public static function init(): void
    {
        add_shortcode('edu_matricula', [self::class, 'render']);
        add_action('admin_post_nopriv_ems_matricula', [self::class, 'procesar']);
        add_action('admin_post_ems_matricula', [self::class, 'procesar']);
        add_action('admin_post_nopriv_ems_pago_demo', [self::class, 'procesarPagoDemo']);
        add_action('admin_post_ems_pago_demo', [self::class, 'procesarPagoDemo']);
        add_action('wp_enqueue_scripts', static function () {
            wp_register_style('ems-form', EMS_URL . 'assets/form.css', [], EMS_VERSION);
            wp_register_script('ems-form', EMS_URL . 'assets/form.js', [], EMS_VERSION, ['strategy' => 'defer']);
        });
    }

    public static function render($atts): string
    {
        $a = shortcode_atts(['curso' => 0], $atts);
        $curso = EMS_Cursos::datos((int) ($a['curso'] ?: get_the_ID()));
        if (!EMS_Cursos::enlazado($curso)) {
            return current_user_can('edit_posts') ? '<p><strong>[edu_matricula]</strong>: curso no válido o sin curso de Moodle enlazado.</p>' : '';
        }
        wp_enqueue_style('ems-form');
        wp_enqueue_script('ems-form');

        // Modo demostración: pantalla de pago simulado en lugar de la pasarela
        if (EMS_Ajustes::modoDemo() && !empty($_GET['ems_pago_demo'])) {
            $m = EMS_Matriculas::porReferencia(sanitize_text_field(wp_unslash($_GET['ems_pago_demo'])));
            if ($m && $m['estado'] === 'pendiente_pago') {
                return self::pagoDemo($m, $curso);
            }
        }

        // Resultado de vuelta desde la pasarela
        $aviso = '';
        if (!empty($_GET['ems_ref'])) {
            $m = EMS_Matriculas::porReferencia(sanitize_text_field(wp_unslash($_GET['ems_ref'])));
            $aviso = self::avisoEstado($m);
        }
        $flash = [];
        if (!empty($_GET['ems_err'])) {
            $flash = get_transient('ems_err_' . sanitize_key($_GET['ems_err'])) ?: [];
        }
        $errores = $flash['errores'] ?? [];
        $v = $flash['valores'] ?? [];
        $val = static fn($k) => esc_attr($v[$k] ?? '');
        $politica = esc_url(EMS_Ajustes::get('url_politica_datos') ?: get_privacy_policy_url());
        $terminos = esc_url(EMS_Ajustes::get('url_terminos'));
        $entidad  = esc_html(EMS_Ajustes::get('entidad_nombre') ?: get_bloginfo('name'));

        ob_start(); ?>
        <section class="ems-form-wrap" id="matricula" aria-labelledby="ems-titulo">
            <?php echo $aviso; // ya escapado ?>
            <h2 id="ems-titulo">Matrícula: <?php echo esc_html($curso['titulo']); ?></h2>
            <p class="ems-resumen">
                <span><?php echo esc_html($curso['horas']); ?> horas</span> ·
                <span><?php echo esc_html($curso['modalidad']); ?></span> ·
                <strong><?php echo $curso['precio'] ? esc_html(EMS_Cursos::cop($curso['precio'])) . ' <small>IVA incluido</small>' : 'Gratuito'; ?></strong>
            </p>

            <?php if ($errores) : ?>
                <div class="ems-alerta ems-alerta-error" role="alert" tabindex="-1" id="ems-errores">
                    <strong>Revisa los siguientes datos:</strong>
                    <ul><?php foreach ($errores as $e) { echo '<li>' . esc_html($e) . '</li>'; } ?></ul>
                </div>
            <?php endif; ?>

            <form class="ems-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" novalidate>
                <input type="hidden" name="action" value="ems_matricula">
                <input type="hidden" name="curso" value="<?php echo (int) $curso['id']; ?>">
                <input type="hidden" name="volver" value="<?php echo esc_url(get_permalink()); ?>">
                <?php wp_nonce_field('ems_matricula', 'ems_nonce'); ?>
                <div class="ems-hp" aria-hidden="true"><label>No llenar <input type="text" name="ems_web" tabindex="-1" autocomplete="off"></label></div>

                <fieldset>
                    <legend>Datos del estudiante</legend>
                    <div class="ems-grid">
                        <p><label for="ems-nombres">Nombres *</label><input id="ems-nombres" name="nombres" required maxlength="100" autocomplete="given-name" value="<?php echo $val('nombres'); ?>"></p>
                        <p><label for="ems-apellidos">Apellidos *</label><input id="ems-apellidos" name="apellidos" required maxlength="100" autocomplete="family-name" value="<?php echo $val('apellidos'); ?>"></p>
                        <p><label for="ems-tipo-doc">Tipo de documento *</label>
                            <select id="ems-tipo-doc" name="tipo_doc" required>
                                <?php foreach (self::TIPOS_DOC as $k => $t) { printf('<option value="%s"%s>%s</option>', esc_attr($k), selected($v['tipo_doc'] ?? 'CC', $k, false), esc_html($t)); } ?>
                            </select></p>
                        <p><label for="ems-num-doc">Número de documento *</label><input id="ems-num-doc" name="num_doc" required inputmode="numeric" pattern="[A-Za-z0-9]{4,20}" maxlength="20" value="<?php echo $val('num_doc'); ?>"></p>
                        <p><label for="ems-email">Correo electrónico *</label><input id="ems-email" type="email" name="email" required maxlength="150" autocomplete="email" value="<?php echo $val('email'); ?>"><small>Será tu usuario en el aula virtual.</small></p>
                        <p><label for="ems-tel">Celular *</label><input id="ems-tel" type="tel" name="telefono" required inputmode="tel" pattern="3[0-9]{9}" maxlength="10" placeholder="3001234567" autocomplete="tel-national" value="<?php echo $val('telefono'); ?>"></p>
                        <p><label for="ems-ciudad">Ciudad *</label><input id="ems-ciudad" name="ciudad" required maxlength="80" autocomplete="address-level2" value="<?php echo $val('ciudad'); ?>"></p>
                        <p><label for="ems-nac">Fecha de nacimiento *</label><input id="ems-nac" type="date" name="fecha_nacimiento" required max="<?php echo esc_attr(wp_date('Y-m-d')); ?>" value="<?php echo $val('fecha_nacimiento'); ?>"></p>
                    </div>
                </fieldset>

                <fieldset id="ems-acudiente" class="ems-acudiente" hidden>
                    <legend>Representante legal (el estudiante es menor de 18 años)</legend>
                    <div class="ems-grid">
                        <p><label for="ems-a-nombre">Nombre completo *</label><input id="ems-a-nombre" name="acudiente_nombre" maxlength="150" value="<?php echo $val('acudiente_nombre'); ?>"></p>
                        <p><label for="ems-a-parentesco">Parentesco *</label>
                            <select id="ems-a-parentesco" name="acudiente_parentesco">
                                <?php foreach (self::PARENTESCOS as $p) { printf('<option%s>%s</option>', selected($v['acudiente_parentesco'] ?? '', $p, false), esc_html($p)); } ?>
                            </select></p>
                        <p><label for="ems-a-tipo">Tipo de documento *</label>
                            <select id="ems-a-tipo" name="acudiente_tipo_doc"><option value="CC">Cédula de ciudadanía</option><option value="CE">Cédula de extranjería</option><option value="PPT">PPT</option><option value="PA">Pasaporte</option></select></p>
                        <p><label for="ems-a-doc">Número de documento *</label><input id="ems-a-doc" name="acudiente_num_doc" inputmode="numeric" maxlength="20" value="<?php echo $val('acudiente_num_doc'); ?>"></p>
                        <p class="ems-col-2"><label for="ems-a-email">Correo del representante *</label><input id="ems-a-email" type="email" name="acudiente_email" maxlength="150" value="<?php echo $val('acudiente_email'); ?>"></p>
                    </div>
                    <label class="ems-check"><input type="checkbox" name="autoriza_menor" value="1">
                        <span>Como representante legal, autorizo de manera previa, expresa e informada el tratamiento de los datos personales del menor,
                        en respeto de su interés superior y sus derechos fundamentales, y declaro que el menor fue informado y escuchado. *</span></label>
                </fieldset>

                <fieldset>
                    <legend>Autorizaciones</legend>
                    <label class="ems-check"><input type="checkbox" name="autoriza_datos" value="1" required>
                        <span>Autorizo a <?php echo $entidad; ?> para tratar mis datos personales con la finalidad de gestionar mi matrícula, el acceso al aula virtual,
                        el seguimiento académico y la expedición de la constancia, conforme a la
                        <a href="<?php echo $politica; ?>" target="_blank" rel="noopener">Política de Tratamiento de Datos</a> (Ley 1581 de 2012).
                        Conozco mis derechos a conocer, actualizar, rectificar y suprimir mis datos y a revocar esta autorización. *</span></label>
                    <label class="ems-check"><input type="checkbox" name="acepta_informal" value="1" required>
                        <span>Entiendo que este es un programa de <strong>educación informal</strong> (Decreto 1075 de 2015, art. 2.6.6.8):
                        al aprobarlo recibiré una <strong>constancia de asistencia</strong>, que no equivale a un título ni a un certificado de aptitud ocupacional. *</span></label>
                    <?php if ($terminos) : ?>
                    <label class="ems-check"><input type="checkbox" name="acepta_terminos" value="1" required>
                        <span>Acepto los <a href="<?php echo $terminos; ?>" target="_blank" rel="noopener">términos y condiciones</a> y la política de retracto. *</span></label>
                    <?php endif; ?>
                    <label class="ems-check"><input type="checkbox" name="acepta_comercial" value="1">
                        <span>Quiero recibir información de nuevos cursos (opcional).</span></label>
                </fieldset>

                <button type="submit" class="ems-btn ems-btn-lg">
                    <?php echo $curso['precio'] ? 'Continuar al pago seguro' : 'Confirmar matrícula'; ?>
                </button>
                <?php if ($curso['precio'] && EMS_Ajustes::modoDemo()) : ?>
                    <p class="ems-nota">Demostración: el pago se simula y no se cobra nada. Usa datos ficticios.</p>
                <?php elseif ($curso['precio']) : ?>
                    <p class="ems-nota">Pago con PSE, tarjeta, Nequi, Bancolombia o efectivo a través de Wompi. Tu matrícula se activa automáticamente al aprobarse el pago.</p>
                <?php endif; ?>
            </form>
        </section>
        <?php
        return (string) ob_get_clean();
    }

    private static function avisoEstado(?array $m): string
    {
        if (!$m) {
            return '';
        }
        [$clase, $txt] = match ($m['estado']) {
            'matriculado'               => ['exito', '¡Listo! Tu matrícula está activa. Revisa tu correo para ingresar al aula virtual.'],
            'pagado', 'procesando'      => ['info', 'Pago aprobado. Estamos creando tu acceso al aula virtual; recibirás un correo en unos minutos.'],
            'error'                     => ['info', 'Pago aprobado. La activación del aula está tardando más de lo normal; nuestro equipo ya fue notificado.'],
            'rechazado'                 => ['error', 'El pago no fue aprobado. Puedes intentarlo de nuevo con otro medio de pago.'],
            default                     => ['info', 'Estamos esperando la confirmación de tu pago. Si pagaste por PSE o en efectivo, puede tardar algunos minutos.'],
        };
        if ($m['estado'] === 'matriculado' && EMS_Ajustes::modoDemo()) {
            $txt = '¡Listo! Tu matrícula está activa.';
        }
        $html = sprintf('<div class="ems-alerta ems-alerta-%s" role="status">%s <small>Referencia: %s</small></div>',
            esc_attr($clase), esc_html($txt), esc_html($m['referencia']));

        // Modo demostración: credenciales del aula en pantalla (no hay correo). Se muestran una sola vez.
        if ($m['estado'] === 'matriculado' && EMS_Ajustes::modoDemo()) {
            $clave = get_transient('ems_clave_' . $m['referencia']);
            delete_transient('ems_clave_' . $m['referencia']);
            $aula = trailingslashit((string) EMS_Ajustes::get('moodle_url')) . 'login/index.php';
            $html .= '<div class="ems-credenciales">'
                . '<h3>Tu acceso al aula virtual</h3>'
                . '<p><span>Usuario</span><code>' . esc_html(strtolower($m['email'])) . '</code></p>'
                . ($clave
                    ? '<p><span>Contraseña</span><code>' . esc_html($clave) . '</code></p><p class="ems-nota">Cópiala ahora: por seguridad no se volverá a mostrar.</p>'
                    : '<p class="ems-nota">Este correo ya tenía cuenta en el aula: usa la contraseña de siempre.</p>')
                . '<a class="ems-btn" href="' . esc_url($aula) . '" target="_blank" rel="noopener">Entrar al aula virtual</a>'
                . '<p class="ems-nota">El aula puede tardar hasta un minuto en abrir si estaba inactiva.</p>'
                . '</div>';
        }
        return $html;
    }

    /** Pantalla de pago simulado (sólo modo demostración). */
    private static function pagoDemo(array $m, array $curso): string
    {
        ob_start(); ?>
        <section class="ems-form-wrap" id="matricula" aria-labelledby="ems-pago-titulo">
            <h2 id="ems-pago-titulo">Pago de demostración</h2>
            <p class="ems-resumen"><?php echo esc_html($curso['titulo']); ?> · <strong><?php echo esc_html(EMS_Cursos::cop((int) $m['valor_cop'])); ?></strong></p>
            <div class="ems-alerta ems-alerta-info" role="note">
                En el sitio real aquí se abre la pasarela Wompi (PSE, tarjeta, Nequi…). En esta demostración
                elige el resultado del pago: no se cobra nada.
            </div>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="ems-pago-demo">
                <input type="hidden" name="action" value="ems_pago_demo">
                <input type="hidden" name="ref" value="<?php echo esc_attr($m['referencia']); ?>">
                <input type="hidden" name="volver" value="<?php echo esc_url(get_permalink()); ?>">
                <?php wp_nonce_field('ems_pago_demo_' . $m['referencia'], 'ems_nonce'); ?>
                <button type="submit" name="resultado" value="aprobado" class="ems-btn ems-btn-lg">Aprobar pago (simulado)</button>
                <button type="submit" name="resultado" value="rechazado" class="ems-btn ems-btn-sec">Rechazar pago</button>
            </form>
        </section>
        <?php
        return (string) ob_get_clean();
    }

    /** Resultado del pago simulado: aprueba (matricula en Moodle) o rechaza. Sólo en modo demostración. */
    public static function procesarPagoDemo(): void
    {
        $ref = sanitize_text_field(wp_unslash($_POST['ref'] ?? ''));
        $volver = esc_url_raw(wp_unslash($_POST['volver'] ?? home_url('/')));
        if (!wp_validate_redirect($volver, false)) {
            $volver = home_url('/');
        }
        if (!EMS_Ajustes::modoDemo() || !isset($_POST['ems_nonce'])
            || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ems_nonce'])), 'ems_pago_demo_' . $ref)) {
            wp_die('Operación no permitida.', 'Prohibido', ['response' => 403, 'back_link' => true]);
        }
        $m = EMS_Matriculas::porReferencia($ref);
        if ($m) {
            if (($_POST['resultado'] ?? '') === 'aprobado') {
                EMS_Matriculas::confirmarPago($m, 'DEMO-' . strtoupper(wp_generate_password(8, false)));
            } else {
                EMS_Matriculas::transicion((int) $m['id'], ['pendiente_pago'], 'rechazado', ['pago_id' => 'DEMO-RECHAZADO']);
            }
        }
        wp_safe_redirect(add_query_arg('ems_ref', rawurlencode($ref), $volver) . '#matricula');
        exit;
    }

    public static function procesar(): void
    {
        $volver = esc_url_raw(wp_unslash($_POST['volver'] ?? home_url('/')));
        if (!wp_validate_redirect($volver, false)) {
            $volver = home_url('/');
        }
        if (!isset($_POST['ems_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ems_nonce'])), 'ems_matricula')) {
            wp_die('La sesión del formulario expiró. Recarga la página e inténtalo de nuevo.', 'Formulario expirado', ['response' => 403, 'back_link' => true]);
        }
        if (!empty($_POST['ems_web'])) { // honeypot
            wp_safe_redirect($volver);
            exit;
        }
        $ip = self::ip();
        $clave = 'ems_rl_' . md5($ip);
        $n = (int) get_transient($clave);
        if ($n >= 8) {
            wp_die('Demasiados intentos. Espera unos minutos.', 'Límite alcanzado', ['response' => 429, 'back_link' => true]);
        }
        set_transient($clave, $n + 1, 10 * MINUTE_IN_SECONDS);

        $txt = static fn($k, $max = 150) => mb_substr(sanitize_text_field(wp_unslash($_POST[$k] ?? '')), 0, $max);
        $d = [
            'nombres'   => $txt('nombres', 100), 'apellidos' => $txt('apellidos', 100),
            'tipo_doc'  => $txt('tipo_doc', 5),  'num_doc'   => preg_replace('/[^A-Za-z0-9]/', '', $txt('num_doc', 20)),
            'email'     => strtolower(sanitize_email(wp_unslash($_POST['email'] ?? ''))),
            'telefono'  => preg_replace('/\D/', '', $txt('telefono', 15)),
            'ciudad'    => $txt('ciudad', 80),   'fecha_nacimiento' => $txt('fecha_nacimiento', 10),
            'acudiente_nombre' => $txt('acudiente_nombre'), 'acudiente_parentesco' => $txt('acudiente_parentesco', 30),
            'acudiente_tipo_doc' => $txt('acudiente_tipo_doc', 5),
            'acudiente_num_doc' => preg_replace('/[^A-Za-z0-9]/', '', $txt('acudiente_num_doc', 20)),
            'acudiente_email' => strtolower(sanitize_email(wp_unslash($_POST['acudiente_email'] ?? ''))),
        ];
        $curso = EMS_Cursos::datos(absint($_POST['curso'] ?? 0));

        $err = [];
        if (!EMS_Cursos::enlazado($curso))                    { $err[] = 'El curso no está disponible.'; }
        if ($d['nombres'] === '' || $d['apellidos'] === '')     { $err[] = 'Ingresa nombres y apellidos.'; }
        if (!isset(self::TIPOS_DOC[$d['tipo_doc']]))            { $err[] = 'Tipo de documento no válido.'; }
        if (!preg_match('/^[A-Za-z0-9]{4,20}$/', $d['num_doc'])) { $err[] = 'Número de documento no válido.'; }
        if (!is_email($d['email']))                             { $err[] = 'Correo electrónico no válido.'; }
        if (!preg_match('/^3\d{9}$/', $d['telefono']))          { $err[] = 'El celular debe tener 10 dígitos y empezar por 3.'; }
        if ($d['ciudad'] === '')                                { $err[] = 'Indica tu ciudad.'; }
        if (empty($_POST['autoriza_datos']))                    { $err[] = 'Debes autorizar el tratamiento de datos personales para matricularte.'; }
        if (empty($_POST['acepta_informal']))                   { $err[] = 'Debes confirmar que conoces el alcance de la constancia (educación informal).'; }
        if (EMS_Ajustes::get('url_terminos') && empty($_POST['acepta_terminos'])) { $err[] = 'Debes aceptar los términos y condiciones.'; }

        $edad = self::edad($d['fecha_nacimiento']);
        if ($edad === null || $edad > 110) {
            $err[] = 'Fecha de nacimiento no válida.';
        }
        $menor = $edad !== null && $edad < 18;
        if ($menor) {
            if ($d['acudiente_nombre'] === '' || !preg_match('/^[A-Za-z0-9]{4,20}$/', $d['acudiente_num_doc']) || !is_email($d['acudiente_email'])) {
                $err[] = 'Para menores de edad, completa los datos del representante legal.';
            }
            if (!in_array($d['acudiente_parentesco'], self::PARENTESCOS, true)) { $err[] = 'Parentesco no válido.'; }
            if (empty($_POST['autoriza_menor']))   { $err[] = 'El representante legal debe autorizar el tratamiento de datos del menor.'; }
            if ($d['tipo_doc'] === 'CC')           { $err[] = 'Un menor de edad no puede tener cédula de ciudadanía: revisa el tipo de documento o la fecha de nacimiento.'; }
        } else {
            foreach (['acudiente_nombre', 'acudiente_parentesco', 'acudiente_tipo_doc', 'acudiente_num_doc', 'acudiente_email'] as $k) { $d[$k] = ''; }
        }

        if ($err) {
            $tok = wp_generate_password(12, false);
            set_transient('ems_err_' . strtolower($tok), ['errores' => $err, 'valores' => $d], 5 * MINUTE_IN_SECONDS);
            wp_safe_redirect(add_query_arg('ems_err', strtolower($tok), $volver) . '#matricula');
            exit;
        }

        try {
            $m = EMS_Matriculas::crear($d + [
                'origen'                 => $curso['precio'] > 0 ? 'wompi' : 'gratuito',
                'curso_post_id'          => $curso['id'],
                'moodle_course_id'       => $curso['moodle_id'],
                'valor_cop'              => $curso['precio'],
                'es_menor'               => $menor ? 1 : 0,
                'fecha_nacimiento'       => $d['fecha_nacimiento'],
                'consentimiento_version' => EMS_VERSION_POLITICA . (empty($_POST['acepta_comercial']) ? '' : '+com'),
                'consentimiento_fecha'   => EMS_Matriculas::ahora(),
                'consentimiento_ip'      => $ip,
            ]);
        } catch (Throwable $e) {
            error_log('[EMS] ' . $e->getMessage());
            wp_die('No pudimos registrar tu matrícula. Inténtalo de nuevo en unos minutos.', 'Error', ['response' => 500, 'back_link' => true]);
        }

        $retorno = add_query_arg('ems_ref', rawurlencode($m['referencia']), $volver) . '#matricula';
        if ($curso['precio'] <= 0) {
            EMS_Matriculas::confirmarPago($m, 'GRATUITO');
            wp_safe_redirect($retorno);
            exit;
        }
        if (EMS_Ajustes::modoDemo()) {
            wp_safe_redirect(add_query_arg('ems_pago_demo', rawurlencode($m['referencia']), $volver) . '#matricula');
            exit;
        }
        // Redirección a Wompi (dominio externo permitido explícitamente)
        wp_redirect(EMS_Wompi::urlCheckout($m, $retorno));
        exit;
    }

    /** Edad cumplida según el calendario de Colombia. */
    private static function edad(string $fecha): ?int
    {
        $tz = new DateTimeZone('America/Bogota');
        $f = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha, $tz);
        if (!$f || $f->format('Y-m-d') !== $fecha) {
            return null;
        }
        $hoy = new DateTimeImmutable('today', $tz);
        return $f > $hoy ? null : $f->diff($hoy)->y;
    }

    private static function ip(): string
    {
        // REMOTE_ADDR es el único valor confiable sin un proxy inverso configurado.
        $ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }
}
