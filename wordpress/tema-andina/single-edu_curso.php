<?php
/** Ficha de un curso: descripción, datos clave y formulario de matrícula. */
get_header();
while (have_posts()) :
    the_post();
    $c = class_exists('EMS_Cursos') ? EMS_Cursos::datos(get_the_ID()) : null;
    ?>
<main id="contenido" class="contenido-pagina">
  <div class="wrap ficha-curso">
    <article>
      <p class="chip" style="background:var(--azul-50);color:var(--azul)">Curso virtual</p>
      <h1><?php the_title(); ?></h1>
      <?php if ($c) : ?>
        <ul class="meta">
          <li><?php echo (int) $c['horas']; ?> horas</li>
          <li><?php echo esc_html($c['modalidad']); ?></li>
          <?php if ($c['inicio']) : ?><li>Inicio: <?php echo esc_html($c['inicio']); ?></li><?php endif; ?>
          <?php if ($c['docente']) : ?><li>Docente: <?php echo esc_html($c['docente']); ?></li><?php endif; ?>
          <li><?php echo $c['precio'] ? esc_html(EMS_Cursos::cop($c['precio'])) : 'Gratuito'; ?></li>
        </ul>
      <?php endif; ?>
      <div class="entrada"><?php the_content(); ?></div>
    </article>
    <aside><?php echo do_shortcode('[edu_matricula curso="' . (int) get_the_ID() . '"]'); ?></aside>
  </div>
</main>
<?php
endwhile;
get_footer();
