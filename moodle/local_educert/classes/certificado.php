<?php
namespace local_educert;

defined('MOODLE_INTERNAL') || die();

/**
 * Emisión y renderizado de la constancia.
 *
 * Marco normativo (Colombia): los cursos de educación informal (Ley 115 de 1994, art. 43;
 * Decreto 1075 de 2015, art. 2.6.6.8) sólo dan lugar a una CONSTANCIA DE ASISTENCIA.
 * La plantilla no usa las palabras "título", "diploma" ni "certificado de aptitud ocupacional".
 */
class certificado {

    /** Alfabeto sin caracteres ambiguos (0/O, 1/I/L). 12 caracteres ≈ 60 bits. */
    private const ALFABETO = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public static function generar_codigo(): string {
        global $DB;
        do {
            $c = '';
            for ($i = 0; $i < 12; $i++) {
                $c .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
            }
            $codigo = implode('-', str_split($c, 4));
        } while ($DB->record_exists('local_educert_emitidos', ['codigo' => $codigo]));
        return $codigo;
    }

    /**
     * Emite la constancia (idempotente: si ya existe para el usuario y curso, la devuelve).
     */
    public static function emitir(int $userid, int $courseid, ?int $fechafin = null): \stdClass {
        global $DB, $CFG;
        require_once($CFG->libdir . '/gradelib.php');

        if ($existente = $DB->get_record('local_educert_emitidos', ['userid' => $userid, 'courseid' => $courseid])) {
            return $existente;
        }
        $user = \core_user::get_user($userid, '*', MUST_EXIST);
        $course = get_course($courseid);

        $nota = null;
        $g = grade_get_course_grade($userid, $courseid);
        if ($g && $g->grade !== null) {
            $nota = $g->str_grade;
        }

        $reg = (object) [
            'userid'       => $userid,
            'courseid'     => $courseid,
            'codigo'       => self::generar_codigo(),
            'nombre'       => fullname($user),
            'documento'    => trim((string) $user->idnumber) ?: null,
            'curso'        => format_string($course->fullname, true, ['context' => \context_course::instance($courseid)]),
            'horas'        => self::horas_curso($courseid),
            'calificacion' => $nota,
            'fechafin'     => $fechafin ?: time(),
            'timecreated'  => time(),
            'revocado'     => 0,
        ];
        $reg->huella = self::huella($reg);
        $reg->id = $DB->insert_record('local_educert_emitidos', $reg);
        return $reg;
    }

    /** Huella SHA-256 de lo impreso: permite detectar alteraciones del registro. */
    public static function huella(\stdClass $r): string {
        return hash('sha256', implode('|', [$r->codigo, $r->userid, $r->courseid, $r->nombre, $r->documento, $r->curso, $r->horas, $r->fechafin]));
    }

    /** Horas: campo personalizado de curso con nombre corto "horas"; si no existe, el valor por defecto del plugin. */
    public static function horas_curso(int $courseid): int {
        $handler = \core_course\customfield\course_handler::create();
        foreach ($handler->get_instance_data($courseid, true) as $data) {
            if ($data->get_field()->get('shortname') === 'horas' && (int) $data->get_value() > 0) {
                return (int) $data->get_value();
            }
        }
        return (int) get_config('local_educert', 'horasdefecto');
    }

    public static function url_verificacion(string $codigo): \moodle_url {
        return new \moodle_url('/local/educert/verificar.php', ['codigo' => $codigo]);
    }

    /** "CC 1.020.304.050" → "CC ******4050" (minimización de datos en la página pública). */
    public static function documento_enmascarado(?string $doc): string {
        if (!$doc) {
            return '—';
        }
        if (preg_match('/^([A-Z]{1,3})(\w+)$/', $doc, $m)) {
            return $m[1] . ' ' . str_repeat('*', max(0, strlen($m[2]) - 4)) . substr($m[2], -4);
        }
        return str_repeat('*', max(0, strlen($doc) - 4)) . substr($doc, -4);
    }

    /** Fecha larga en español con hora de Colombia: "30 de noviembre de 2026". */
    public static function fecha_larga(int $ts): string {
        $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $d = (new \DateTimeImmutable('@' . $ts))->setTimezone(new \DateTimeZone('America/Bogota'));
        return $d->format('j') . ' de ' . $meses[(int) $d->format('n') - 1] . ' de ' . $d->format('Y');
    }

    /**
     * Genera el PDF (A4 horizontal) a partir de plantilla/certificado.html + QR dinámico.
     * @return string contenido binario del PDF
     */
    public static function pdf(\stdClass $r): string {
        global $CFG;
        require_once($CFG->libdir . '/pdflib.php');

        $cfg = get_config('local_educert');
        $color = preg_match('/^#[0-9a-f]{6}$/i', $cfg->colorprimario ?? '') ? $cfg->colorprimario : '#0b5c8c';
        $url = self::url_verificacion($r->codigo)->out(false);

        $esc = fn($v) => s((string) $v);
        $html = strtr(file_get_contents(__DIR__ . '/../plantilla/certificado.html'), [
            '{{COLOR}}'        => $color,
            '{{ENTIDAD}}'      => $esc($cfg->entidad ?? ''),
            '{{NIT}}'          => $esc($cfg->nit ?? ''),
            '{{NOMBRE}}'       => $esc($r->nombre),
            '{{DOCUMENTO}}'    => $r->documento ? 'identificado(a) con ' . $esc(preg_replace('/^([A-Z]{1,3})(\d+)$/', '$1 $2', $r->documento)) : '',
            '{{CURSO}}'        => $esc($r->curso),
            '{{HORAS}}'        => (int) $r->horas,
            '{{CALIFICACION}}' => $r->calificacion ? ' con una calificación final de ' . $esc($r->calificacion) : '',
            '{{CIUDAD}}'       => $esc($cfg->ciudad ?? 'Bogotá D.C.'),
            '{{FECHA}}'        => self::fecha_larga((int) $r->timecreated),
            '{{FECHAFIN}}'     => self::fecha_larga((int) $r->fechafin),
            '{{FIRMANTE}}'     => $esc($cfg->firmante ?? ''),
            '{{CARGO}}'        => $esc($cfg->cargo ?? ''),
            '{{CODIGO}}'       => $esc($r->codigo),
            '{{URL}}'          => $esc($url),
        ]);

        $pdf = new \pdf('L', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetTitle('Constancia de asistencia - ' . $r->curso);
        $pdf->SetAuthor($cfg->entidad ?? '');
        $pdf->SetSubject('Código de verificación ' . $r->codigo);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false, 0);
        $pdf->AddPage();

        // Marco decorativo: doble borde con el color institucional
        [$cr, $cg, $cb] = sscanf($color, '#%02x%02x%02x');
        $pdf->SetFillColor(246, 248, 251);
        $pdf->Rect(0, 0, 297, 210, 'F');
        $pdf->SetLineStyle(['width' => 1.6, 'color' => [$cr, $cg, $cb]]);
        $pdf->Rect(8, 8, 281, 194);
        $pdf->SetLineStyle(['width' => 0.3, 'color' => [224, 122, 31]]);
        $pdf->Rect(11, 11, 275, 188);
        $pdf->SetFillColor($cr, $cg, $cb);
        $pdf->Rect(8, 8, 281, 6, 'F');

        // Logo y firma (opcionales, cargados en los ajustes)
        foreach (['logo' => [22, 22, 0, 18], 'firma' => [118, 148, 60, 0]] as $area => [$x, $y, $w, $h]) {
            if ($f = self::archivo($area)) {
                $pdf->Image($f, $x, $y, $w, $h, '', '', '', true, 300);
            }
        }

        $pdf->writeHTMLCell(253, 0, 22, 44, $html, 0, 1, false, true, 'C');

        // QR dinámico con la URL pública de verificación
        $pdf->write2DBarcode($url, 'QRCODE,M', 245, 156, 32, 32, ['border' => false, 'padding' => 0,
            'fgcolor' => [25, 25, 25], 'bgcolor' => false], 'N');
        $pdf->SetFont('helvetica', '', 7);
        $pdf->SetTextColor(90, 102, 117);
        $pdf->SetXY(230, 189);
        $pdf->Cell(62, 4, 'Verifique en: ' . (new \moodle_url('/local/educert/verificar.php'))->out(false), 0, 0, 'C');

        return $pdf->Output('', 'S');
    }

    /** Copia temporal de la imagen subida en los ajustes (logo / firma), o null. */
    private static function archivo(string $area): ?string {
        $fs = get_file_storage();
        $files = $fs->get_area_files(\context_system::instance()->id, 'local_educert', $area, 0, 'id', false);
        $f = reset($files);
        return $f ? $f->copy_content_to_temp() : null;
    }
}
