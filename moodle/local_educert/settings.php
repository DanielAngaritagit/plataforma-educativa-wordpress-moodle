<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $s = new admin_settingpage('local_educert', get_string('pluginname', 'local_educert'));
    $ADMIN->add('localplugins', $s);

    $s->add(new admin_setting_configcheckbox('local_educert/habilitado', get_string('habilitado', 'local_educert'), '', 1));
    $s->add(new admin_setting_configtext('local_educert/cursos', get_string('cursos', 'local_educert'),
        get_string('cursos_desc', 'local_educert'), '', PARAM_SEQUENCE));
    $s->add(new admin_setting_configtext('local_educert/entidad', get_string('entidad', 'local_educert'), '', ''));
    $s->add(new admin_setting_configtext('local_educert/nit', 'NIT', '', ''));
    $s->add(new admin_setting_configtext('local_educert/ciudad', get_string('ciudad', 'local_educert'), '', 'Bogotá D.C.'));
    $s->add(new admin_setting_configtext('local_educert/firmante', get_string('firmante', 'local_educert'), '', ''));
    $s->add(new admin_setting_configtext('local_educert/cargo', get_string('cargo', 'local_educert'), '', 'Director(a) Académico(a)'));
    $s->add(new admin_setting_configtext('local_educert/horasdefecto', get_string('horasdefecto', 'local_educert'),
        get_string('horasdefecto_desc', 'local_educert'), 40, PARAM_INT));
    $s->add(new admin_setting_configcolourpicker('local_educert/colorprimario', get_string('color', 'local_educert'), '', '#0b5c8c'));
    $s->add(new admin_setting_configstoredfile('local_educert/logo', get_string('logo', 'local_educert'), '', 'logo', 0,
        ['accepted_types' => ['.png', '.jpg'], 'maxfiles' => 1]));
    $s->add(new admin_setting_configstoredfile('local_educert/firma', get_string('firma', 'local_educert'),
        get_string('firma_desc', 'local_educert'), 'firma', 0, ['accepted_types' => ['.png'], 'maxfiles' => 1]));
}
