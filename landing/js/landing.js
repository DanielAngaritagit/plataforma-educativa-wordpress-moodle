/* Landing: menú móvil, catálogo filtrable y formulario (versión estática de demostración).
   En WordPress el catálogo lo genera [edu_catalogo] y el formulario [edu_matricula]. */
(function () {
  'use strict';

  // ---------------- Menú móvil ----------------
  const btn = document.querySelector('.menu-btn');
  const nav = document.getElementById('nav');
  const cerrar = () => { nav.classList.remove('abierto'); btn.setAttribute('aria-expanded', 'false'); };
  btn.addEventListener('click', () => {
    const abierto = nav.classList.toggle('abierto');
    btn.setAttribute('aria-expanded', String(abierto));
  });
  nav.addEventListener('click', (e) => { if (e.target.closest('a')) cerrar(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') cerrar(); });

  // ---------------- Catálogo ----------------
  const cop = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });
  const CURSOS = [
    { id: 101, area: 'datos', t: 'Analítica de Datos con Power BI y SQL', d: 'Modela, calcula con DAX y construye tableros ejecutivos.', h: 48, precio: 450000, icono: '📊', color: '#0b5c8c', nivel: 'Intermedio' },
    { id: 102, area: 'datos', t: 'Excel Avanzado para Empresas', d: 'Tablas dinámicas, Power Query y automatización.', h: 32, precio: 290000, icono: '📈', color: '#1d7a5a', nivel: 'Básico' },
    { id: 103, area: 'marketing', t: 'Marketing Digital y Pauta en Redes', d: 'Estrategia, Meta Ads, Google Ads y medición.', h: 40, precio: 390000, icono: '📣', color: '#b8590a', nivel: 'Básico' },
    { id: 104, area: 'tecnologia', t: 'Desarrollo Web con JavaScript', d: 'HTML, CSS, JS moderno y consumo de APIs.', h: 60, precio: 520000, icono: '💻', color: '#3a3f8f', nivel: 'Básico' },
    { id: 105, area: 'tecnologia', t: 'Ciberseguridad para PYMES', d: 'Riesgos, buenas prácticas y respuesta a incidentes.', h: 24, precio: 260000, icono: '🛡️', color: '#0a2a40', nivel: 'Básico' },
    { id: 106, area: 'empresa', t: 'Facturación Electrónica y Nómina DIAN', d: 'Requisitos, validación previa y errores frecuentes.', h: 20, precio: 0, icono: '🧾', color: '#6b4a8f', nivel: 'Básico' },
  ];
  const AREAS = { datos: 'Datos', marketing: 'Marketing', tecnologia: 'Tecnología', empresa: 'Empresa' };
  const grid = document.getElementById('gridCursos');
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  function pintar(area) {
    const lista = CURSOS.filter((c) => area === 'todos' || c.area === area);
    grid.innerHTML = lista.map((c) => `
      <article class="curso">
        <div class="curso-top" style="background:linear-gradient(135deg, ${c.color}, ${c.color}cc)">
          <span class="tag">${esc(AREAS[c.area])}</span><span aria-hidden="true">${c.icono}</span>
        </div>
        <div class="curso-body">
          <h3>${esc(c.t)}</h3>
          <p>${esc(c.d)}</p>
          <ul class="curso-meta"><li>${c.h} horas</li><li>Virtual</li><li>${esc(c.nivel)}</li></ul>
          <div class="curso-pie">
            <span class="precio">${c.precio ? cop.format(c.precio) : 'Gratis'}<small>${c.precio ? 'IVA incluido' : 'Cupos limitados'}</small></span>
            <a class="btn btn-cta btn-sm" href="#matricula" data-curso="${c.id}">Matricularme</a>
          </div>
        </div>
      </article>`).join('');
  }
  document.querySelectorAll('.filtro').forEach((b) => b.addEventListener('click', () => {
    document.querySelectorAll('.filtro').forEach((x) => { x.classList.toggle('activo', x === b); x.setAttribute('aria-pressed', String(x === b)); });
    pintar(b.dataset.area);
  }));
  pintar('todos');

  // ---------------- Formulario ----------------
  const form = document.getElementById('formMatricula');
  const selCurso = document.getElementById('f-curso');
  selCurso.innerHTML = CURSOS.map((c) => `<option value="${c.id}">${esc(c.t)} — ${c.precio ? cop.format(c.precio) : 'Gratis'}</option>`).join('');
  grid.addEventListener('click', (e) => { const a = e.target.closest('[data-curso]'); if (a) selCurso.value = a.dataset.curso; });

  const nac = document.getElementById('f-nac');
  const bloque = document.getElementById('bloqueAcudiente');
  const tipo = document.getElementById('f-tipo');
  const hoyCO = () => new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Bogota' }).format(new Date());
  nac.max = hoyCO();
  function edad(iso) {
    if (!iso) return null;
    const [y, m, d] = iso.split('-').map(Number), [hy, hm, hd] = hoyCO().split('-').map(Number);
    return hy - y - ((hm < m || (hm === m && hd < d)) ? 1 : 0);
  }
  nac.addEventListener('change', () => {
    const e = edad(nac.value), menor = e !== null && e < 18;
    bloque.hidden = !menor;
    bloque.querySelectorAll('input').forEach((i) => (i.required = menor));
    if (menor && tipo.value === 'CC') tipo.value = 'TI';
  });

  const msg = document.getElementById('formMsg');
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    form.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
    msg.className = 'form-msg full';
    if (!form.checkValidity()) {
      const inv = [...form.querySelectorAll(':invalid')];
      inv.forEach((el) => el.setAttribute('aria-invalid', 'true'));
      msg.textContent = 'Revisa los campos marcados.';
      msg.classList.add('err');
      inv[0].focus();
      return;
    }
    const b = form.querySelector('[type=submit]');
    b.disabled = true; b.textContent = 'Redirigiendo a la pasarela…';
    // Demostración: en WordPress el envío va a admin-post.php y redirige a Wompi.
    setTimeout(() => {
      b.disabled = false; b.textContent = 'Continuar al pago seguro';
      msg.textContent = 'Demostración: en el sitio real aquí se abriría el pago seguro de Wompi.';
      msg.classList.add('ok');
    }, 900);
  });
})();
