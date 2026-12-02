<?php
defined('MOODLE_INTERNAL') || die();

$capabilities = [
    // Descargar constancias de otros usuarios y revocarlas (secretaría académica).
    'local/educert:gestionar' => [
        'captype'      => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes'   => ['manager' => CAP_ALLOW],
    ],
];
