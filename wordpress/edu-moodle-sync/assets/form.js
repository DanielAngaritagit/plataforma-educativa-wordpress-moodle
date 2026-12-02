/* Formulario de matrícula: muestra el bloque del representante legal si el estudiante es menor de 18 años
   (edad calculada con la fecha de Colombia) y da retroalimentación de validación accesible. */
(function () {
  'use strict';
  const form = document.querySelector('.ems-form');
  if (!form) return;

  const nac = form.querySelector('[name="fecha_nacimiento"]');
  const bloque = document.getElementById('ems-acudiente');
  const camposAcudiente = bloque.querySelectorAll('input:not([type=checkbox]), select');
  const chkMenor = bloque.querySelector('[name="autoriza_menor"]');
  const tipoDoc = form.querySelector('[name="tipo_doc"]');

  const hoyCO = () => new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Bogota' }).format(new Date());
  function edad(iso) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(iso)) return null;
    const [y, m, d] = iso.split('-').map(Number), [hy, hm, hd] = hoyCO().split('-').map(Number);
    return hy - y - ((hm < m || (hm === m && hd < d)) ? 1 : 0);
  }

  function actualizarMenor() {
    const e = edad(nac.value);
    const menor = e !== null && e >= 0 && e < 18;
    bloque.hidden = !menor;
    camposAcudiente.forEach((c) => (c.required = menor));
    chkMenor.required = menor;
    if (menor && tipoDoc.value === 'CC') tipoDoc.value = 'TI';
  }
  nac.addEventListener('change', actualizarMenor);
  actualizarMenor();

  form.addEventListener('submit', (ev) => {
    form.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
    if (!form.checkValidity()) {
      ev.preventDefault();
      const invalidos = [...form.querySelectorAll(':invalid')];
      invalidos.forEach((el) => el.setAttribute('aria-invalid', 'true'));
      invalidos[0].focus();
      invalidos[0].reportValidity();
      return;
    }
    const btn = form.querySelector('[type=submit]');
    btn.disabled = true;
    btn.dataset.texto = btn.textContent;
    btn.textContent = 'Procesando…';
  });

  // Si el usuario vuelve con el botón "atrás" desde la pasarela, reactivar el botón
  window.addEventListener('pageshow', () => {
    const btn = form.querySelector('[type=submit]');
    if (btn.dataset.texto) { btn.disabled = false; btn.textContent = btn.dataset.texto; }
  });

  document.getElementById('ems-errores')?.focus();
})();
