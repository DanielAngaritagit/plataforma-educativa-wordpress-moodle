<?php
namespace local_educert;

defined('MOODLE_INTERNAL') || die();

class observer {
    /**
     * Al completar el curso (todos los criterios de finalización, incluidas las evaluaciones aprobadas)
     * se emite la constancia y se notifica al estudiante.
     */
    public static function course_completed(\core\event\course_completed $event): void {
        if (!get_config('local_educert', 'habilitado')) {
            return;
        }
        $cursos = trim((string) get_config('local_educert', 'cursos'));
        if ($cursos !== '' && !in_array((string) $event->courseid, array_map('trim', explode(',', $cursos)), true)) {
            return;
        }
        try {
            $r = certificado::emitir((int) $event->relateduserid, (int) $event->courseid, (int) $event->timecreated);
            self::notificar($r);
        } catch (\Throwable $e) {
            debugging('local_educert: no se pudo emitir la constancia: ' . $e->getMessage(), DEBUG_NORMAL);
        }
    }

    private static function notificar(\stdClass $r): void {
        $user = \core_user::get_user($r->userid);
        $descarga = new \moodle_url('/local/educert/descargar.php', ['id' => $r->id]);
        $a = (object) [
            'nombre'    => $user->firstname,
            'curso'     => $r->curso,
            'url'       => $descarga->out(false),
            'codigo'    => $r->codigo,
            'verificar' => certificado::url_verificacion($r->codigo)->out(false),
        ];
        $msg = new \core\message\message();
        $msg->component         = 'local_educert';
        $msg->name              = 'emitida';
        $msg->userfrom          = \core_user::get_noreply_user();
        $msg->userto            = $user;
        $msg->subject           = get_string('correo_asunto', 'local_educert', $a);
        $msg->fullmessage       = get_string('correo_texto', 'local_educert', $a);
        $msg->fullmessageformat = FORMAT_PLAIN;
        $msg->fullmessagehtml   = nl2br(s($msg->fullmessage));
        $msg->smallmessage      = $msg->subject;
        $msg->notification      = 1;
        $msg->contexturl        = $a->url;
        $msg->contexturlname    = get_string('descargar', 'local_educert');
        $msg->courseid          = $r->courseid;
        message_send($msg);
    }
}
