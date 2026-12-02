<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Constancias con verificación QR';
$string['educert:gestionar'] = 'Gestionar constancias de otros usuarios';
$string['messageprovider:emitida'] = 'Constancia emitida';
$string['habilitado'] = 'Emitir constancias automáticamente al completar el curso';
$string['cursos'] = 'Cursos incluidos (IDs)';
$string['cursos_desc'] = 'Lista separada por comas. Vacío = todos los cursos con finalización habilitada.';
$string['entidad'] = 'Razón social de la entidad';
$string['ciudad'] = 'Ciudad de expedición';
$string['firmante'] = 'Nombre de quien firma';
$string['cargo'] = 'Cargo de quien firma';
$string['horasdefecto'] = 'Horas por defecto';
$string['horasdefecto_desc'] = 'Se usa si el curso no tiene el campo personalizado "horas". Educación informal: menos de 160 horas.';
$string['color'] = 'Color institucional';
$string['logo'] = 'Logo (PNG/JPG)';
$string['firma'] = 'Firma escaneada (PNG con fondo transparente)';
$string['firma_desc'] = 'Opcional. Para firma digital con validez jurídica, firme el PDF con un certificado de una entidad acreditada por ONAC (Ley 527 de 1999).';
$string['verificar_titulo'] = 'Verificación de constancias';
$string['verificar'] = 'Verificar';
$string['codigo'] = 'Código de verificación';
$string['valida'] = 'Constancia auténtica y vigente.';
$string['novalida'] = 'No existe una constancia con ese código. Revise que lo haya escrito correctamente.';
$string['revocada'] = 'Esta constancia fue anulada por la institución.';
$string['titular'] = 'Titular';
$string['documento'] = 'Documento';
$string['curso'] = 'Curso';
$string['horas'] = 'Intensidad horaria';
$string['fechafin'] = 'Fecha de finalización';
$string['emision'] = 'Fecha de expedición';
$string['descargar'] = 'Descargar constancia';
$string['misconstancias'] = 'Mis constancias';
$string['nota_informal'] = 'Programa de educación informal (Decreto 1075 de 2015, art. 2.6.6.8). La constancia de asistencia no conduce a título.';
$string['correo_asunto'] = 'Tu constancia del curso "{$a->curso}" está lista';
$string['correo_texto'] = 'Hola {$a->nombre}:

¡Felicitaciones! Completaste el curso "{$a->curso}".

Descarga tu constancia: {$a->url}
Código de verificación: {$a->codigo}
Cualquier persona puede validarla en: {$a->verificar}';
$string['privacy:metadata:local_educert_emitidos'] = 'Constancias emitidas: copia de los datos impresos en el documento.';
$string['privacy:metadata:local_educert_emitidos:userid'] = 'Usuario titular.';
$string['privacy:metadata:local_educert_emitidos:nombre'] = 'Nombre impreso.';
$string['privacy:metadata:local_educert_emitidos:documento'] = 'Documento de identidad impreso.';
$string['privacy:metadata:local_educert_emitidos:codigo'] = 'Código público de verificación.';
$string['privacy:metadata:local_educert_emitidos:timecreated'] = 'Fecha de expedición.';
