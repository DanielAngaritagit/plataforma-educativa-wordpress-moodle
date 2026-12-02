<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Sección "Mis constancias" en el perfil del usuario.
 */
function local_educert_myprofile_navigation(core_user\output\myprofile\tree $tree, $user, $iscurrentuser, $course) {
    global $DB;
    if (!$iscurrentuser && !has_capability('local/educert:gestionar', context_system::instance())) {
        return;
    }
    $regs = $DB->get_records('local_educert_emitidos', ['userid' => $user->id, 'revocado' => 0], 'timecreated DESC');
    if (!$regs) {
        return;
    }
    $tree->add_category(new core_user\output\myprofile\category('educert', get_string('misconstancias', 'local_educert'), 'miscellaneous'));
    foreach ($regs as $r) {
        $url = new moodle_url('/local/educert/descargar.php', ['id' => $r->id]);
        $tree->add_node(new core_user\output\myprofile\node('educert', 'educert' . $r->id, format_string($r->curso), null, $url,
            get_string('codigo', 'local_educert') . ': ' . $r->codigo));
    }
}

/**
 * Sirve los archivos de ajustes (logo y firma) sólo a administradores (vista previa en la página de ajustes).
 */
function local_educert_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel !== CONTEXT_SYSTEM || !in_array($filearea, ['logo', 'firma'], true)) {
        return false;
    }
    require_login();
    require_capability('moodle/site:config', $context);
    $file = get_file_storage()->get_file($context->id, 'local_educert', $filearea, 0, '/', end($args));
    if (!$file) {
        return false;
    }
    send_stored_file($file, 0, 0, $forcedownload, $options);
}
