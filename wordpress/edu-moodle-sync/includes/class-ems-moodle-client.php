<?php
defined('ABSPATH') || exit;

/**
 * Cliente mínimo para Moodle REST Web Services.
 *
 * En Moodle: Administración del sitio → Servidor → Servicios web
 *   1. Habilitar servicios web y el protocolo REST.
 *   2. Crear un servicio externo "WP Matriculas" con las funciones:
 *        core_user_get_users_by_field, core_user_create_users,
 *        enrol_manual_enrol_users, core_course_get_courses_by_field,
 *        core_webservice_get_site_info (para el botón "Probar conexión")
 *   3. Crear un usuario técnico con un rol que tenga: moodle/user:create, moodle/user:viewdetails,
 *      enrol/manual:enrol, moodle/course:view, webservice/rest:use — y generarle un token.
 *   4. Habilitar el método de matriculación "Manual" en cada curso.
 */
final class EMS_Moodle_Client
{
    private string $url;
    private string $token;

    public function __construct(?string $url = null, ?string $token = null)
    {
        $this->url   = rtrim($url ?? (string) EMS_Ajustes::get('moodle_url'), '/');
        $this->token = $token ?? (string) EMS_Ajustes::get('moodle_token');
        if ($this->url === '' || $this->token === '') {
            throw new RuntimeException('Moodle no está configurado (URL o token vacío).');
        }
        if (!str_starts_with($this->url, 'https://') && !in_array(wp_parse_url($this->url, PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) {
            throw new RuntimeException('La URL de Moodle debe usar HTTPS: el token viaja en cada petición.');
        }
    }

    /**
     * Llama una función del servicio web. Los arreglos anidados se codifican como
     * users[0][username]=..., que es el formato que espera el protocolo REST de Moodle.
     */
    public function llamar(string $funcion, array $params = []): array
    {
        $resp = wp_remote_post($this->url . '/webservice/rest/server.php', [
            'timeout' => 25,
            'body'    => array_merge([
                'wstoken'            => $this->token,
                'wsfunction'         => $funcion,
                'moodlewsrestformat' => 'json',
            ], $params),
        ]);

        if (is_wp_error($resp)) {
            throw new RuntimeException("Moodle no responde ({$funcion}): " . $resp->get_error_message());
        }
        $codigo = wp_remote_retrieve_response_code($resp);
        $datos  = json_decode(wp_remote_retrieve_body($resp), true);

        if ($codigo !== 200) {
            throw new RuntimeException("Moodle respondió HTTP {$codigo} en {$funcion}.");
        }
        // Moodle devuelve 200 incluso con error: el detalle viene en 'exception'
        if (is_array($datos) && isset($datos['exception'])) {
            $msg = $datos['message'] ?? $datos['errorcode'] ?? 'error desconocido';
            throw new RuntimeException("Moodle {$funcion}: {$msg}" . (isset($datos['debuginfo']) ? " ({$datos['debuginfo']})" : ''));
        }
        // enrol_manual_enrol_users devuelve null cuando todo sale bien
        return is_array($datos) ? $datos : [];
    }

    public function buscarUsuarioPorEmail(string $email): ?array
    {
        $r = $this->llamar('core_user_get_users_by_field', ['field' => 'email', 'values' => [strtolower($email)]]);
        return $r[0] ?? null;
    }

    public function buscarUsuarioPorDocumento(string $idnumber): ?array
    {
        $r = $this->llamar('core_user_get_users_by_field', ['field' => 'idnumber', 'values' => [$idnumber]]);
        return $r[0] ?? null;
    }

    /**
     * Crea el usuario. Por defecto con contraseña generada por Moodle (createpassword=1: Moodle envía
     * el correo de bienvenida con la clave), así la contraseña nunca pasa por WordPress.
     * Sólo en modo demostración se pasa $u['password'] para mostrarla en pantalla (no hay correo).
     *
     * @return int id del usuario en Moodle
     */
    public function crearUsuario(array $u): int
    {
        $clave = !empty($u['password']) ? ['password' => $u['password']] : ['createpassword' => 1];
        $r = $this->llamar('core_user_create_users', ['users' => [$clave + [
            'username'       => strtolower($u['email']),
            'auth'           => 'manual',
            'firstname'      => $u['nombres'],
            'lastname'       => $u['apellidos'],
            'email'          => strtolower($u['email']),
            'idnumber'       => $u['idnumber'],
            'city'           => $u['ciudad'] ?? '',
            'country'        => 'CO',
            'lang'           => 'es',
            'timezone'       => 'America/Bogota',
        ]]]);
        if (empty($r[0]['id'])) {
            throw new RuntimeException('core_user_create_users no devolvió el id del usuario.');
        }
        return (int) $r[0]['id'];
    }

    public function matricular(int $userId, int $courseId, int $rolId, ?int $timeEnd = null): void
    {
        $m = ['roleid' => $rolId, 'userid' => $userId, 'courseid' => $courseId, 'timestart' => time()];
        if ($timeEnd) {
            $m['timeend'] = $timeEnd;
        }
        $this->llamar('enrol_manual_enrol_users', ['enrolments' => [$m]]);
    }

    public function obtenerCurso(int $courseId): ?array
    {
        $r = $this->llamar('core_course_get_courses_by_field', ['field' => 'id', 'value' => $courseId]);
        return $r['courses'][0] ?? null;
    }

    /** Busca un curso por su nombre corto (p. ej. ANALITICA-01). */
    public function buscarCursoPorCorto(string $corto): ?array
    {
        $r = $this->llamar('core_course_get_courses_by_field', ['field' => 'shortname', 'value' => $corto]);
        return $r['courses'][0] ?? null;
    }
}
