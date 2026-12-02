<?php
/**
 * Portada (landing). Las secciones estáticas vienen del maquetado en landing/index.html;
 * el catálogo y la matrícula son los shortcodes reales del plugin EDU Moodle Sync.
 */
get_header();
$primer_curso = get_posts(['post_type' => 'edu_curso', 'numberposts' => 1, 'post_status' => 'publish', 'fields' => 'ids']);
?>
<main id="contenido">
  <section class="hero">
    <div class="wrap hero-grid">
      <div class="hero-txt">
        <p class="chip">Inscripciones abiertas · Inicio inmediato</p>
        <h1>Aprende habilidades digitales que <span>las empresas en Colombia</span> están buscando</h1>
        <p class="lead">Cursos 100&nbsp;% virtuales con docentes del sector, práctica con casos reales y constancia con código QR verificable al terminar.</p>
        <div class="hero-ctas">
          <a href="#cursos" class="btn btn-cta">Ver cursos</a>
          <a href="#como-funciona" class="btn btn-ghost">¿Cómo funciona?</a>
        </div>
        <ul class="hero-pagos" aria-label="Medios de pago">
          <li>PSE</li><li>Tarjeta</li><li>Nequi</li><li>Bancolombia</li><li>Efectivo</li>
        </ul>
      </div>
      <div class="hero-card" aria-hidden="true">
        <div class="mock-top"><span></span><span></span><span></span></div>
        <div class="mock-body">
          <p class="mock-t">Tu progreso</p>
          <div class="mock-bar"><i style="width:78%"></i></div>
          <ul class="mock-list">
            <li class="ok">Módulo 1 · Fundamentos</li>
            <li class="ok">Módulo 2 · Modelado de datos</li>
            <li class="ok">Módulo 3 · DAX esencial</li>
            <li class="now">Módulo 4 · Tablero ejecutivo</li>
            <li>Evaluación final</li>
          </ul>
          <div class="mock-cert"><b>Constancia</b><small>Se genera al completar el 100&nbsp;%</small></div>
        </div>
      </div>
    </div>
    <div class="wrap stats">
      <div><strong>+4.800</strong><span>estudiantes</span></div>
      <div><strong>4,8/5</strong><span>satisfacción</span></div>
      <div><strong>24/7</strong><span>acceso al aula</span></div>
      <div><strong>32</strong><span>departamentos</span></div>
    </div>
  </section>

  <section class="sec" id="cursos" aria-labelledby="t-cursos">
    <div class="wrap">
      <header class="sec-head">
        <h2 id="t-cursos">Catálogo de cursos</h2>
        <p>Todos incluyen aula virtual, evaluaciones y constancia con código QR verificable.</p>
      </header>
      <?php echo do_shortcode('[edu_catalogo limite="9"]'); ?>
    </div>
  </section>

  <section class="sec sec-alt" id="como-funciona" aria-labelledby="t-como">
    <div class="wrap">
      <header class="sec-head"><h2 id="t-como">De la matrícula a tu constancia en 4 pasos</h2></header>
      <ol class="pasos">
        <li><b>1</b><h3>Regístrate</h3><p>Diligencia el formulario en 2 minutos. Si eres menor de edad, tu acudiente autoriza.</p></li>
        <li><b>2</b><h3>Paga seguro</h3><p>PSE, tarjeta, Nequi o efectivo con Wompi. No guardamos datos de tu tarjeta.</p></li>
        <li><b>3</b><h3>Entra al aula</h3><p>Recibes tu usuario de inmediato en el correo. Videos, lecturas y quices a tu ritmo.</p></li>
        <li><b>4</b><h3>Obtén tu constancia</h3><p>Al completar el 100&nbsp;% y aprobar, descargas tu PDF con código QR verificable.</p></li>
      </ol>
    </div>
  </section>

  <section class="sec" id="malla" aria-labelledby="t-malla">
    <div class="wrap malla-grid">
      <header class="sec-head izq">
        <h2 id="t-malla">Malla curricular</h2>
        <p>Ejemplo: <strong>Analítica de Datos con Power BI y SQL</strong> · 48 horas · 6 módulos.</p>
        <p class="nota">Cada módulo cierra con un quiz; la evaluación final exige 70&nbsp;% para aprobar.</p>
      </header>
      <div class="acordeon">
        <details open><summary>Módulo 1 · Fundamentos de datos <span>6 h</span></summary><p>Tipos de datos, calidad, limpieza en Power Query y buenas prácticas de modelado.</p></details>
        <details><summary>Módulo 2 · SQL para análisis <span>10 h</span></summary><p>SELECT, JOIN, agregaciones, funciones de ventana y vistas en SQL Server.</p></details>
        <details><summary>Módulo 3 · Modelado dimensional <span>8 h</span></summary><p>Hechos y dimensiones, esquema en estrella, relaciones y cardinalidad.</p></details>
        <details><summary>Módulo 4 · DAX esencial <span>10 h</span></summary><p>Medidas vs. columnas, CALCULATE, inteligencia de tiempo y KPIs.</p></details>
        <details><summary>Módulo 5 · Tableros ejecutivos <span>8 h</span></summary><p>Diseño visual, narrativa con datos, accesibilidad y publicación.</p></details>
        <details><summary>Módulo 6 · Proyecto integrador <span>6 h</span></summary><p>Tablero de ventas con datos colombianos (COP, IVA, departamentos) revisado por el docente.</p></details>
      </div>
    </div>
  </section>

  <section class="sec sec-alt" id="docentes" aria-labelledby="t-docentes">
    <div class="wrap">
      <header class="sec-head"><h2 id="t-docentes">Aprende con quienes lo hacen a diario</h2></header>
      <div class="grid-docentes">
        <article class="docente"><div class="avatar" aria-hidden="true">LM</div><h3>Laura Martínez</h3><p class="rol">Analista BI · 9 años en retail</p><p>Magíster en Analítica. Ha implementado tableros para cadenas con presencia en 20 ciudades.</p></article>
        <article class="docente"><div class="avatar a2" aria-hidden="true">JC</div><h3>Juan Camilo Restrepo</h3><p class="rol">Growth Marketer</p><p>Ha gestionado pauta para e-commerce colombianos con inversiones superiores a $ 2.000 millones.</p></article>
        <article class="docente"><div class="avatar a3" aria-hidden="true">DP</div><h3>Diana Patiño</h3><p class="rol">Ingeniera de software</p><p>Líder técnica en fintech. Especialista en desarrollo web, APIs y seguridad.</p></article>
      </div>
    </div>
  </section>

  <section class="sec" id="testimonios" aria-labelledby="t-testi">
    <div class="wrap">
      <header class="sec-head"><h2 id="t-testi">Lo que dicen nuestros estudiantes</h2></header>
      <div class="carrusel" tabindex="0" aria-label="Testimonios, desplace horizontalmente">
        <figure class="testi"><blockquote>“En tres semanas armé el tablero de ventas que mi jefe pedía hace meses. Lo mejor: los ejemplos con datos de Colombia.”</blockquote><figcaption><b>Andrea G.</b> · Cali · Power BI</figcaption></figure>
        <figure class="testi"><blockquote>“Pagué por PSE y a los 5 minutos ya tenía acceso al aula. El soporte responde rápido por WhatsApp.”</blockquote><figcaption><b>Sebastián R.</b> · Bucaramanga · Marketing</figcaption></figure>
        <figure class="testi"><blockquote>“Mi hija tomó el curso de programación. Me gustó que me pidieran autorización como mamá y que todo fuera claro.”</blockquote><figcaption><b>Claudia P.</b> · Bogotá · acudiente</figcaption></figure>
        <figure class="testi"><blockquote>“La constancia con QR la validaron en mi trabajo en segundos. Muy profesional.”</blockquote><figcaption><b>Felipe M.</b> · Barranquilla · Excel</figcaption></figure>
      </div>
    </div>
  </section>

  <section class="sec sec-alt" id="preguntas" aria-labelledby="t-faq">
    <div class="wrap faq">
      <header class="sec-head"><h2 id="t-faq">Preguntas frecuentes</h2></header>
      <div class="acordeon">
        <details><summary>¿Qué recibo al terminar?</summary><p>Una <strong>constancia de asistencia</strong> en PDF con código QR verificable. Nuestros cursos son de <strong>educación informal</strong> (Decreto 1075 de 2015, art. 2.6.6.8): fortalecen tu perfil y tu hoja de vida, pero no conducen a un título ni a un certificado de aptitud ocupacional.</p></details>
        <details><summary>¿Cuándo tengo acceso al aula?</summary><p>Apenas se aprueba el pago (tarjeta y PSE: en minutos; efectivo: cuando el corresponsal confirme). Recibirás un correo con tu usuario y contraseña.</p></details>
        <details><summary>¿Pueden inscribirse menores de edad?</summary><p>Sí. El formulario solicita los datos y la autorización del padre, madre o representante legal, conforme a la Ley 1581 de 2012.</p></details>
        <details><summary>¿Puedo pedir la devolución?</summary><p>Tienes derecho de retracto dentro de los 5 días hábiles siguientes a la compra (Ley 1480 de 2011, art. 47), siempre que aún no hayas iniciado el curso.</p></details>
        <details><summary>¿Emiten factura electrónica?</summary><p>Sí, la factura electrónica DIAN llega a tu correo tras el pago.</p></details>
      </div>
    </div>
  </section>

  <section class="sec" id="matricula-seccion" aria-label="Matrícula">
    <div class="wrap">
      <?php
      if ($primer_curso) {
          echo do_shortcode('[edu_matricula curso="' . (int) $primer_curso[0] . '"]');
      } else {
          echo '<p class="sec-head">Pronto abriremos inscripciones.</p>';
      }
      ?>
    </div>
  </section>
</main>
<?php
get_footer();
