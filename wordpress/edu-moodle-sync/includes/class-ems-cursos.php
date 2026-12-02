<?php
defined('ABSPATH') || exit;

/**
 * Tipo de contenido "Curso": catálogo SEO-friendly en WordPress, enlazado al curso de Moodle.
 * Shortcode de catálogo: [edu_catalogo area="tecnologia" limite="9"]
 */
final class EMS_Cursos
{
    public const CPT = 'edu_curso';

    private const META = [
        '_ems_moodle_course_id' => ['ID del curso en Moodle', 'number'],
        '_ems_moodle_shortname' => ['…o su nombre corto en Moodle (se usa si no hay ID)', 'text'],
        '_ems_precio_cop'       => ['Precio (COP, IVA incluido; 0 = gratuito)', 'number'],
        '_ems_horas'            => ['Intensidad horaria (horas; educación informal < 160 h)', 'number'],
        '_ems_dias_acceso'      => ['Días de acceso al aula (0 = sin límite)', 'number'],
        '_ems_modalidad'        => ['Modalidad (Virtual / Mixta)', 'text'],
        '_ems_inicio'           => ['Fecha de inicio (AAAA-MM-DD o "Inmediato")', 'text'],
        '_ems_docente'          => ['Docente(s)', 'text'],
    ];

    public static function init(): void
    {
        add_action('init', [self::class, 'registrar']);
        add_action('add_meta_boxes', static fn() => add_meta_box('ems_curso', 'Configuración del curso (Moodle y matrícula)', [self::class, 'metabox'], self::CPT, 'normal', 'high'));
        add_action('save_post_' . self::CPT, [self::class, 'guardar']);
        add_shortcode('edu_catalogo', [self::class, 'shortcodeCatalogo']);
        add_action('wp_head', [self::class, 'jsonLd']);
    }

    public static function registrar(): void
    {
        register_post_type(self::CPT, [
            'label'         => 'Cursos',
            'labels'        => ['name' => 'Cursos', 'singular_name' => 'Curso', 'add_new_item' => 'Añadir curso'],
            'public'        => true,
            'has_archive'   => 'cursos',
            'rewrite'       => ['slug' => 'curso'],
            'menu_icon'     => 'dashicons-welcome-learn-more',
            'supports'      => ['title', 'editor', 'excerpt', 'thumbnail'],
            'show_in_rest'  => true, // editor de bloques (Gutenberg)
        ]);
        register_taxonomy('edu_area', self::CPT, [
            'label' => 'Áreas', 'hierarchical' => true, 'show_in_rest' => true, 'rewrite' => ['slug' => 'area'],
        ]);
        foreach (array_keys(self::META) as $k) {
            register_post_meta(self::CPT, $k, ['single' => true, 'show_in_rest' => true, 'type' => 'string',
                'auth_callback' => static fn() => current_user_can('edit_posts')]);
        }
    }

    public static function metabox(WP_Post $post): void
    {
        wp_nonce_field('ems_curso', 'ems_curso_nonce');
        echo '<table class="form-table">';
        foreach (self::META as $k => [$label, $tipo]) {
            printf('<tr><th><label for="%1$s">%2$s</label></th><td><input type="%3$s" id="%1$s" name="%1$s" value="%4$s" class="regular-text" %5$s></td></tr>',
                esc_attr($k), esc_html($label), esc_attr($tipo), esc_attr(get_post_meta($post->ID, $k, true)), $tipo === 'number' ? 'min="0" step="1"' : '');
        }
        echo '</table><p class="description">Inserte el formulario de matrícula en cualquier página con <code>[edu_matricula curso="' . (int) $post->ID . '"]</code>.</p>';
    }

    public static function guardar(int $postId): void
    {
        if (!isset($_POST['ems_curso_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ems_curso_nonce'])), 'ems_curso')
            || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $postId)) {
            return;
        }
        foreach (self::META as $k => [, $tipo]) {
            if (isset($_POST[$k])) {
                $v = sanitize_text_field(wp_unslash($_POST[$k]));
                update_post_meta($postId, $k, $tipo === 'number' ? (string) absint($v) : $v);
            }
        }
    }

    public static function datos(int $postId): ?array
    {
        $p = get_post($postId);
        if (!$p || $p->post_type !== self::CPT || $p->post_status !== 'publish') {
            return null;
        }
        return [
            'id'        => $postId,
            'titulo'    => get_the_title($p),
            'moodle_id' => (int) get_post_meta($postId, '_ems_moodle_course_id', true),
            'moodle_corto' => (string) get_post_meta($postId, '_ems_moodle_shortname', true),
            'precio'    => (int) get_post_meta($postId, '_ems_precio_cop', true),
            'horas'     => (int) get_post_meta($postId, '_ems_horas', true),
            'modalidad' => (string) get_post_meta($postId, '_ems_modalidad', true) ?: 'Virtual',
            'inicio'    => (string) get_post_meta($postId, '_ems_inicio', true),
            'docente'   => (string) get_post_meta($postId, '_ems_docente', true),
            'url'       => get_permalink($p),
        ];
    }

    /** ¿El curso está enlazado con Moodle (por ID o por nombre corto)? */
    public static function enlazado(?array $c): bool
    {
        return $c !== null && ($c['moodle_id'] > 0 || $c['moodle_corto'] !== '');
    }

    /**
     * ID del curso en Moodle. Si sólo hay nombre corto, lo consulta a Moodle y lo guarda en el curso
     * (permite crear el curso en WordPress antes de que Moodle termine de instalarse).
     */
    public static function resolverMoodleId(int $postId): int
    {
        $id = (int) get_post_meta($postId, '_ems_moodle_course_id', true);
        if ($id > 0) {
            return $id;
        }
        $corto = (string) get_post_meta($postId, '_ems_moodle_shortname', true);
        if ($corto === '') {
            throw new RuntimeException('El curso no tiene ID ni nombre corto de Moodle.');
        }
        $curso = (new EMS_Moodle_Client())->buscarCursoPorCorto($corto);
        if (!$curso) {
            throw new RuntimeException("No existe en Moodle un curso con nombre corto {$corto}.");
        }
        update_post_meta($postId, '_ems_moodle_course_id', (string) $curso['id']);
        return (int) $curso['id'];
    }

    public static function cop(int $v): string
    {
        return '$ ' . number_format($v, 0, ',', '.');
    }

    public static function shortcodeCatalogo($atts): string
    {
        $a = shortcode_atts(['area' => '', 'limite' => 9], $atts);
        $q = new WP_Query([
            'post_type' => self::CPT, 'posts_per_page' => (int) $a['limite'], 'no_found_rows' => true,
            'tax_query' => $a['area'] ? [['taxonomy' => 'edu_area', 'field' => 'slug', 'terms' => sanitize_title($a['area'])]] : [],
        ]);
        ob_start();
        echo '<div class="ems-catalogo">';
        while ($q->have_posts()) {
            $q->the_post();
            $c = self::datos(get_the_ID());
            ?>
            <article class="ems-card">
                <?php if (has_post_thumbnail()) { the_post_thumbnail('medium_large', ['loading' => 'lazy', 'class' => 'ems-card-img']); } ?>
                <div class="ems-card-body">
                    <h3><a href="<?php echo esc_url($c['url']); ?>"><?php echo esc_html($c['titulo']); ?></a></h3>
                    <p><?php echo esc_html(get_the_excerpt()); ?></p>
                    <ul class="ems-meta">
                        <li><?php echo esc_html($c['horas']); ?> horas</li>
                        <li><?php echo esc_html($c['modalidad']); ?></li>
                        <li><strong><?php echo $c['precio'] ? esc_html(self::cop($c['precio'])) : 'Gratuito'; ?></strong></li>
                    </ul>
                    <a class="ems-btn" href="<?php echo esc_url($c['url']); ?>#matricula">Ver curso y matricularme</a>
                </div>
            </article>
            <?php
        }
        echo '</div>';
        wp_reset_postdata();
        return (string) ob_get_clean();
    }

    /** Datos estructurados schema.org/Course para SEO en la ficha del curso. */
    public static function jsonLd(): void
    {
        if (!is_singular(self::CPT)) {
            return;
        }
        $c = self::datos(get_the_ID());
        if (!$c) {
            return;
        }
        $ld = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Course',
            'name'        => $c['titulo'],
            'description' => wp_strip_all_tags(get_the_excerpt()),
            'url'         => $c['url'],
            'inLanguage'  => 'es-CO',
            'provider'    => ['@type' => 'Organization', 'name' => EMS_Ajustes::get('entidad_nombre') ?: get_bloginfo('name'), 'sameAs' => home_url('/')],
            'offers'      => ['@type' => 'Offer', 'category' => $c['precio'] ? 'Paid' : 'Free', 'price' => $c['precio'], 'priceCurrency' => 'COP'],
            'hasCourseInstance' => ['@type' => 'CourseInstance', 'courseMode' => 'Online', 'courseWorkload' => 'PT' . $c['horas'] . 'H'],
        ];
        echo '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
    }
}
