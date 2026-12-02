# Plataforma educativa WordPress + Moodle (Colombia)

Sitio de captación en WordPress con pago en línea que matricula automáticamente en Moodle, y constancias en PDF con QR verificable.

```
plataforma-edu-co/
├── index.html                      portada de la demo de portafolio (GitHub Pages)
├── docs/arquitectura.md            diagramas de flujo de datos y secuencia, endpoints, configuración, normativa
├── landing/                        maquetado HTML/CSS/JS de la landing (http://localhost/plataforma-edu-co/landing/)
├── wordpress/edu-moodle-sync/      plugin de WordPress
│   ├── edu-moodle-sync.php
│   ├── includes/
│   │   ├── class-ems-moodle-client.php   core_user_create_users, enrol_manual_enrol_users, …
│   │   ├── class-ems-matriculas.php      estados, idempotencia, reintentos, purga
│   │   ├── class-ems-formulario.php      [edu_matricula] + consentimiento Ley 1581 + menores
│   │   ├── class-ems-wompi.php           checkout con firma de integridad + webhook verificado
│   │   ├── class-ems-woocommerce.php     alternativa: vender el curso como producto WooCommerce
│   │   ├── class-ems-cursos.php          CPT "Curso", [edu_catalogo], JSON-LD Course (SEO)
│   │   ├── class-ems-privacidad.php      exportar / suprimir datos (derechos del titular)
│   │   └── class-ems-admin.php           listado de matrículas, reintento, ajustes, probar conexión
│   └── assets/                           form.css, form.js
└── moodle/
    ├── local_educert/              plugin de Moodle: constancia PDF (TCPDF) + QR + verificación pública
    │   ├── plantilla/certificado.html    plantilla HTML/CSS editable de la constancia
    │   └── cli/crear_curso_plantilla.php crea un curso modelo con finalización lista para la constancia
    └── vista-previa/certificado.html     la misma constancia en HTML/CSS para revisar el diseño o imprimir
```

## Demo en vivo en Render (gratis)

`render.yaml` + `deploy/` levantan **Moodle** (con Neon) y **WordPress** (con TiDB Cloud) en Render, instalados y
conectados solos, en modo demostración: pago simulado y contraseña del aula en pantalla.
Paso a paso en [docs/DESPLIEGUE_RENDER.md](docs/DESPLIEGUE_RENDER.md).

El tema de WordPress está en `wordpress/tema-andina/`: la landing convertida en tema, con el catálogo y el formulario reales
del plugin.

## Instalación rápida

1. **WordPress**: copiar `wordpress/edu-moodle-sync` a `wp-content/plugins/`, activarlo y definir los secretos en `wp-config.php`:
   ```php
   define('EMS_MOODLE_URL', 'https://aula.midominio.edu.co');
   define('EMS_MOODLE_TOKEN', '…');
   define('EMS_WOMPI_PUBLIC_KEY', 'pub_test_…');      // pub_prod_… en producción
   define('EMS_WOMPI_INTEGRITY', 'test_integrity_…');
   define('EMS_WOMPI_EVENTS_SECRET', 'test_events_…');
   ```
   Completar **Matrículas → Ajustes** (razón social, NIT, URLs de política y términos) y pulsar *Probar conexión con Moodle*.
2. **Wompi**: en el panel → Desarrolladores, URL de eventos = `https://tu-sitio/wp-json/edu/v1/wompi`.
3. **Cursos**: crear cada curso en *Cursos → Añadir* con el ID de Moodle, precio (COP, IVA incluido), horas y días de acceso.
   Poner `[edu_matricula]` en la ficha del curso y `[edu_catalogo]` en la página de cursos.
4. **Moodle**: seguir la sección 5 de [docs/arquitectura.md](docs/arquitectura.md) y copiar `moodle/local_educert` a `{moodle}/local/educert`.
   Para crear un curso modelo con la estructura completa, desde la raíz de Moodle:
   ```bash
   php local/educert/cli/crear_curso_plantilla.php --nombre="Analítica de Datos con Power BI y SQL" --corto=ANALITICA-01 \
       --horas=48 --h5p=/ruta/actividad.h5p --scorm=/ruta/leccion.zip
   ```
   Crea 6 módulos con lecciones en video (Vimeo), actividad H5P y paquete SCORM (si se entregan los archivos), dos tareas
   con entrega de archivos y una evaluación final con 5 preguntas y nota mínima de 7/10. También deja configurada la
   finalización del curso (todas las actividades + evaluación aprobada), que es lo que dispara la constancia. Al terminar
   imprime el ID del curso para registrarlo en WordPress.
5. **Landing**: el HTML de `landing/` sirve como maqueta y como base para el tema o para patrones de bloques de Gutenberg;
   el formulario estático se reemplaza por `[edu_matricula curso="ID"]` y el catálogo por `[edu_catalogo]`.

## Decisiones importantes

- **La matrícula sólo se activa por el webhook verificado** (checksum + monto + moneda), nunca por la URL de retorno.
- **Idempotencia**: referencia única y cambios de estado condicionados; un webhook repetido no matricula dos veces.
- **La contraseña nunca pasa por WordPress**: Moodle la genera (`createpassword=1`) y la envía.
- **"Constancia de asistencia", no "certificado"**: los cursos de educación informal sólo pueden expedir constancia de asistencia
  (Decreto 1075 de 2015, art. 2.6.6.8). Ver la tabla normativa en la documentación.

## Demo de portafolio

`index.html` (raíz) es la portada de la demo estática para GitHub Pages: enlaza la landing, la vista previa de la
constancia y la arquitectura. En esa demo el formulario no procesa pagos ni matrículas.

**Contenido ficticio.** La marca "Academia Andina Digital", los docentes, las cifras (+4.800 estudiantes, 4,8/5) y los
testimonios son inventados, y la landing y la portada lo avisan. La constancia de ejemplo lleva la marca de agua "MUESTRA".
Para un sitio real, reemplácelos por datos reales y quite los avisos: testimonios o cifras inventados en un sitio real
constituyen publicidad engañosa (Ley 1480 de 2011).

## Qué se verificó y qué no

- PHP 8.5 `php -l` sin errores en ambos plugins; JS validado con `node --check`.
- Verificación de firma del webhook Wompi probada de forma aislada (acepta la firma correcta, rechaza un monto alterado) y
  codificación de parámetros para Moodle (`users[0][username]=…`).
- Landing y vista previa de la constancia revisadas en Chrome (escritorio y 375 px).
- **No probado contra instancias reales** de WordPress, Moodle ni Wompi (sandbox). Tampoco se ejecutó el script del
  curso plantilla: usa los generadores de datos de Moodle (los mismos de la herramienta "Crear curso de prueba") y
  APIs de las versiones 4.4 y posteriores, pero puede necesitar ajustes según la versión instalada. Tampoco se renderizó el PDF de TCPDF del plugin
  Moodle: el diseño se validó con la vista previa HTML, pero las coordenadas del QR, del logo y de la firma en
  `classes/certificado.php` pueden requerir ajuste fino tras la primera emisión real.
