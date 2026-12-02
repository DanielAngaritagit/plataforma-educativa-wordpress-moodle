# Desplegar la plataforma en Render (gratis, sin tarjeta)

Dos servicios en Render y dos bases de datos gratuitas:

| Pieza | Dónde | Por qué |
|---|---|---|
| Aula virtual (Moodle 4.5) | Render · Web Service `aula-moodle` | Docker, se instala solo |
| Base de Moodle | **Neon** (PostgreSQL) | Moodle soporta PostgreSQL |
| Sitio de captación (WordPress) | Render · Web Service `sitio-wordpress` | Docker, se instala solo |
| Base de WordPress | **TiDB Cloud** (compatible con MySQL) | WordPress necesita MySQL; Neon no lo ofrece |

El sitio queda en **modo demostración** (`EMS_MODO_DEMO=1`): el pago se simula con un botón y la contraseña del aula se
muestra en pantalla, así cualquiera puede recorrer el flujo completo sin cuenta de Wompi ni servidor de correo.

## 1. Neon (base de Moodle)

1. https://neon.tech → **Create project** → nombre `aula-moodle` → **Region: AWS US East 1 (N. Virginia)**.
2. Copiar la **Connection string** tal cual. Sirve con o sin `-pooler`: el aula usa siempre la conexión directa,
   porque Moodle necesita bloqueos de sesión que el pooler no permite.

## 2. TiDB Cloud (base de WordPress)

1. https://tidbcloud.com → registrarse (con GitHub o Google, sin tarjeta) → crear un clúster **Starter** (gratis)
   en **AWS us-east-1 (N. Virginia)**.
2. **Connect** → *Connect With: General* → anotar **Host**, **Port** (`4000`), **User** (tipo `xxxxxxxx.root`) y generar la
   **Password**.
3. **SQL Editor** → ejecutar: `CREATE DATABASE wordpress;`

## 3. Render (los dos servicios)

1. https://render.com → **New → Blueprint** → repositorio `plataforma-educativa-wordpress-moodle`. Render lee `render.yaml`
   y propone los servicios `aula-moodle` y `sitio-wordpress` y el grupo de variables con el secreto compartido.
2. Completar las variables que pide:

   **aula-moodle**

   | Variable | Valor |
   |---|---|
   | `MOODLE_DATABASE_URL` | la cadena de Neon |
   | `MOODLE_ADMIN_PASSWORD` | contraseña del administrador del aula: mín. 8 caracteres con mayúscula, minúscula, número y símbolo |
   | `MOODLE_ADMIN_EMAIL` | su correo |

   **sitio-wordpress**

   | Variable | Valor |
   |---|---|
   | `EMS_MOODLE_URL` | `https://aula-moodle.onrender.com` (si Render asigna otro nombre, corríjalo en el paso 4) |
   | `WORDPRESS_DB_HOST` | `<Host de TiDB>:4000` |
   | `WORDPRESS_DB_USER` · `WORDPRESS_DB_PASSWORD` | los de TiDB |
   | `WP_ADMIN_PASSWORD` · `WP_ADMIN_EMAIL` | administrador de WordPress |

3. **Apply**. Los dos servicios se construyen (la primera vez tarda varios minutos).
4. Cuando `aula-moodle` esté **Live**, copiar su URL real y, si no coincide, actualizar `EMS_MOODLE_URL` en
   `sitio-wordpress` (Render redespliega solo).

### Primer arranque del aula

En **Logs** de `aula-moodle` se ve el avance:

```
[moodle] Base vacía: instalando Moodle (tarda varios minutos)…
[configurar] Usuario técnico ws_wordpress creado.
[configurar] Creando el curso plantilla ANALITICA-01…
[moodle] Aula lista.
```

Mientras instala, el aula muestra "Preparando el aula virtual" y se recarga sola. La instalación sólo ocurre la
primera vez; después cada arranque tarda lo normal de Render gratis más el tiempo de Moodle en reconstruir su caché.

## 4. Probar el flujo completo

1. Abrir `https://sitio-wordpress.onrender.com` → **Matricúlate** → completar el formulario con datos ficticios.
2. **Aprobar pago (simulado)**.
3. La pantalla muestra el usuario y la contraseña del aula → **Entrar al aula virtual**.
4. En el aula: ver las lecciones, entregar las dos tareas y aprobar la evaluación final (7/10).
5. En 1–2 minutos el cron de Moodle marca el curso como completado y emite la constancia:
   perfil del usuario → **Mis constancias** → PDF con QR. El QR abre la página pública de verificación.

**Tip:** abra primero el aula y luego el sitio. Si el aula estaba dormida, la primera matrícula puede quedar en
"Estamos creando tu acceso…": WordPress reintenta solo a los 2, 4, 8… minutos (recargue la página para ver el estado).

## Limitaciones del plan gratis

- **Disco temporal:** al reiniciarse o "despertar", el aula pierde los archivos subidos (tareas con archivo, paquetes
  H5P o SCORM, logo y firma de la constancia). Los datos (usuarios, cursos, calificaciones, constancias) están en Neon y
  no se pierden. Las constancias se generan al vuelo, así que siempre se pueden descargar.
- **Memoria (512 MB):** Moodle funciona, pero lento; la primera página tras despertar puede tardar 1–2 minutos.
- **Cron:** sólo corre mientras el aula está despierta.
- **Horas:** Render gratis da 750 horas al mes **compartidas entre todos sus servicios**. Como se duermen tras 15 min sin
  visitas, normalmente alcanza.

## Problemas comunes

- **`ERROR: no hay conexión con la base de datos`**: revisar `MOODLE_DATABASE_URL` (espacios al pegar).
- **`ERROR: la instalación falló`**: casi siempre la contraseña de administrador no cumple la política de Moodle.
  Cambie `MOODLE_ADMIN_PASSWORD` y, en el SQL Editor de Neon, ejecute `DROP SCHEMA public CASCADE; CREATE SCHEMA public;`
  antes de redesplegar (la instalación quedó a medias).
- **WordPress: "Error establishing a database connection"**: revisar host con `:4000`, usuario `xxxx.root` y que exista
  la base `wordpress`.
- **La matrícula queda en "error"**: WordPress → *Matrículas* muestra el detalle; casi siempre `EMS_MOODLE_URL` está mal
  o el aula aún no terminó de instalarse. El botón **Reintentar** la procesa de nuevo.
