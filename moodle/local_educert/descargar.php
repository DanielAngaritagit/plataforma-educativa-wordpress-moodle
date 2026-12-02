<?php
// Descarga de la constancia: el propio estudiante o un gestor (local/educert:gestionar).
require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
require_login(null, false);

$r = $DB->get_record('local_educert_emitidos', ['id' => $id], '*', MUST_EXIST);
if ((int) $r->userid !== (int) $USER->id) {
    require_capability('local/educert:gestionar', context_system::instance());
}
if ($r->revocado) {
    throw new moodle_exception('revocada', 'local_educert');
}

$pdf = \local_educert\certificado::pdf($r);
send_file($pdf, clean_filename('constancia_' . $r->codigo . '.pdf'), 0, 0, true, true, 'application/pdf');
