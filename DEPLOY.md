# MGB Custom Homes — sitio y dashboard

El sitio real vive en la carpeta `web/`. Las maquetas aprobadas (`*.dc.html`) se quedan en la raíz como referencia.

## Cómo está hecho

- **PHP 8.1 o superior, sin framework y sin paso de compilación.** Lo que está en `web/` es lo que se sube.
- **SQLite** como base de datos (un solo archivo). No hay que crear base ni usuario en el panel de Hostinger.
- **HTML generado en el servidor**, un CSS y un JS pequeños, sin librerías. Las fotos se sirven en WebP en tres tamaños con carga diferida.
- Extensiones de PHP necesarias: `gd` (con WebP), `pdo_sqlite`, `fileinfo`, `mbstring`. `exif` es recomendable (endereza las fotos de celular). En Hostinger vienen activas; se revisan en *Avanzado → Configuración de PHP → Extensiones*.

```
web/
  index.php        entrada única; .htaccess manda todas las rutas aquí
  app/             código (rutas, vistas, librerías). Bloqueado al público
  assets/          css, js, logos
  uploads/         fotos iniciales de las propiedades y del sitio
tools/import.php   solo desarrollo: generó el contenido inicial desde las maquetas
```

## Subir a Hostinger (hosting compartido)

1. En hPanel, elegir **PHP 8.2 o 8.3** para el dominio.
2. Subir **el contenido** de `web/` a `public_html/` (incluidos los archivos `.htaccess`, que están ocultos). No subir `web/storage/mgb.sqlite` ni `web/storage/secret.key` si existen en la computadora: son datos de pruebas locales.
3. La primera visita crea la carpeta `mgb-data/` a un lado de `public_html` (ver «Dónde viven los datos»).
4. Activar el certificado SSL del dominio.
5. Abrir `https://el-dominio/admin` **de inmediato**: la primera visita crea la cuenta de administrador. Después esa pantalla deja de existir.
6. En *Site settings* revisar teléfono, correo público y el correo que recibe los mensajes de los formularios.

En la primera visita el sitio crea la base con las 4 casas, sus fotos, el equipo y los textos aprobados.

Si se instala en una subcarpeta también funciona; las ligas se calculan solas.

## Idiomas (EN / ES)

El sitio está en inglés en la raíz y en español bajo `/es/` (por ejemplo `/es/projects`). El indicador EN / ES del menú cambia de idioma sin salir de la página.

- Los textos fijos (menú, botones, etiquetas) están en `app/lang/es.php`.
- Los textos editables se traducen en el dashboard: cada propiedad tiene su bloque *Spanish version* y en *Site settings* y *Team* los campos marcados **ES**. Si un campo en español queda vacío, se muestra el texto en inglés.

## Fotos de cada propiedad

La primera foto es la portada (tarjetas y encabezado). En una casa en venta se puede marcar además, en cada foto, **Home** (la foto de su fila en la página de inicio) y **Listing** (las dos fotos junto a la portada en su ficha). Sin marcar, se usan la portada y las dos fotos siguientes.

## Correos de los formularios

Los mensajes siempre se guardan en *Messages* del dashboard y además se envían con `mail()` al correo configurado. Para que no caigan en spam conviene crear en Hostinger el buzón `no-reply@el-dominio` y tener el registro SPF del dominio activo.

## Dónde viven los datos

Lo que el sitio crea no está dentro de `public_html`, porque cada publicación reemplaza esa carpeta completa. Está en `mgb-data/`, a un lado de `public_html`:

- `mgb-data/storage/` — la base de datos (`mgb.sqlite`) y la llave secreta
- `mgb-data/uploads/` — las fotos subidas desde el dashboard (el sitio las sirve en `/media/…`)

**Respaldo:** copiar la carpeta `mgb-data/` completa. Con ella y el repositorio se reconstruye el sitio entero.

## Publicación automática

Cada `git push` a `main` que cambie algo dentro de `web/` se publica solo:

1. GitHub Actions (`.github/workflows/deploy.yml`) copia el contenido de `web/` a la rama `deploy`.
2. Hostinger está conectado a esa rama (hPanel → *Avanzado → GIT*) y la descarga en `public_html`.

No hay contraseñas guardadas en GitHub. La base de datos y las fotos subidas desde el dashboard no están en el repositorio, así que las publicaciones no las tocan.

La rama `deploy` se genera sola: no se edita a mano.

## Probar en la computadora

```
cd web
php -S localhost:8090 index.php
```

El servidor local no envía correos. Los datos locales quedan en `mgb-data/` (fuera de git); para empezar de cero se borra esa carpeta.
