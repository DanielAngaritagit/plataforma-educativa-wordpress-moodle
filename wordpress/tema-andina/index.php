<?php
/** Plantilla general (páginas, entradas y archivos). */
get_header();
?>
<main id="contenido" class="contenido-pagina">
  <div class="wrap">
    <?php if (have_posts()) : ?>
      <?php while (have_posts()) : the_post(); ?>
        <article <?php post_class('entrada'); ?>>
          <?php if (is_singular()) : ?>
            <h1><?php the_title(); ?></h1>
            <?php the_content(); ?>
          <?php else : ?>
            <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
            <?php the_excerpt(); ?>
          <?php endif; ?>
        </article>
      <?php endwhile; ?>
      <?php the_posts_pagination(); ?>
    <?php else : ?>
      <h1>No encontramos lo que buscas</h1>
      <p><a href="<?php echo esc_url(home_url('/')); ?>">Volver al inicio</a></p>
    <?php endif; ?>
  </div>
</main>
<?php
get_footer();
