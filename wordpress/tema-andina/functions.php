<?php
defined('ABSPATH') || exit;

add_action('after_setup_theme', static function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    register_nav_menus(['principal' => 'Menú principal']);
});

add_action('wp_enqueue_scripts', static function () {
    $v = wp_get_theme()->get('Version');
    wp_enqueue_style('andina-fuentes', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap', [], null);
    wp_enqueue_style('andina-landing', get_template_directory_uri() . '/assets/landing.css', [], $v);
    wp_enqueue_style('andina-tema', get_stylesheet_uri(), ['andina-landing'], $v);
    // El formulario y el catálogo del plugin se ven en toda la landing
    wp_enqueue_style('ems-form');
    wp_enqueue_script('andina-tema', get_template_directory_uri() . '/js/tema.js', [], $v, ['strategy' => 'defer']);
});

add_action('wp_head', static function () {
    echo '<meta name="theme-color" content="#0b5c8c">' . "\n";
    if (is_front_page()) {
        echo '<meta name="description" content="' . esc_attr(get_bloginfo('description') ?: 'Cursos virtuales con constancia verificable por código QR.') . '">' . "\n";
    }
});

/** Enlaces del menú: anclas de la portada (funcionan también desde otras páginas). */
function andina_enlaces(): array
{
    $base = is_front_page() ? '' : home_url('/');
    return [
        $base . '#cursos'      => 'Cursos',
        $base . '#malla'       => 'Malla curricular',
        $base . '#docentes'    => 'Docentes',
        $base . '#testimonios' => 'Testimonios',
        $base . '#preguntas'   => 'Preguntas',
    ];
}

/** URL del aula virtual (la misma que usa el plugin para matricular). */
function andina_url_aula(): string
{
    return class_exists('EMS_Ajustes') ? (string) EMS_Ajustes::get('moodle_url') : '';
}
