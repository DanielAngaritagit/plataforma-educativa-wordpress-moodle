# Arquitectura de la integración WordPress ↔ Moodle

## 1. Vista general

```mermaid
flowchart LR
    subgraph Visitante
        B[Navegador / móvil]
    end
    subgraph WP["WordPress (captación · SEO · pagos)"]
        L["Landing + catálogo<br/>CPT edu_curso + shortcode edu_catalogo"]
        F["Formulario edu_matricula<br/>consentimiento Ley 1581"]
        T[(wp_ems_matriculas)]
        H["REST /wp-json/edu/v1/wompi"]
        C[WP-Cron<br/>reintentos y purga]
    end
    subgraph Pago["Pasarela"]
        W[Wompi Web Checkout<br/>PSE · tarjeta · Nequi · efectivo]
    end
    subgraph LMS["Moodle (aula virtual)"]
        R["REST Web Services<br/>/webservice/rest/server.php"]
        A[Cursos: H5P · SCORM · Vimeo<br/>quices · tareas]
        CC[Finalización del curso]
        P[local_educert<br/>PDF + QR]
        V["verificar.php (pública)"]
    end

    B --> L --> F
    F -- "1. guarda pendiente_pago" --> T
    F -- "2. redirige con firma de integridad" --> W
    W -- "3. evento transaction.updated (checksum)" --> H
    H -- "4. pagado → procesando" --> T
    H -- "5. core_user_get_users_by_field<br/>core_user_create_users<br/>enrol_manual_enrol_users" --> R
    R --> A
    C -. "reintento con espera creciente" .-> R
    A --> CC -- "evento course_completed" --> P
    P -- "correo + notificación" --> B
    B -- "escanea QR" --> V
```

## 2. Secuencia de matrícula con pago

```mermaid
sequenceDiagram
    autonumber
    actor E as Estudiante
    participant WP as WordPress (plugin EMS)
    participant WO as Wompi
    participant M as Moodle REST
    E->>WP: Envía formulario (nonce, honeypot, límite por IP)
    WP->>WP: Valida datos, edad (America/Bogota), acudiente si es menor
    WP->>WP: INSERT matrícula (pendiente_pago) + evidencia de autorización
    WP-->>E: 302 a checkout.wompi.co (referencia, monto, signature:integrity)
    E->>WO: Paga (PSE / tarjeta / Nequi / efectivo)
    WO-->>E: Vuelve a redirect-url (?ems_ref=…) → sólo muestra estado
    WO->>WP: POST /wp-json/edu/v1/wompi (transaction.updated)
    WP->>WP: Verifica checksum SHA-256 + monto + moneda COP
    WP->>WP: UPDATE pendiente_pago → pagado → procesando (condicional, idempotente)
    WP->>M: core_user_get_users_by_field (idnumber, luego email)
    alt usuario no existe
        WP->>M: core_user_create_users (createpassword=1)
        M-->>E: Correo de Moodle con usuario y contraseña
    end
    WP->>M: enrol_manual_enrol_users (roleid=5, timeend opcional)
    WP->>WP: estado = matriculado
    WP-->>E: Correo "Tu matrícula está lista" (+ copia al acudiente)
    Note over WP,M: Si Moodle falla: estado=error y WP-Cron reintenta a los 2, 4, 8, 16 y 32 min;<br/>al 6.º fallo se avisa al administrador (botón "Reintentar").
```

## 3. Endpoints

### WordPress (expuestos)

| Método | Ruta | Uso | Autenticación |
|---|---|---|---|
| POST | `/wp-admin/admin-post.php` (`action=ems_matricula`) | Envío del formulario | Nonce + honeypot + 8 envíos / 10 min por IP |
| POST | `/wp-json/edu/v1/wompi` | Webhook de eventos de Wompi | Checksum SHA-256 con secreto de eventos |
| GET | `/curso/{slug}` · `/cursos/` | Ficha y archivo del curso (SEO, JSON-LD `Course`) | Pública |
| GET | `/wp-json/wp/v2/edu_curso` | Cursos vía API REST de WP (para apps/headless) | Pública (sólo lectura) |

### Moodle (consumidos por WordPress)

`POST {MOODLE}/webservice/rest/server.php` con `wstoken`, `wsfunction`, `moodlewsrestformat=json`.

| Función | Parámetros principales | Para qué |
|---|---|---|
| `core_webservice_get_site_info` | — | Botón "Probar conexión" |
| `core_user_get_users_by_field` | `field=idnumber\|email`, `values[0]` | Evitar duplicados |
| `core_user_create_users` | `users[0][username,email,firstname,lastname,idnumber,createpassword=1,auth=manual,lang=es,timezone=America/Bogota,country=CO]` | Crear la cuenta |
| `enrol_manual_enrol_users` | `enrolments[0][roleid,userid,courseid,timestart,timeend]` | Matricular |
| `core_course_get_courses_by_field` | `field=id`, `value` | Validar el curso |

### Moodle (expuestos por `local_educert`)

| Ruta | Acceso | Uso |
|---|---|---|
| `/local/educert/verificar.php?codigo=XXXX-XXXX-XXXX` | Público | Destino del QR: valida autenticidad (documento enmascarado) |
| `/local/educert/descargar.php?id=N` | Titular o `local/educert:gestionar` | Descarga el PDF |

## 4. Modelo de datos (WordPress)

`wp_ems_matriculas`: referencia única · curso (WP y Moodle) · valor COP · **estado** · datos del estudiante ·
datos del acudiente (sólo menores) · **evidencia de autorización** (versión de política, fecha COT, IP) ·
id de pago · id de usuario Moodle · intentos · último error.

Estados: `pendiente_pago → pagado → procesando → matriculado`, con `error` (reintentable) y `rechazado`.

## 5. Configuración de Moodle

1. **Servicios web**: habilitar servicios web + protocolo REST; crear el servicio "WP Matrículas" con las 5 funciones de la tabla;
   usuario técnico con rol propio (`moodle/user:create`, `moodle/user:viewdetails`, `enrol/manual:enrol`, `moodle/course:view`, `webservice/rest:use`); generar el token.
   Restringir el token por IP del servidor de WordPress.
2. **Cursos**: método de matriculación "Manual" habilitado; campo personalizado de curso con nombre corto `horas`.
3. **Contenido**: Vimeo (privacidad "sólo dominios": el del aula), H5P (actividad nativa) y SCORM 1.2/2004 (actividad nativa);
   cuestionarios con calificación aprobatoria; tareas.
4. **Finalización**: activar seguimiento de finalización en el sitio y en cada curso; criterios = *todas* las actividades completadas
   + calificación mínima en los cuestionarios (o "Calificación del curso ≥ X").
5. **Constancias**: copiar `moodle/local_educert` a `{moodle}/local/educert`, ejecutar la actualización y completar los ajustes
   (entidad, NIT, firmante, logo, firma). Alternativa sin código: `mod_customcert` con su elemento de QR.
6. **Privacidad**: Administración → Privacidad y políticas: política del sitio, verificación de edad y ubicación (`agedigitalconsentverification`)
   y oficial de protección de datos.

## 6. Cumplimiento normativo (Colombia)

| Requisito | Cómo se aborda |
|---|---|
| **Educación informal** — Ley 115/1994 art. 43; Decreto 1075/2015 art. 2.6.6.8 | Cursos < 160 h; el documento se llama **constancia de asistencia**; aviso explícito en formulario, FAQ, PDF y página de verificación. No requiere registro ante la Secretaría de Educación. Si se quisiera expedir *certificados de aptitud ocupacional*, la oferta tendría que ser **Educación para el Trabajo y el Desarrollo Humano** (licencia de funcionamiento + registro de programas en SIET), que es otro régimen. |
| **Autorización de datos** — Ley 1581/2012 art. 9; Decreto 1377/2013 (compilado en Decreto 1074/2015) | Casilla no premarcada con enlace a la política; se guarda versión, fecha y IP como prueba. Finalidades declaradas. Comunicaciones comerciales en casilla aparte, opcional. |
| **Menores de edad** — Ley 1581 art. 7; Decreto 1377 art. 12 | Si la edad < 18: datos y autorización del representante legal, copia de notificaciones al acudiente; TI en lugar de CC. |
| **Derechos del titular** — Ley 1581 art. 8 | Exportar/suprimir con las herramientas de privacidad de WordPress y la API de privacidad de Moodle (`local_educert`). Canal de consultas y reclamos en el pie de página. |
| **Minimización y finalidad** | Registros sin pago se eliminan a los 30 días (configurable); la verificación pública enmascara el documento. |
| **Registro Nacional de Bases de Datos (SIC)** | Obligatorio para sociedades y entidades sin ánimo de lucro con activos > 100.000 UVT. Verificar si aplica. |
| **Autenticidad** | Código aleatorio de 60 bits + huella SHA-256 de los datos impresos; revocación posible. Para validez jurídica de firma: firma digital con certificado de entidad acreditada por ONAC (Ley 527/1999). |
| **Consumidor** — Ley 1480/2011 art. 47 | Derecho de retracto de 5 días hábiles informado en la FAQ y en términos. |

> Esta tabla es una guía técnica, no asesoría legal. Valídela con el abogado o el oficial de protección de datos de la institución antes de publicar.
