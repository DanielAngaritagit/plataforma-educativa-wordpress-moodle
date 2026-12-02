<?php
// Contenido de demostración (idempotente): curso enlazado a Moodle, páginas legales y ajustes del plugin.
// Se ejecuta con: wp eval-file contenido.php

// ---------------------------------------------------------------- Curso
$curso = get_page_by_path('analitica-de-datos-power-bi-sql', OBJECT, 'edu_curso');
if (!$curso) {
    $id = wp_insert_post([
        'post_type'    => 'edu_curso',
        'post_status'  => 'publish',
        'post_title'   => 'Analítica de Datos con Power BI y SQL',
        'post_name'    => 'analitica-de-datos-power-bi-sql',
        'post_excerpt' => 'Modela, calcula con DAX y construye tableros ejecutivos con datos de ventas colombianas.',
        'post_content' => '<p>Aprende a convertir datos de ventas en decisiones: limpieza con Power Query, consultas SQL, '
            . 'modelado dimensional, DAX y tableros ejecutivos. Incluye videos, talleres prácticos y una evaluación final.</p>'
            . '<p>Al completar el 100 % del curso y aprobar la evaluación recibes una <strong>constancia de asistencia</strong> '
            . 'en PDF con código QR verificable.</p>',
    ], true);
    if (is_wp_error($id)) {
        WP_CLI::warning('No se pudo crear el curso: ' . $id->get_error_message());
    } else {
        foreach ([
            '_ems_moodle_shortname' => 'ANALITICA-01',   // el ID se resuelve en Moodle al matricular
            '_ems_precio_cop'       => '450000',
            '_ems_horas'            => '48',
            '_ems_dias_acceso'      => '90',
            '_ems_modalidad'        => 'Virtual',
            '_ems_inicio'           => 'Inmediato',
            '_ems_docente'          => 'Laura Martínez',
        ] as $k => $v) {
            update_post_meta($id, $k, $v);
        }
        wp_set_object_terms($id, 'Datos', 'edu_area');
        WP_CLI::log('Curso de demostración creado.');
    }
}

// ---------------------------------------------------------------- Páginas legales
$paginas = [
    'politica-de-tratamiento-de-datos' => ['Política de Tratamiento de Datos',
        '<p><em>Texto de demostración.</em> Academia Andina Digital trata los datos personales de estudiantes y acudientes '
        . 'para gestionar la matrícula, el acceso al aula virtual, el seguimiento académico y la expedición de la constancia, '
        . 'conforme a la Ley 1581 de 2012 y el Decreto 1377 de 2013. Los titulares pueden conocer, actualizar, rectificar y '
        . 'suprimir sus datos y revocar la autorización. Para menores de edad, la autorización la otorga su representante legal.</p>'],
    'terminos-y-condiciones' => ['Términos y condiciones',
        '<p><em>Texto de demostración.</em> Los cursos son de educación informal (Decreto 1075 de 2015, art. 2.6.6.8) y dan '
        . 'lugar a una constancia de asistencia. Derecho de retracto: 5 días hábiles desde la compra si no se ha iniciado el curso '
        . '(Ley 1480 de 2011, art. 47). En esta demostración no se realizan cobros.</p>'],
];
$ids = [];
foreach ($paginas as $slug => [$titulo, $texto]) {
    $p = get_page_by_path($slug);
    $ids[$slug] = $p ? $p->ID : wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $titulo,
        'post_name' => $slug, 'post_content' => $texto]);
}
update_option('wp_page_for_privacy_policy', (int) $ids['politica-de-tratamiento-de-datos']);

// ---------------------------------------------------------------- Ajustes del plugin
$aj = get_option('ems_ajustes', []);
update_option('ems_ajustes', array_merge($aj, [
    'entidad_nombre'     => 'Academia Andina Digital (demostración)',
    'entidad_nit'        => '000.000.000-0',
    'correo_datos'       => 'datos@example.com',
    'url_politica_datos' => get_permalink($ids['politica-de-tratamiento-de-datos']),
    'url_terminos'       => get_permalink($ids['terminos-y-condiciones']),
    'moodle_rol_id'      => 5,
    'dias_purga'         => 30,
]));

// Portada estática con front-page.php; sin la entrada y página de ejemplo de WordPress
foreach (['hello-world' => 'post', 'sample-page' => 'page'] as $slug => $tipo) {
    $p = get_page_by_path($slug, OBJECT, $tipo);
    if ($p) {
        wp_delete_post($p->ID, true);
    }
}
WP_CLI::success('Contenido de demostración listo.');
