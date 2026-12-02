<?php  // Configuración de Moodle para Render + Neon. Todo sale de variables de entorno.
unset($CFG);
global $CFG;
$CFG = new stdClass();

require_once('/opt/moodle/db.php');
$db = edu_moodle_db();
// libpq (usado por el driver pgsql de PHP) lee PGSSLMODE: Neon exige TLS.
putenv('PGSSLMODE=' . (getenv('MOODLE_DB_SSLMODE') ?: 'require'));

$CFG->dbtype    = 'pgsql';
$CFG->dblibrary = 'native';
$CFG->dbhost    = $db['host'];
$CFG->dbname    = $db['name'];
$CFG->dbuser    = $db['user'];
$CFG->dbpass    = $db['pass'];
$CFG->prefix    = 'mdl_';
$CFG->dboptions = ['dbpersist' => false, 'dbsocket' => false, 'dbport' => $db['port'], 'dbcollation' => ''];

// Render publica el servicio en https://<nombre>.onrender.com y termina TLS en su proxy.
$CFG->wwwroot  = rtrim(getenv('RENDER_EXTERNAL_URL') ?: 'http://localhost', '/');
$CFG->sslproxy = str_starts_with($CFG->wwwroot, 'https://');

$CFG->dataroot  = '/var/moodledata';          // temporal en Render: sólo cachés y archivos subidos
$CFG->admin     = 'admin';
$CFG->directorypermissions = 02777;
$CFG->langotherroot = '/var/www/langpacks';   // idioma español dentro de la imagen (no se pierde al reiniciar)

// Sesiones en la base: sobreviven cuando Render reinicia o "despierta" el servicio.
$CFG->session_handler_class = '\core\session\database';
$CFG->session_database_acquire_lock_timeout = 120;

$CFG->pathtophp = '/usr/local/bin/php';
$CFG->preventexecpath = true;
$CFG->disableupdatenotifications = true;
$CFG->disableupdateautodeploy = true;

require_once(__DIR__ . '/lib/setup.php');
