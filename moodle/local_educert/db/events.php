<?php
defined('MOODLE_INTERNAL') || die();

// La finalización del curso la marca Moodle según los criterios configurados en el curso
// (p. ej. 100 % de actividades completadas + calificación aprobatoria en los cuestionarios).
$observers = [
    [
        'eventname' => '\core\event\course_completed',
        'callback'  => '\local_educert\observer::course_completed',
    ],
];
