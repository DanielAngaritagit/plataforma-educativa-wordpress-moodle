<!doctype html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#contenido">Saltar al contenido</a>
<div class="aviso-demo" role="note">
  <strong>Sitio de demostración.</strong> La marca, los docentes, las cifras y los testimonios son ficticios;
  el pago se simula y no se cobra nada.
</div>

<header class="header" id="inicio">
  <div class="wrap header-in">
    <a href="<?php echo esc_url(home_url('/')); ?>" class="logo" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>, inicio">
      <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3 2 10l14 7 11-5.5V20h3v-10z" fill="currentColor"/><path d="M7 15v6c0 2.5 4 5 9 5s9-2.5 9-5v-6l-9 4.5z" fill="currentColor" opacity=".6"/></svg>
      <span>Andina<strong>Digital</strong></span>
    </a>
    <button class="menu-btn" aria-expanded="false" aria-controls="nav" aria-label="Abrir menú">
      <span></span><span></span><span></span>
    </button>
    <nav id="nav" class="nav" aria-label="Principal">
      <?php foreach (andina_enlaces() as $url => $texto) : ?>
        <a href="<?php echo esc_url($url); ?>"><?php echo esc_html($texto); ?></a>
      <?php endforeach; ?>
      <?php if ($aula = andina_url_aula()) : ?>
        <a href="<?php echo esc_url($aula); ?>" class="nav-aula">Aula virtual</a>
      <?php endif; ?>
      <a href="<?php echo esc_url((is_front_page() ? '' : home_url('/')) . '#matricula'); ?>" class="btn btn-cta btn-sm">Matricúlate</a>
    </nav>
  </div>
</header>
