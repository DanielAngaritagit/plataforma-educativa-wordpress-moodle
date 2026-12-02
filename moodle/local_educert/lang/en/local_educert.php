<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Certificates with QR verification';
$string['educert:gestionar'] = 'Manage other users\' certificates';
$string['messageprovider:emitida'] = 'Certificate issued';
$string['habilitado'] = 'Issue certificates automatically on course completion';
$string['cursos'] = 'Included courses (IDs)';
$string['cursos_desc'] = 'Comma-separated. Empty = all courses with completion enabled.';
$string['entidad'] = 'Institution legal name';
$string['ciudad'] = 'City of issue';
$string['firmante'] = 'Signer name';
$string['cargo'] = 'Signer title';
$string['horasdefecto'] = 'Default hours';
$string['horasdefecto_desc'] = 'Used when the course has no "horas" custom field.';
$string['color'] = 'Brand colour';
$string['logo'] = 'Logo (PNG/JPG)';
$string['firma'] = 'Scanned signature (transparent PNG)';
$string['firma_desc'] = 'Optional. For a legally valid digital signature, sign the PDF with a certificate from an ONAC-accredited provider.';
$string['verificar_titulo'] = 'Certificate verification';
$string['verificar'] = 'Verify';
$string['codigo'] = 'Verification code';
$string['valida'] = 'Authentic and valid certificate.';
$string['novalida'] = 'No certificate found with that code.';
$string['revocada'] = 'This certificate has been revoked.';
$string['titular'] = 'Holder';
$string['documento'] = 'ID document';
$string['curso'] = 'Course';
$string['horas'] = 'Hours';
$string['fechafin'] = 'Completion date';
$string['emision'] = 'Issue date';
$string['descargar'] = 'Download certificate';
$string['misconstancias'] = 'My certificates';
$string['nota_informal'] = 'Informal education programme (Colombian Decree 1075/2015, art. 2.6.6.8). Attendance certificate; not a degree.';
$string['correo_asunto'] = 'Your certificate for "{$a->curso}" is ready';
$string['correo_texto'] = 'Hi {$a->nombre},

Congratulations on completing "{$a->curso}".

Download: {$a->url}
Verification code: {$a->codigo}
Verify at: {$a->verificar}';
$string['privacy:metadata:local_educert_emitidos'] = 'Issued certificates: copy of the data printed on the document.';
$string['privacy:metadata:local_educert_emitidos:userid'] = 'Holder user.';
$string['privacy:metadata:local_educert_emitidos:nombre'] = 'Printed name.';
$string['privacy:metadata:local_educert_emitidos:documento'] = 'Printed ID number.';
$string['privacy:metadata:local_educert_emitidos:codigo'] = 'Public verification code.';
$string['privacy:metadata:local_educert_emitidos:timecreated'] = 'Issue date.';
