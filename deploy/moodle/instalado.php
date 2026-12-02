<?php
// ¿Moodle ya está instalado en la base? Código de salida: 0 = sí, 1 = base vacía, 2 = sin conexión.
require '/opt/moodle/db.php';
try {
    $d = edu_moodle_db();
} catch (Throwable $e) {
    fwrite(STDERR, '[moodle] ' . $e->getMessage() . "\n");
    exit(2);
}
putenv('PGSSLMODE=' . (getenv('MOODLE_DB_SSLMODE') ?: 'require'));
$q = static fn(string $v) => "'" . addcslashes($v, "'\\") . "'";
$cadena = sprintf('host=%s port=%d dbname=%s user=%s password=%s connect_timeout=15',
    $q($d['host']), $d['port'], $q($d['name']), $q($d['user']), $q($d['pass']));
$c = @pg_connect($cadena);
if (!$c) {
    exit(2);
}
$r = pg_query($c, "SELECT 1 FROM information_schema.tables WHERE table_name = 'mdl_config'");
exit($r && pg_num_rows($r) > 0 ? 0 : 1);
