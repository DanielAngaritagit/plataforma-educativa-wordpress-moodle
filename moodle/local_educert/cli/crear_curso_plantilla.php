<?php
// Crea un curso plantilla de educación informal listo para emitir constancias:
//   6 módulos con videos (Vimeo), lecturas, actividad H5P y paquete SCORM opcionales,
//   tareas con entrega de archivos y una evaluación final con nota mínima de aprobación.
//   Deja configurada la finalización del curso (100 % de actividades + evaluación aprobada),
//   que es el evento que dispara la constancia con QR de local_educert.
//
// Uso (desde la raíz de Moodle):
//   php local/educert/cli/crear_curso_plantilla.php --nombre="Analítica de Datos con Power BI y SQL" --corto=ANALITICA-01
//   php local/educert/cli/crear_curso_plantilla.php --help
//
// Usa los generadores de datos que Moodle incluye (los mismos de la herramienta core
// "Crear curso de prueba", admin/tool/generator). Ejecútelo como el usuario del servidor web.

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->dirroot . '/completion/criteria/completion_criteria_activity.php');
require_once($CFG->dirroot . '/completion/completion_aggregation.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->libdir . '/testing/generator/lib.php');

[$op, $sobrantes] = cli_get_params([
    'nombre'    => 'Analítica de Datos con Power BI y SQL',
    'corto'     => 'ANALITICA-' . date('ymd'),
    'categoria' => 0,
    'horas'     => 48,
    'vimeo'     => 'https://vimeo.com/76979871',
    'h5p'       => '',
    'scorm'     => '',
    'nota'      => 7,
    'help'      => false,
], ['h' => 'help']);

if ($sobrantes) {
    cli_error('Parámetros no reconocidos: ' . implode(' ', $sobrantes));
}
if ($op['help']) {
    echo <<<AYUDA
Crea un curso plantilla de educación informal con finalización configurada para emitir la constancia.

Opciones:
  --nombre="..."     Nombre completo del curso
  --corto=CODIGO     Nombre corto (único)
  --categoria=ID     Categoría de cursos (por defecto, la primera)
  --horas=48         Intensidad horaria (campo personalizado "horas"; educación informal < 160 h)
  --vimeo=URL        Video de Vimeo de ejemplo para las lecciones
  --h5p=/ruta.h5p    (opcional) Paquete H5P para la actividad interactiva del módulo 1
  --scorm=/ruta.zip  (opcional) Paquete SCORM para el módulo 3
  --nota=7           Nota mínima (sobre 10) para aprobar la evaluación final
  -h, --help         Esta ayuda

AYUDA;
    exit(0);
}

$horas = (int) $op['horas'];
if ($horas < 1 || $horas >= 160) {
    cli_error('--horas debe estar entre 1 y 159: la educación informal tiene una duración inferior a 160 horas (Decreto 1075 de 2015, art. 2.6.6.8).');
}
foreach (['h5p', 'scorm'] as $paquete) {
    if ($op[$paquete] !== '' && !is_readable($op[$paquete])) {
        cli_error("No se puede leer el archivo --{$paquete}: {$op[$paquete]}");
    }
}
if ($DB->record_exists('course', ['shortname' => $op['corto']])) {
    cli_error("Ya existe un curso con el nombre corto {$op['corto']}.");
}

\core\session\manager::set_user(get_admin());
if (empty($CFG->enablecompletion)) {
    set_config('enablecompletion', 1);
    cli_writeln('· Seguimiento de finalización habilitado en el sitio.');
}

$gen = new testing_data_generator();
$categoria = (int) $op['categoria'] ?: (int) $DB->get_field_sql('SELECT MIN(id) FROM {course_categories}');

// ---------------------------------------------------------------- Campo "horas"
$campoHoras = asegurar_campo_horas($gen);

// ---------------------------------------------------------------- Curso
$course = $gen->create_course([
    'fullname'         => $op['nombre'],
    'shortname'        => $op['corto'],
    'category'         => $categoria,
    'format'           => 'topics',
    'numsections'      => 6,
    'enablecompletion' => 1,
    'showcompletionconditions' => 1,
    'lang'             => 'es',
    'summary'          => '<p>Curso virtual de educación informal. Al completar todas las actividades y aprobar la evaluación final, '
                        . 'la plataforma expide automáticamente una constancia de asistencia en PDF con código QR verificable.</p>',
    'summaryformat'    => FORMAT_HTML,
]);
$gen->get_plugin_generator('core_customfield')->add_instance_data($campoHoras, $course->id, (string) $horas);
cli_writeln("· Curso creado: {$course->fullname} (id {$course->id})");

// ---------------------------------------------------------------- Módulos
$modulos = [
    1 => ['Módulo 1 · Fundamentos de datos', 'Tipos de datos, calidad y limpieza con Power Query.'],
    2 => ['Módulo 2 · SQL para análisis', 'SELECT, JOIN, agregaciones y funciones de ventana.'],
    3 => ['Módulo 3 · Modelado dimensional', 'Hechos, dimensiones y esquema en estrella.'],
    4 => ['Módulo 4 · DAX esencial', 'Medidas, CALCULATE e inteligencia de tiempo.'],
    5 => ['Módulo 5 · Tableros ejecutivos', 'Diseño visual, narrativa con datos y publicación.'],
    6 => ['Evaluación y constancia', 'Evaluación final y expedición de la constancia de asistencia.'],
];
foreach ($modulos as $n => [$titulo, $resumen]) {
    actualizar_seccion($course, $n, $titulo, "<p>{$resumen}</p>");
}

$conCompletar = [];   // cmid de las actividades que forman la finalización del curso
$alVer = ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionview' => 1];

// Sección 0: bienvenida y reglas
$conCompletar[] = $gen->create_module('page', [
    'course' => $course->id, 'section' => 0, 'name' => 'Bienvenida y reglas del curso',
    'content' => '<p>Bienvenido(a). Este curso es de <strong>educación informal</strong>: al finalizarlo recibirás una '
               . '<strong>constancia de asistencia</strong> (Decreto 1075 de 2015, art. 2.6.6.8), que no conduce a título.</p>'
               . '<ul><li>Completa todas las actividades marcadas con condición de finalización.</li>'
               . "<li>Aprueba la evaluación final con {$op['nota']} o más sobre 10.</li>"
               . '<li>La constancia se genera automáticamente y llega a tu correo.</li></ul>',
    'contentformat' => FORMAT_HTML,
], $alVer)->cmid;

// Lecciones en video (Vimeo: el filtro "Complementos multimedia" de Moodle lo incrusta)
foreach ([1, 2, 3, 4, 5] as $n) {
    $conCompletar[] = $gen->create_module('page', [
        'course' => $course->id, 'section' => $n, 'name' => 'Video: ' . preg_replace('/^Módulo \d · /u', '', $modulos[$n][0]),
        'content' => '<p><a href="' . s($op['vimeo']) . '">Ver la lección en video</a></p>'
                   . '<p>Reemplace este enlace por el video de la lección (Vimeo con privacidad "sólo dominios" → el del aula).</p>',
        'contentformat' => FORMAT_HTML,
    ], $alVer)->cmid;
}

// Módulo 1: actividad interactiva H5P (si se entregó el paquete)
if ($op['h5p'] !== '') {
    $conCompletar[] = $gen->create_module('h5pactivity', [
        'course' => $course->id, 'section' => 1, 'name' => 'Actividad interactiva (H5P)',
        'packagefilepath' => $op['h5p'],
    ], $alVer)->cmid;
    cli_writeln('· Actividad H5P agregada.');
} else {
    $gen->create_module('label', ['course' => $course->id, 'section' => 1,
        'intro' => '<p><em>Espacio para una actividad H5P: agregue "Actividad H5P" o cree contenido en el Banco de contenido.</em></p>']);
}

// Módulo 2 y 5: tareas con entrega
$conCompletar[] = $gen->create_module('assign', [
    'course' => $course->id, 'section' => 2, 'name' => 'Taller: consultas SQL sobre ventas',
    'intro' => '<p>Escriba las consultas pedidas en la guía y suba el archivo .sql o un PDF con los resultados.</p>',
    'assignsubmission_onlinetext_enabled' => 1, 'assignsubmission_file_enabled' => 1,
    'assignsubmission_file_maxfiles' => 3, 'submissiondrafts' => 0, 'grade' => 100,
], ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1])->cmid;

// Módulo 3: paquete SCORM (si se entregó)
if ($op['scorm'] !== '') {
    $conCompletar[] = $gen->create_module('scorm', [
        'course' => $course->id, 'section' => 3, 'name' => 'Lección interactiva (SCORM)',
        'packagefilepath' => $op['scorm'],
    ], ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionstatusrequired' => 4])->cmid;   // 4 = completado
    cli_writeln('· Paquete SCORM agregado.');
} else {
    $gen->create_module('label', ['course' => $course->id, 'section' => 3,
        'intro' => '<p><em>Espacio para un paquete SCORM 1.2/2004: agregue la actividad "Paquete SCORM".</em></p>']);
}

$conCompletar[] = $gen->create_module('assign', [
    'course' => $course->id, 'section' => 5, 'name' => 'Proyecto integrador: tablero de ventas',
    'intro' => '<p>Construya un tablero con datos de ventas colombianas (COP, IVA, departamentos) y suba el archivo y una captura.</p>',
    'assignsubmission_onlinetext_enabled' => 1, 'assignsubmission_file_enabled' => 1,
    'assignsubmission_file_maxfiles' => 5, 'submissiondrafts' => 0, 'grade' => 100,
], ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1])->cmid;

// Sección 6: evaluación final con nota mínima
$quiz = $gen->create_module('quiz', [
    'course' => $course->id, 'section' => 6, 'name' => 'Evaluación final',
    'intro' => "<p>Tienes 3 intentos. Se aprueba con {$op['nota']} o más sobre 10; cuenta la mejor calificación.</p>",
    'grade' => 10, 'gradepass' => (float) $op['nota'], 'attempts' => 3, 'grademethod' => QUIZ_GRADEHIGHEST,
    'questionsperpage' => 1, 'preferredbehaviour' => 'deferredfeedback',
], ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionusegrade' => 1, 'completionpassgrade' => 1]);
$conCompletar[] = $quiz->cmid;
agregar_preguntas($gen, $quiz);
cli_writeln('· Evaluación final con 5 preguntas.');

$gen->create_module('label', ['course' => $course->id, 'section' => 6,
    'intro' => '<p><strong>Constancia:</strong> al completar el 100 % del curso y aprobar la evaluación, '
             . 'la constancia en PDF con código QR aparece en tu perfil ("Mis constancias") y llega a tu correo.</p>']);

// ---------------------------------------------------------------- Finalización del curso
$criterio = new completion_criteria_activity();
$criterio->update_config((object) ['id' => $course->id, 'criteria_activity' => array_fill_keys($conCompletar, 1)]);
foreach ([null, COMPLETION_CRITERIA_TYPE_ACTIVITY] as $tipo) {
    $agg = new completion_aggregation(['course' => $course->id, 'criteriatype' => $tipo]);
    $agg->setMethod(COMPLETION_AGGREGATION_ALL);
    $agg->save();
}
rebuild_course_cache($course->id, true);

$url = new moodle_url('/course/view.php', ['id' => $course->id]);
cli_writeln('');
cli_writeln('Listo.');
cli_writeln("  Curso:            {$url->out(false)}");
cli_writeln("  ID del curso:     {$course->id}   ← úselo en WordPress (Cursos → \"ID del curso en Moodle\")");
cli_writeln('  Finalización:     ' . count($conCompletar) . ' actividades obligatorias + evaluación aprobada');
cli_writeln("  Intensidad:       {$horas} horas");
cli_writeln('Revise los videos y, si no entregó --h5p/--scorm, agregue esas actividades y márquelas en');
cli_writeln('"Finalización del curso" (Más → Finalización del curso).');

// ================================================================ Funciones

/** Crea (una sola vez) el campo personalizado de curso "horas" que lee la constancia. */
function asegurar_campo_horas(testing_data_generator $gen): \core_customfield\field_controller {
    global $DB;
    $id = $DB->get_field('customfield_field', 'id', ['shortname' => 'horas']);
    if ($id) {
        return \core_customfield\field_controller::create((int) $id);
    }
    $handler = \core_course\customfield\course_handler::create();
    $categoria = $DB->get_field('customfield_category', 'id', ['component' => 'core_course', 'area' => 'course'], IGNORE_MULTIPLE)
        ?: $handler->create_category('Educación informal');
    $campo = $gen->get_plugin_generator('core_customfield')->create_field([
        'categoryid' => (int) $categoria,
        'type'       => 'text',
        'shortname'  => 'horas',
        'name'       => 'Intensidad horaria (horas)',
        'configdata' => ['required' => 0, 'uniquevalues' => 0, 'locked' => 1, 'visibility' => 2,
                         'defaultvalue' => '', 'displaysize' => 6, 'maxlength' => 3, 'ispassword' => 0,
                         'link' => '', 'linktarget' => ''],
    ]);
    cli_writeln('· Campo personalizado de curso "horas" creado.');
    return $campo;
}

/** Nombre y resumen de una sección (API nueva de Moodle 4.4+ con respaldo a la clásica). */
function actualizar_seccion(stdClass $course, int $numero, string $nombre, string $resumen): void {
    global $DB;
    $seccion = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $numero], '*', MUST_EXIST);
    $datos = ['name' => $nombre, 'summary' => $resumen, 'summaryformat' => FORMAT_HTML];
    if (class_exists('\core_courseformat\formatactions')) {
        \core_courseformat\formatactions::section($course)->update($seccion, $datos);
    } else {
        course_update_section($course, $seccion, $datos);
    }
}

/** Banco de preguntas de la evaluación final (verdadero/falso) dentro del propio cuestionario. */
function agregar_preguntas(testing_data_generator $gen, stdClass $quiz): void {
    global $DB;
    $qgen = $gen->get_plugin_generator('core_question');
    $categoria = $qgen->create_question_category([
        'contextid' => context_module::instance($quiz->cmid)->id,
        'name'      => 'Evaluación final',
    ]);
    $preguntas = [
        ['La función de ventana ROW_NUMBER() en SQL asigna un número consecutivo a cada fila de una partición.', true],
        ['En un esquema en estrella, la tabla de hechos guarda los atributos descriptivos como el nombre del cliente.', false],
        ['CALCULATE en DAX permite evaluar una expresión cambiando el contexto de filtro.', true],
        ['Un KPI de churn mide el porcentaje de clientes nuevos adquiridos en el periodo.', false],
        ['Power Query sirve para limpiar y transformar datos antes de cargarlos al modelo.', true],
    ];
    $quizrecord = $DB->get_record('quiz', ['id' => $quiz->id], '*', MUST_EXIST);
    foreach ($preguntas as $i => [$texto, $verdadero]) {
        $q = $qgen->create_question('truefalse', 'true', [
            'category'      => $categoria->id,
            'name'          => 'Pregunta ' . ($i + 1),
            'questiontext'  => ['text' => "<p>{$texto}</p>", 'format' => FORMAT_HTML],
            'correctanswer' => $verdadero ? 1 : 0,
        ]);
        quiz_add_quiz_question($q->id, $quizrecord, 0, 2);   // 5 preguntas × 2 puntos = 10
    }
    if (class_exists('\mod_quiz\quiz_settings')) {
        \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
    } else {
        quiz_update_sumgrades($quizrecord);
    }
}
