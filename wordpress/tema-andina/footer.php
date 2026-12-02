<?php
$politica = get_privacy_policy_url();
$terminos = get_page_by_path('terminos-y-condiciones');
$aula = andina_url_aula();
?>
<footer class="footer">
  <div class="wrap footer-grid">
    <div>
      <p class="logo logo-claro"><span>Andina<strong>Digital</strong></span></p>
      <p>Academia Andina Digital (demostración)<br>Medellín, Antioquia, Colombia</p>
    </div>
    <nav aria-label="Legal">
      <h3>Legal</h3>
      <?php if ($politica) : ?><a href="<?php echo esc_url($politica); ?>">Política de Tratamiento de Datos</a><?php endif; ?>
      <?php if ($terminos) : ?><a href="<?php echo esc_url(get_permalink($terminos)); ?>">Términos y condiciones</a><?php endif; ?>
      <?php if ($aula) : ?><a href="<?php echo esc_url(trailingslashit($aula) . 'local/educert/verificar.php'); ?>">Verificar una constancia</a><?php endif; ?>
    </nav>
    <div>
      <h3>Habeas Data</h3>
      <p>Puedes conocer, actualizar, rectificar o suprimir tus datos personales en cualquier momento (Ley 1581 de 2012).
        En esta demostración usa datos ficticios.</p>
    </div>
  </div>
  <p class="wrap footer-legal">Oferta de educación informal conforme al artículo 43 de la Ley 115 de 1994 y al Decreto 1075 de 2015 (art. 2.6.6.8). No conduce a título.</p>
</footer>
<?php wp_footer(); ?>
</body>
</html>
