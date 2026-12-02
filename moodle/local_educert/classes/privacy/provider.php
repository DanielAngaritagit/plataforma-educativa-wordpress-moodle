<?php
namespace local_educert\privacy;

defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * API de privacidad de Moodle: exportación y supresión de las constancias del titular
 * (derechos de conocer y suprimir — Ley 1581, art. 8). Las constancias viven en el contexto de sistema.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\core_userlist_provider {

    public static function get_metadata(collection $c): collection {
        $c->add_database_table('local_educert_emitidos', [
            'userid'      => 'privacy:metadata:local_educert_emitidos:userid',
            'nombre'      => 'privacy:metadata:local_educert_emitidos:nombre',
            'documento'   => 'privacy:metadata:local_educert_emitidos:documento',
            'codigo'      => 'privacy:metadata:local_educert_emitidos:codigo',
            'timecreated' => 'privacy:metadata:local_educert_emitidos:timecreated',
        ], 'privacy:metadata:local_educert_emitidos');
        return $c;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $l = new contextlist();
        global $DB;
        if ($DB->record_exists('local_educert_emitidos', ['userid' => $userid])) {
            $l->add_system_context();
        }
        return $l;
    }

    public static function get_users_in_context(userlist $userlist) {
        if ($userlist->get_context()->contextlevel === CONTEXT_SYSTEM) {
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_educert_emitidos}', []);
        }
    }

    public static function export_user_data(approved_contextlist $cl) {
        global $DB;
        foreach ($cl->get_contexts() as $ctx) {
            if ($ctx->contextlevel !== CONTEXT_SYSTEM) {
                continue;
            }
            $regs = $DB->get_records('local_educert_emitidos', ['userid' => $cl->get_user()->id], '', 'codigo, nombre, documento, curso, horas, fechafin, timecreated, revocado');
            writer::with_context($ctx)->export_data([get_string('pluginname', 'local_educert')], (object) ['constancias' => array_values($regs)]);
        }
    }

    public static function delete_data_for_all_users_in_context(\context $ctx) {
        global $DB;
        if ($ctx->contextlevel === CONTEXT_SYSTEM) {
            $DB->delete_records('local_educert_emitidos');
        }
    }

    public static function delete_data_for_user(approved_contextlist $cl) {
        global $DB;
        foreach ($cl->get_contexts() as $ctx) {
            if ($ctx->contextlevel === CONTEXT_SYSTEM) {
                $DB->delete_records('local_educert_emitidos', ['userid' => $cl->get_user()->id]);
            }
        }
    }

    public static function delete_data_for_users(approved_userlist $ul) {
        global $DB;
        if ($ul->get_context()->contextlevel !== CONTEXT_SYSTEM || !$ul->get_userids()) {
            return;
        }
        [$in, $p] = $DB->get_in_or_equal($ul->get_userids());
        $DB->delete_records_select('local_educert_emitidos', "userid {$in}", $p);
    }
}
