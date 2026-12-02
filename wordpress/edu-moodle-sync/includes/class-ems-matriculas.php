<?php
defined('ABSPATH') || exit;

/**
 * Registro de matrículas y orquestación WP → Moodle.
 *
 * Estados: pendiente_pago → pagado → procesando → matriculado
 *                                   ↘ error (reintentos con espera creciente, máx. 6)
 *          pendiente_pago → rechazado (pago declinado/anulado)
 *
 * Idempotencia: la referencia de pago es única y el paso pagado→procesando es un UPDATE
 * condicionado, así un webhook repetido nunca matricula dos veces.
 */
final class EMS_Matriculas
{
    public const MAX_INTENTOS = 6;

    public static function tabla(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'ems_matriculas';
    }

    public static function instalar(): void
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $t = self::tabla();
        $c = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE {$t} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            referencia VARCHAR(40) NOT NULL,
            origen VARCHAR(20) NOT NULL DEFAULT 'wompi',
            curso_post_id BIGINT UNSIGNED NOT NULL,
            moodle_course_id BIGINT UNSIGNED NOT NULL,
            valor_cop BIGINT UNSIGNED NOT NULL DEFAULT 0,
            estado VARCHAR(20) NOT NULL DEFAULT 'pendiente_pago',
            nombres VARCHAR(100) NOT NULL,
            apellidos VARCHAR(100) NOT NULL,
            tipo_doc VARCHAR(5) NOT NULL,
            num_doc VARCHAR(20) NOT NULL,
            email VARCHAR(150) NOT NULL,
            telefono VARCHAR(20) NOT NULL DEFAULT '',
            ciudad VARCHAR(80) NOT NULL DEFAULT '',
            fecha_nacimiento DATE NULL,
            es_menor TINYINT(1) NOT NULL DEFAULT 0,
            acudiente_nombre VARCHAR(150) NOT NULL DEFAULT '',
            acudiente_tipo_doc VARCHAR(5) NOT NULL DEFAULT '',
            acudiente_num_doc VARCHAR(20) NOT NULL DEFAULT '',
            acudiente_email VARCHAR(150) NOT NULL DEFAULT '',
            acudiente_parentesco VARCHAR(30) NOT NULL DEFAULT '',
            consentimiento_version VARCHAR(20) NOT NULL,
            consentimiento_fecha DATETIME NOT NULL,
            consentimiento_ip VARCHAR(45) NOT NULL,
            pago_id VARCHAR(60) NOT NULL DEFAULT '',
            moodle_user_id BIGINT UNSIGNED NULL,
            intentos SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            ultimo_error TEXT NULL,
            creado DATETIME NOT NULL,
            actualizado DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY referencia (referencia),
            KEY estado (estado),
            KEY email (email)
        ) {$c};");
        update_option('ems_db_version', EMS_VERSION);

        if (!wp_next_scheduled('ems_purgar_pendientes')) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'ems_purgar_pendientes');
        }
    }

    public static function init(): void
    {
        add_action('ems_procesar_matricula', [self::class, 'procesar'], 10, 1);
        add_action('ems_purgar_pendientes', [self::class, 'purgarPendientes']);
    }

    /** Hora actual de Colombia en formato MySQL (la tabla guarda hora local UTC-5). */
    public static function ahora(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');
    }

    public static function nuevaReferencia(): string
    {
        return 'EDU-' . gmdate('ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
    }

    public static function crear(array $d): array
    {
        global $wpdb;
        $d['referencia']  = $d['referencia'] ?? self::nuevaReferencia();
        $d['creado']      = self::ahora();
        $d['actualizado'] = $d['creado'];
        if (!$wpdb->insert(self::tabla(), $d)) {
            throw new RuntimeException('No se pudo registrar la matrícula: ' . $wpdb->last_error);
        }
        $d['id'] = (int) $wpdb->insert_id;
        return $d;
    }

    public static function porReferencia(string $ref): ?array
    {
        global $wpdb;
        $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::tabla() . ' WHERE referencia = %s', $ref), ARRAY_A);
        return $r ?: null;
    }

    public static function porId(int $id): ?array
    {
        global $wpdb;
        $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::tabla() . ' WHERE id = %d', $id), ARRAY_A);
        return $r ?: null;
    }

    /** Cambio de estado condicionado (sólo si el estado actual es uno de $desde). Devuelve true si cambió. */
    public static function transicion(int $id, array $desde, string $hacia, array $extra = []): bool
    {
        global $wpdb;
        $set = array_merge($extra, ['estado' => $hacia, 'actualizado' => self::ahora()]);
        $cols = implode(', ', array_map(static fn($k) => "`{$k}` = %s", array_keys($set)));
        $in = implode(', ', array_fill(0, count($desde), '%s'));
        $sql = $wpdb->prepare(
            'UPDATE ' . self::tabla() . " SET {$cols} WHERE id = %d AND estado IN ({$in})",
            ...array_values($set), ...[$id], ...$desde
        );
        return (int) $wpdb->query($sql) === 1;
    }

    /** Llamado tras confirmar el pago (webhook Wompi, WooCommerce o curso gratuito). */
    public static function confirmarPago(array $m, string $pagoId): void
    {
        if (self::transicion((int) $m['id'], ['pendiente_pago', 'rechazado'], 'pagado', ['pago_id' => $pagoId])) {
            self::procesar((int) $m['id']);
        }
    }

    /**
     * Matricula en Moodle: busca el usuario (por documento y luego correo), lo crea si no existe
     * y lo inscribe con el rol de estudiante. Seguro de repetir.
     */
    public static function procesar(int $id): void
    {
        if (!self::transicion($id, ['pagado', 'error'], 'procesando')) {
            return; // ya lo está procesando otro proceso, o ya está matriculado
        }
        $m = self::porId($id);
        try {
            $moodle  = new EMS_Moodle_Client();
            $cursoMoodle = (int) $m['moodle_course_id'] ?: EMS_Cursos::resolverMoodleId((int) $m['curso_post_id']);
            $idnum   = $m['tipo_doc'] . $m['num_doc'];
            $usuario = $moodle->buscarUsuarioPorDocumento($idnum) ?? $moodle->buscarUsuarioPorEmail($m['email']);
            // Modo demostración: no hay correo, así que la contraseña se genera aquí y se muestra una vez en pantalla.
            $claveDemo = (!$usuario && EMS_Ajustes::modoDemo()) ? self::claveDemo() : null;
            $userId  = $usuario ? (int) $usuario['id'] : $moodle->crearUsuario([
                'nombres'   => $m['nombres'],
                'apellidos' => $m['apellidos'],
                'email'     => $m['email'],
                'idnumber'  => $idnum,
                'ciudad'    => $m['ciudad'],
                'password'  => $claveDemo,
            ]);
            if ($claveDemo) {
                set_transient('ems_clave_' . $m['referencia'], $claveDemo, 2 * HOUR_IN_SECONDS);
            }

            $diasAcceso = (int) get_post_meta((int) $m['curso_post_id'], '_ems_dias_acceso', true);
            $moodle->matricular(
                $userId,
                $cursoMoodle,
                (int) EMS_Ajustes::get('moodle_rol_id'),
                $diasAcceso > 0 ? time() + $diasAcceso * DAY_IN_SECONDS : null
            );

            self::transicion($id, ['procesando'], 'matriculado', ['moodle_user_id' => $userId, 'moodle_course_id' => $cursoMoodle, 'ultimo_error' => '']);
            do_action('ems_matricula_completada', $m, $userId);
            self::notificar($m);
        } catch (Throwable $e) {
            $intentos = (int) $m['intentos'] + 1;
            self::transicion($id, ['procesando'], 'error', [
                'intentos'     => $intentos,
                'ultimo_error' => mb_substr($e->getMessage(), 0, 1000),
            ]);
            error_log("[EMS] Matrícula {$m['referencia']} intento {$intentos}: " . $e->getMessage());
            if ($intentos < self::MAX_INTENTOS) {
                // espera creciente: 2, 4, 8, 16, 32 minutos
                wp_schedule_single_event(time() + (2 ** $intentos) * MINUTE_IN_SECONDS, 'ems_procesar_matricula', [$id]);
            } else {
                wp_mail(get_option('admin_email'), '[Matrículas] Requiere revisión manual: ' . $m['referencia'],
                    "La matrícula {$m['referencia']} falló {$intentos} veces.\nÚltimo error: {$e->getMessage()}\n\nReintente desde WP Admin → Matrículas.");
            }
        }
    }

    /** Contraseña que cumple la política por defecto de Moodle (mayúscula, minúscula, número y símbolo). */
    private static function claveDemo(): string
    {
        $azar = static fn(string $s, int $n) => implode('', array_map(static fn() => $s[random_int(0, strlen($s) - 1)], range(1, $n)));
        return $azar('ABCDEFGHJKLMNPQRSTUVWXYZ', 2) . $azar('abcdefghijkmnpqrstuvwxyz', 5) . $azar('23456789', 3) . $azar('#*-_!', 1);
    }

    private static function notificar(array $m): void
    {
        $curso = get_the_title((int) $m['curso_post_id']);
        $aula  = EMS_Ajustes::get('moodle_url');
        $asunto = sprintf('Tu matrícula en "%s" está lista', $curso);
        $cuerpo = sprintf(
            "Hola %s,\n\nTu matrícula en el curso \"%s\" quedó activa.\n\nIngresa al aula virtual: %s\n" .
            "Usuario: %s\nSi es tu primer ingreso, recibirás de la plataforma un correo aparte con tu contraseña.\n\nReferencia: %s",
            $m['nombres'], $curso, $aula, strtolower($m['email']), $m['referencia']
        );
        wp_mail($m['email'], $asunto, $cuerpo);
        if ((int) $m['es_menor'] === 1 && $m['acudiente_email']) {
            wp_mail($m['acudiente_email'], '[Acudiente] ' . $asunto, "Le informamos que {$m['nombres']} {$m['apellidos']} quedó matriculado(a) en \"{$curso}\". Referencia: {$m['referencia']}.");
        }
    }

    /**
     * Principio de finalidad y circulación restringida (Ley 1581): los datos de quienes iniciaron
     * el registro pero nunca pagaron se eliminan pasados N días.
     */
    public static function purgarPendientes(): void
    {
        global $wpdb;
        $dias = max(1, (int) EMS_Ajustes::get('dias_purga'));
        $limite = (new DateTimeImmutable("-{$dias} days", new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');
        $wpdb->query($wpdb->prepare(
            'DELETE FROM ' . self::tabla() . " WHERE estado IN ('pendiente_pago','rechazado') AND creado < %s",
            $limite
        ));
    }
}
