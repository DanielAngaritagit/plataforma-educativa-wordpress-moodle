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

// ---------------------------------------------------------------- Apariencia de la portada
// Color institucional del sitio WordPress y bienvenida con los pasos y el enlace a la matrícula.
$sitio = rtrim($env('EDU_SITIO_URL') ?? 'https://sitio-wordpress.onrender.com', '/');
set_config('brandcolor', '#0b5c8c', 'theme_boost');
set_config('scss', <<<'SCSS'
.edu-hero { background: linear-gradient(160deg, #0a2a40, #0b5c8c); color: #fff; border-radius: 1rem; padding: 2rem; margin-bottom: 1.5rem; }
.edu-hero h2 { color: #fff; font-weight: 700; margin-bottom: .5rem; }
.edu-hero p { color: #d7e6f1; max-width: 46rem; }
.edu-hero .btn-edu { background: #f08a2c; color: #10212f; font-weight: 700; border-radius: .6rem; padding: .6rem 1.2rem; display: inline-block; text-decoration: none; }
.edu-hero .btn-edu:hover { background: #f59a45; color: #10212f; }
.edu-pasos { display: grid; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); gap: 1rem; margin: 0 0 1.5rem; padding: 0; list-style: none; }
.edu-pasos li { background: #fff; border: 1px solid #dbe2ea; border-radius: .85rem; padding: 1rem 1.1rem; }
.edu-pasos b { display: inline-grid; place-items: center; width: 2rem; height: 2rem; border-radius: .5rem; background: #0b5c8c; color: #fff; margin-bottom: .5rem; }
.edu-aviso { background: #fff4e8; border: 1px solid #f6cfa4; color: #6b3a07; border-radius: .6rem; padding: .6rem .9rem; font-size: .9rem; }
SCSS, 'theme_boost');

$bienvenida = <<<HTML
<div class="edu-hero">
  <h2>Bienvenido(a) al aula virtual</h2>
  <p>Aquí tomas tus cursos: lecciones en video, talleres, evaluaciones y, al aprobar, tu constancia en PDF con código QR verificable.</p>
  <a class="btn-edu" href="{$sitio}">Ver cursos y matricularme</a>
</div>
<ol class="edu-pasos">
  <li><b>1</b><br><strong>Matricúlate</strong><br>En el sitio de la academia. Tu usuario del aula se crea solo.</li>
  <li><b>2</b><br><strong>Aprende</strong><br>Completa los módulos a tu ritmo, en computador o celular.</li>
  <li><b>3</b><br><strong>Evalúate</strong><br>Entrega los talleres y aprueba la evaluación final (7/10).</li>
  <li><b>4</b><br><strong>Descarga tu constancia</strong><br>En tu perfil, en «Mis constancias», con QR para verificarla.</li>
</ol>
<p class="edu-aviso"><strong>Sitio de demostración:</strong> la institución y los cursos son ficticios y se usan para mostrar la funcionalidad.</p>
HTML;
if ($DB->get_field('course', 'summary', ['id' => SITEID]) !== $bienvenida) {
    $DB->update_record('course', (object) ['id' => SITEID, 'summary' => $bienvenida, 'summaryformat' => FORMAT_HTML]);
    rebuild_course_cache(SITEID, true);
    theme_reset_all_caches();
}
set_config('frontpage', '6');            // visitantes: lista de cursos
set_config('frontpageloggedin', '5');    // con sesión: mis cursos
set_config('auth_instructions', "Tu usuario se crea automáticamente al matricularte en {$sitio}. "
    . 'Si olvidaste tu contraseña, usa «¿Olvidó su nombre de usuario o contraseña?».');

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
