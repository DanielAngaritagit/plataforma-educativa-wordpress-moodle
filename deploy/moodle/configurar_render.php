<?php
// Configuración del aula para Render. Idempotente: se ejecuta en cada arranque del contenedor.
//  - Sitio: español, hora de Colombia, finalización de actividades, servicios web REST.
//  - Servicio web "WordPress matrículas": usuario técnico, rol con permisos mínimos y token
//    = SHA-256(EMS_SECRETO_WS), el mismo que calcula WordPress con la misma variable.
//  - Constancias (local_educert) y curso plantilla ANALITICA-01.
//  - SMTP opcional (variables SMTP_*).

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/user/lib.php');

\core\session\manager::set_user(get_admin());
$sistema = context_system::instance();
$env = static fn(string $k): ?string => (($v = getenv($k)) !== false && $v !== '') ? $v : null;

// ---------------------------------------------------------------- Sitio
set_config('timezone', 'America/Bogota');
set_config('forcetimezone', 'America/Bogota');
set_config('country', 'CO');
if (file_exists($CFG->langotherroot . '/es/langconfig.php')) {
    set_config('lang', 'es');
}
set_config('enablecompletion', 1);
set_config('enablewebservices', 1);
$protocolos = array_filter(explode(',', (string) get_config('core', 'webserviceprotocols')));
if (!in_array('rest', $protocolos, true)) {
    $protocolos[] = 'rest';
    set_config('webserviceprotocols', implode(',', $protocolos));
}
set_config('loglifetime', 30, 'logstore_standard');   // la base gratuita de Neon tiene 0,5 GB
set_config('registerauth', '');                        // sin auto-registro: las cuentas las crea WordPress
set_config('guestloginbutton', 0);

// ---------------------------------------------------------------- Correo (opcional)
if ($host = $env('SMTP_HOST')) {
    set_config('smtphosts', $host . ':' . ($env('SMTP_PORT') ?? '587'));
    set_config('smtpsecure', $env('SMTP_SECURE') ?? 'tls');
    set_config('smtpauthtype', 'LOGIN');
    set_config('smtpuser', $env('SMTP_USER') ?? '');
    set_config('smtppass', $env('SMTP_PASSWORD') ?? '');
    if ($from = $env('SMTP_FROM')) {
        set_config('noreplyaddress', $from);
    }
}

// ---------------------------------------------------------------- Constancias
$defectos = [
    'entidad' => 'Academia Andina Digital (demostración)',
    'nit' => '000.000.000-0',
    'ciudad' => 'Medellín',
    'firmante' => 'Firma de demostración',
    'cargo' => 'Dirección Académica',
    'horasdefecto' => 48,
];
foreach ($defectos as $clave => $valor) {
    $actual = get_config('local_educert', $clave);
    if ($actual === false || $actual === '') {
        set_config($clave, $env('EDU_' . strtoupper($clave)) ?? $valor, 'local_educert');
    }
}
set_config('habilitado', 1, 'local_educert');

// ---------------------------------------------------------------- Servicio web para WordPress
$secreto = $env('EMS_SECRETO_WS');
if ($secreto === null) {
    cli_writeln('[configurar] Falta EMS_SECRETO_WS: no se configura el servicio web (WordPress no podrá matricular).');
} else {
    // Usuario técnico
    $wsuser = $DB->get_record('user', ['username' => 'ws_wordpress', 'deleted' => 0]);
    if (!$wsuser) {
        $id = user_create_user((object) [
            'username' => 'ws_wordpress', 'auth' => 'manual', 'confirmed' => 1, 'mnethostid' => $CFG->mnet_localhost_id,
            'firstname' => 'Servicio', 'lastname' => 'WordPress', 'email' => 'ws-wordpress@example.com',
            'password' => bin2hex(random_bytes(16)) . 'Aa1!',
        ], true, false);
        $wsuser = core_user::get_user($id, '*', MUST_EXIST);
        cli_writeln('[configurar] Usuario técnico ws_wordpress creado.');
    }

    // Rol con permisos mínimos para crear usuarios y matricular estudiantes
    $rolid = (int) $DB->get_field('role', 'id', ['shortname' => 'wswordpress']);
    if (!$rolid) {
        $rolid = create_role('Servicio web WordPress', 'wswordpress', 'Matrícula automática desde WordPress (sólo servicio web).');
        set_role_contextlevels($rolid, [CONTEXT_SYSTEM]);
    }
    foreach (['webservice/rest:use', 'moodle/user:create', 'moodle/user:viewdetails', 'moodle/user:viewalldetails',
              'moodle/course:view', 'moodle/course:viewhiddencourses', 'enrol/manual:enrol', 'moodle/role:assign'] as $cap) {
        assign_capability($cap, CAP_ALLOW, $rolid, $sistema->id, true);
    }
    $estudiante = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
    if (!$DB->record_exists('role_allow_assign', ['roleid' => $rolid, 'allowassign' => $estudiante])) {
        core_role_set_assign_allowed($rolid, $estudiante);
    }
    if (!user_has_role_assignment($wsuser->id, $rolid, $sistema->id)) {
        role_assign($rolid, $wsuser->id, $sistema->id);
    }

    // Servicio externo con sólo las funciones que usa el plugin de WordPress
    $servicio = $DB->get_record('external_services', ['shortname' => 'wp_matriculas']);
    if (!$servicio) {
        $DB->insert_record('external_services', (object) [
            'name' => 'WordPress matrículas', 'shortname' => 'wp_matriculas', 'enabled' => 1, 'restrictedusers' => 1,
            'requiredcapability' => '', 'downloadfiles' => 0, 'uploadfiles' => 0, 'timecreated' => time(), 'timemodified' => time(),
        ]);
        $servicio = $DB->get_record('external_services', ['shortname' => 'wp_matriculas'], '*', MUST_EXIST);
    }
    foreach (['core_webservice_get_site_info', 'core_user_get_users_by_field', 'core_user_create_users',
              'enrol_manual_enrol_users', 'core_course_get_courses_by_field'] as $funcion) {
        if (!$DB->record_exists('external_services_functions', ['externalserviceid' => $servicio->id, 'functionname' => $funcion])) {
            $DB->insert_record('external_services_functions', (object) ['externalserviceid' => $servicio->id, 'functionname' => $funcion]);
        }
    }
    if (!$DB->record_exists('external_services_users', ['externalserviceid' => $servicio->id, 'userid' => $wsuser->id])) {
        $DB->insert_record('external_services_users', (object) [
            'externalserviceid' => $servicio->id, 'userid' => $wsuser->id, 'timecreated' => time(),
        ]);
    }

    // Token determinista: WordPress calcula el mismo a partir de EMS_SECRETO_WS
    $token = hash('sha256', $secreto);
    if (!$DB->record_exists('external_tokens', ['token' => $token])) {
        $DB->delete_records('external_tokens', ['externalserviceid' => $servicio->id, 'userid' => $wsuser->id]);
        $generado = \core_external\util::generate_token(0 /* EXTERNAL_TOKEN_PERMANENT */, $servicio, $wsuser->id, $sistema, 0, '', 'WordPress');
        $DB->set_field('external_tokens', 'token', $token, ['token' => $generado]);
        cli_writeln('[configurar] Token del servicio web actualizado.');
    }
}

// ---------------------------------------------------------------- Curso plantilla
if (!$DB->record_exists('course', ['shortname' => 'ANALITICA-01'])) {
    cli_writeln('[configurar] Creando el curso plantilla ANALITICA-01…');
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/crear_curso_plantilla.php')
        . ' --corto=ANALITICA-01 --horas=48', $rc);
    if ($rc !== 0) {
        cli_writeln('[configurar] AVISO: no se pudo crear el curso plantilla (código ' . $rc . ').');
    }
}

purge_caches(['muc' => false, 'theme' => false, 'lang' => true, 'js' => false, 'template' => false, 'filter' => false, 'other' => false]);
cli_writeln('[configurar] Configuración aplicada.');
