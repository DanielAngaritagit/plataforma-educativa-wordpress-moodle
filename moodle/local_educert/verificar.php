<?php
// Página PÚBLICA de verificación (destino del código QR). No requiere iniciar sesión.
// Minimización de datos (Ley 1581): nombre, curso, horas y fechas; el documento se muestra enmascarado.
require(__DIR__ . '/../../config.php');

use local_educert\certificado;

$codigo = strtoupper(trim(optional_param('codigo', '', PARAM_ALPHANUMEXT)));
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/educert/verificar.php', $codigo !== '' ? ['codigo' => $codigo] : []));
$PAGE->set_pagelayout('popup');
$PAGE->set_title(get_string('verificar_titulo', 'local_educert'));

$r = null;
if (preg_match('/^[2-9A-Z]{4}-[2-9A-Z]{4}-[2-9A-Z]{4}$/', $codigo)) {
    $r = $DB->get_record('local_educert_emitidos', ['codigo' => $codigo]);
}

echo $OUTPUT->header();
echo html_writer::start_div('container py-4', ['style' => 'max-width:44rem']);
echo $OUTPUT->heading(get_string('verificar_titulo', 'local_educert'), 2);

echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'd-flex gap-2 mb-4', 'role' => 'search']);
echo html_writer::label(get_string('codigo', 'local_educert'), 'educert-codigo', false, ['class' => 'visually-hidden sr-only']);
echo html_writer::empty_tag('input', [
    'type' => 'text', 'name' => 'codigo', 'id' => 'educert-codigo', 'value' => $codigo, 'class' => 'form-control',
    'placeholder' => 'XXXX-XXXX-XXXX', 'autocomplete' => 'off', 'style' => 'text-transform:uppercase', 'required' => 'required',
]);
echo html_writer::tag('button', get_string('verificar', 'local_educert'), ['type' => 'submit', 'class' => 'btn btn-primary']);
echo html_writer::end_tag('form');

if ($codigo !== '') {
    if ($r && !$r->revocado && hash_equals($r->huella, certificado::huella($r))) {
        $filas = [
            get_string('titular', 'local_educert')   => s($r->nombre),
            get_string('documento', 'local_educert') => s(certificado::documento_enmascarado($r->documento)),
            get_string('curso', 'local_educert')     => s($r->curso),
            get_string('horas', 'local_educert')     => (int) $r->horas,
            get_string('fechafin', 'local_educert')  => certificado::fecha_larga((int) $r->fechafin),
            get_string('emision', 'local_educert')   => certificado::fecha_larga((int) $r->timecreated),
            get_string('codigo', 'local_educert')    => html_writer::tag('code', s($r->codigo)),
        ];
        $tabla = '';
        foreach ($filas as $k => $v) {
            $tabla .= html_writer::tag('tr', html_writer::tag('th', $k, ['scope' => 'row']) . html_writer::tag('td', $v));
        }
        echo $OUTPUT->notification(get_string('valida', 'local_educert'), \core\output\notification::NOTIFY_SUCCESS, false);
        echo html_writer::tag('table', $tabla, ['class' => 'table table-sm']);
        echo html_writer::tag('p', get_string('nota_informal', 'local_educert'), ['class' => 'small text-muted']);
    } else if ($r && $r->revocado) {
        echo $OUTPUT->notification(get_string('revocada', 'local_educert'), \core\output\notification::NOTIFY_ERROR, false);
    } else {
        echo $OUTPUT->notification(get_string('novalida', 'local_educert'), \core\output\notification::NOTIFY_ERROR, false);
    }
}
echo html_writer::end_div();
echo $OUTPUT->footer();
