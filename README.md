# cms_simple

CMS mínimo en PHP plano, sin base de datos, para sitios pequeños y medianos (portafolios, agencias, blogs).
El contenido vive en archivos JSON, el diseño en una carpeta `site/` independiente y el panel de
administración es genérico: se adapta a cualquier tipo de contenido declarado en un esquema.

Nació para [katapolt.mx](https://katapolt.mx) y está pensado para reutilizarse en otros sitios sin tocar el núcleo.

*A minimal flat-file PHP CMS: JSON content, schema-driven admin, multilingual, SEO-ready. Spanish UI. See "English summary" below.*

## Características

- **Sin base de datos**: todo es JSON en `data/`. Respaldar el sitio es copiar la carpeta.
- **Panel de administración** con login (contraseñas `password_hash`, CSRF, bloqueo tras 5 intentos, sesión con cookie HttpOnly), varios usuarios, contraseñas.
- **Tipos de contenido por esquema**: declaras en `site/config.php` los tipos (entradas, proyectos, servicios…) y sus campos; el panel genera listados (con buscador, filtros por estado y por columna, y paginación de 50 en 50; `'admin_per_page'` en el tipo cambia el tamaño) y formularios. Tipos de campo: texto, área de texto, editor visual (Quill), fecha, número, URL, correo, selector, casillas, casilla, imagen, lista de imágenes, líneas, etiquetas, filas repetibles (1.55) y secciones del constructor; los campos se pueden agrupar en bloques plegables.
- **Multilingüe**: cualquier campo marcado `i18n` se edita por idioma con un conmutador (un idioma a la vez, con el texto del idioma base como referencia). URLs con prefijo por idioma (`/en/...`), `hreflang`, respaldo al idioma predeterminado cuando falta traducción.
- **Medios**: subida por botón o arrastrando (imágenes, PDF, video), biblioteca para insertar en el editor o en campos de imagen, WebP automático, aviso de "en uso" antes de borrar.
- **Menú, textos fijos, ajustes, redirecciones 301** editables desde el panel. Publicación programada y fecha de retiro (caducidad) por elemento, sin cron. **Categorías** por colección con registro propio (Diseño → Categorías) y subsecciones indexables `/coleccion/categoria/`.
- **Paquetes**: bloques y efectos para el constructor y, desde 1.27, código con ganchos (`content`, `head`, `item.save`, `admin.item.sidebar`, `cron`, `feed.item`), ajustes, campos propios y página en el panel. Incluidos: visual, motion, media, marketing, contenido, agencia (portada con pase de imágenes, banda con círculo, equipo y habilidades), enlaces (enlazado interno automático), audio (texto a voz) y redaccion (artículos y resúmenes de noticias con IA).
- **Código del tema**: editor de código en el panel para plantillas, layout, CSS y JS, con respaldos, restauración y verificación de sintaxis PHP.
- **SEO de serie**: `title`/`description` por página y campos SEO por elemento, `canonical`, `hreflang`, Open Graph y Twitter Card, JSON-LD (`Organization`, `WebSite`, `BreadcrumbList` y `Article`/`CreativeWork`/… según el tipo), `sitemap.xml` con `lastmod`, `robots.txt`, `noindex` en filtros y 404, imágenes con `<picture>` WebP y dimensiones. **Feed RSS 2.0** (1.39) en `/feed.xml`, por colección y por categoría, con `content:encoded` (texto completo) y `<enclosure>` del MP3 cuando el paquete audio generó el audio (sirve como podcast).
- **Formulario de contacto** genérico (`POST /_cms/form`) con `mail()`, honeypot y registro en `data/mensajes.log`.
- **URLs limpias** con `.htaccess` (Apache + mod_rewrite, el estándar de cPanel). Funciona en la raíz o en una subcarpeta.

## Requisitos

PHP 7.4+ (probado con 8.1) con `json`, `mbstring`, `fileinfo`, `session` y, opcionalmente, `gd` para WebP y redimensionado.
Apache con `mod_rewrite`. Permisos de escritura en `data/` y `uploads/`.

## Instalación rápida

1. Descarga o clona este repositorio en la carpeta pública del hosting (raíz o subcarpeta).
2. Da permisos de escritura a `data/` y `uploads/` (755 o 775).
3. Abre `https://tu-dominio/admin/`. La primera vez te pide crear el usuario administrador.
4. En **Ajustes** pon correo, teléfono, WhatsApp, redes y logotipo. En **Textos del sitio** revisa los textos fijos.
5. Sustituye el tema de ejemplo (`site/`) por tu diseño (ver abajo).

Para desarrollo local:

```bash
php -S 127.0.0.1:8080 _router-dev.php
# http://127.0.0.1:8080  y  http://127.0.0.1:8080/admin/
```

## Estructura

```
index.php          entrada pública (delegada a cms/router.php)
admin/index.php    entrada del panel (delegada a cms/admin/index.php)
cms/               NÚCLEO — no se edita por sitio
  bootstrap.php    constantes, configuración, carga de librerías
  router.php       enrutador público (idiomas, tipos, páginas, sitemap, feed RSS, robots, redirecciones, formulario)
  form.php         receptor del formulario de contacto
  lib/             storage (JSON), url, html (Markdown/HTML, <picture>, WebP), seo (head, JSON-LD, sitemap), feed (RSS), icons, Parsedown
  admin/           panel: inc/ (auth, layout, campos por esquema, medios), pages/, assets/
site/              TEMA — lo propio de cada sitio
  config.php       nombre, idiomas, tipos de contenido y campos, páginas, ajustes propios, grupos de textos
  inc/layout.php   site_header($page) y site_footer($page)
  inc/functions.php  helpers opcionales del tema
  templates/       home.php, <listado>.php, <detalle>.php, <página>.php, 404.php
  assets/          css, js, img, video del tema
  defaults/        settings.json, strings.json, menu.json iniciales (se copian a data/ al primer guardado)
data/              contenido: settings, strings, menu, users, redirects, content/<tipo>/<slug>.json; index/<tipo>.json (índice ligero, se regenera solo)
uploads/           archivos subidos (AAAA/MM/)
```

## Crear un sitio nuevo

1. Copia la carpeta `site/` del tema de ejemplo y edita `site/config.php`:

```php
'types' => [
    'services' => [
        'label' => 'Servicios', 'label_singular' => 'Servicio',
        'routes' => ['es' => 'servicios', 'en' => 'services'],
        'template_list' => 'services', 'template_single' => 'service',
        'schema' => 'Service', 'sort' => ['field' => 'order', 'dir' => 'asc'], 'list' => ['order'],
        'fields' => [
            'title' => ['type' => 'text', 'label' => 'Nombre', 'i18n' => true, 'required' => true],
            'body'  => ['type' => 'html', 'label' => 'Descripción', 'i18n' => true],
            'image' => ['type' => 'image', 'label' => 'Imagen', 'sidebar' => true],
            'order' => ['type' => 'number', 'label' => 'Orden', 'sidebar' => true],
        ],
    ],
],
```

2. Crea las plantillas en `site/templates/` (`services.php`, `service.php`). Dentro tienes disponibles
   `$lang`, `$S` (ajustes), `$t('clave')` (textos), `$page`, y en detalle `$item` y `$def`.
3. Escribe `site/inc/layout.php` con `site_header($page)` (que debe llamar a `cms_head($page)` dentro de `<head>`) y `site_footer($page)`.
4. Declara en `strings_groups` los textos fijos que usa tu tema y sus valores iniciales en `site/defaults/strings.json`.

### Funciones útiles en plantillas

| Función | Para qué |
|---|---|
| `cms_url('home'\|'list:tipo'\|'item:tipo'\|'page:clave', $lang, $slug)` | URLs por idioma |
| `cms_items('tipo')`, `cms_item('tipo', $slug)` | Contenido publicado: la lista sale del índice ligero (sin cuerpo); el elemento, de su archivo (completo) |
| `cms_items('tipo', true, true)` | La lista con los archivos completos (buscar en el cuerpo, exportar) |
| `cms_paginate($items, 12)`, `cms_pager($pg, $base, $filtros)` | Paginación de listados públicos (`?pg=`) |
| `cms_f($item, 'campo', $lang)` | Valor de un campo bilingüe con respaldo |
| `cms_t('clave', $lang, 'por defecto')` | Texto fijo |
| `cms_content($html)` | HTML del editor (o Markdown heredado) |
| `cms_picture($ruta, $alt, $attrs, $eager)` | `<picture>` con WebP, width/height y lazy |
| `cms_img($ruta)`, `cms_asset('css/x.css')` | Rutas de imágenes y assets |
| `cms_menu($lang)`, `cms_menu_url($url, $lang)` | Menú |
| `cms_social_html()`, `cms_whatsapp_url()`, `cms_tel_href()` | Contacto y redes de Ajustes |
| `cms_date($ymd, $lang)`, `cms_e($texto)` | Fechas y escape HTML |

## Dónde vive cada cosa: núcleo vs. tema (ejemplo de una portada compleja)

El núcleo nunca decide cómo se ve una página. Una portada con video, marquesinas, galerías animadas y
cursor personalizado (como la de katapolt.mx) se construye por completo en `site/` y consume del núcleo
solo datos y utilidades:

| Pieza | Archivo del tema |
|---|---|
| HTML de la portada (hero, galería, servicios, portafolio, blog) | `site/templates/home.php` |
| Header, menú, popup lateral, footer(s) | `site/inc/layout.php` (`site_header()` / `site_footer()`) |
| Fragmentos repetidos (tarjeta de proyecto, sidebar, botones especiales) | `site/inc/functions.php` |
| Demás páginas (listado, detalle, contacto, 404) | `site/templates/*.php` |
| CSS propio y CSS de un tema comprado (Bfolio, etc.) | `site/assets/css/` |
| JS propio y librerías del tema (GSAP, sliders, cursor) | `site/assets/js/` |
| Imágenes, video, fuentes | `site/assets/img`, `video`, `fonts` |
| Textos de esas secciones (editables en el panel) | `data/strings.json` (claves declaradas en `strings_groups`) |
| Imágenes de marca, galerías, opciones de la portada (editables en el panel) | `data/settings.json` (campos declarados en `settings`) |

Dentro de una plantilla tienes `$lang`, `$S` (ajustes), `$t('clave')` (textos), `$page`, y las funciones `cms_*`
para contenido, URLs e imágenes. La plantilla puede tener todo el HTML, CSS y JS que necesite; por ejemplo, la
portada de katapolt es un `home.php` largo que lee `$S['gallery_1']`, `$t('hero_title_grey')` y `cms_items('projects')`.

`site_header($page)` debe llamar a `cms_head($page)` dentro de `<head>` (metadatos, canonical, hreflang,
Open Graph y JSON-LD) y después cargar los CSS/JS del tema como prefiera.

Los temas comerciales (ThemeForest y similares) tienen licencia por sitio: se copian a `site/assets/` de cada
instalación, pero no se publican en repositorios abiertos. Por eso este repositorio incluye solo el tema de ejemplo.

## Editar el tema desde el panel: "Código del tema"

El panel incluye un editor de código (CodeMirror, con resaltado para PHP, HTML, CSS, JS, JSON y Markdown) para
los archivos de `site/`: plantillas, `inc/layout.php`, `inc/functions.php`, `config.php`, CSS y JS.

- Cada guardado deja una copia previa en `data/backups/` (se conservan las últimas 20 por archivo) y se puede
  **restaurar** cualquier versión desde la misma pantalla.
- Los archivos **PHP se verifican con el analizador antes de escribirse**; si hay un error de sintaxis no se
  guarda, el borrador se conserva en el editor y el sitio sigue funcionando. Los JSON se validan igual.
- Solo se permiten rutas dentro de `site/` con extensiones php, css, js, html, json, md, txt y xml (sin `..`,
  espacios ni caracteres especiales). Se pueden crear archivos nuevos escribiendo su ruta.
- `Ctrl+S` guarda. El navegador avisa si cierras con cambios sin guardar.
- Se desactiva con `'code_editor' => false` en `site/config.php`.

Advertencia: es edición de código en producción. Un error lógico en `config.php` o en el layout puede dejar el
sitio o el propio panel fuera de servicio (la verificación evita errores de sintaxis, no errores de lógica).
En ese caso, restaura el respaldo desde `data/backups/` por FTP. Úsalo con cuentas de administrador de confianza.

## Importar un diseño con IA (1.9)

Admin → Importar diseño: de un PDF o imagen de una página (Figma, Illustrator, Word o Inkscape exportan a PDF en un
clic) a un borrador del constructor con las mismas bandas y los mismos textos, usando los bloques del sitio. El
navegador rasteriza el archivo con pdf.js en pantallas de 1400×1100 y extrae la capa de texto
(`cms/admin/assets/importar.js`); el servidor arma el prompt con el catálogo real de bloques y un JSON Schema de la
respuesta, llama al modelo y materializa las secciones (`cms/lib/import.php`). Proveedores: OpenRouter, con cualquier
modelo con visión y su precio a la vista (clave y modelo se guardan en `data/settings.json`), o la CLI de Claude Code si
está instalada en el equipo. Las imágenes incrustadas en el PDF se extraen en el navegador a su resolución original, con su posición, y el modelo
las coloca en su bloque; lo que no se extrae queda como imagen provisional con su descripción. Un PDF puede ser una
página web (apilar), una por página del PDF o cortes marcados a mano. Las pantallas de referencia y las notas del análisis (imágenes que faltan, partes sin
bloque equivalente, paleta) quedan en el panel "Diseño importado" del constructor. `'importer' => false` en
`site/config.php` lo desactiva. Desde la línea de comandos: `tools/import-design.py` con `tools/blocks-schema.php`.
Manual: capítulo 12.

## Tema en blanco "lienzo" (starters/lienzo)

Un `site/` mínimo para arrancar un sitio desde cero con el constructor: sin cabecera ni pie propios, que son bloques
(cabecera, pie) colocados en cada página, más hero, texto, columnas, tarjetas, lista, logotipos, testimonios, planes,
preguntas, llamado a la acción, contacto y los paquetes visual y motion. Con él, Importar diseño convierte el PDF
completo, menú y pie incluidos: si el catálogo tiene los bloques `cabecera` y `pie`, el importador los usa en lugar
de ignorar esas bandas. Colores y tipografía se ajustan en Ajustes → Diseño. Ver `starters/lienzo/LEEME.md`.

## Aviso de cookies (1.12)

Ajustes → Cookies: barra con texto por idioma, botón, enlace a la política y posición (abajo o esquina). La
dibuja el núcleo desde `cms_head()` con un script, así que funciona con cualquier tema; la aceptación queda en
`localStorage`. `'cookie_notice' => false` en `site/config.php` quita el grupo. El tema lienzo añade migas de pan en
páginas con padre y cabecera y pie compartidos entre páginas (Ajustes → Cabecera y pie compartidos, con una página de
origen).

## Paquete media y librerías nuevas (1.11)

`cms/packs/media`: video de YouTube o Vimeo que carga al hacer clic (dominio sin cookies hasta entonces), mapa de
OpenStreetMap con Leaflet (sin clave) y animaciones Lottie. Librerías registradas en el núcleo para cualquier tema:
`tabler` (Tabler Icons, MIT; `<i class="ti ti-home">`), `leaflet` (BSD-2) y `lottie` (MIT), cargadas solo en las
páginas cuyos bloques las declaran. El importador admite además Fable como modelo y recorta de la pantalla los
logotipos e ilustraciones vectoriales que el PDF no trae como mapa de bits (`@pantalla:x,y,ancho,alto`).

## Actualizar el núcleo desde el panel (1.22)

**Admin → Actualizar** compara la versión instalada con la publicada en `version.json` (por defecto, el de este
repositorio; se cambia con `'update_url'` en `site/config.php`), enseña las notas del cambio e instala la nueva.

Cómo lo hace: descarga el zip, extrae `cms/` a una carpeta temporal, comprueba que trae un núcleo completo y que su
`CMS_VERSION` es la anunciada, y solo entonces cambia las carpetas de sitio con `rename`. La anterior queda guardada
como `.cms-anterior-<fecha>` (se conservan las dos últimas) y se puede volver a ella desde la misma página. Al
terminar se limpia OPcache.

Antes de empezar comprueba permisos de escritura, extensión Zip, PHP mínimo y la versión mínima desde la que se puede
saltar; si algo falla lo dice y no ofrece el botón. Un archivo de bloqueo evita que dos pulsaciones se pisen.
**No toca** `data/`, `uploads/`, el tema, `themes/` ni `packs/`.

La consulta a internet solo se hace cuando la pides: el resto del panel lee lo último descargado, así que nunca se
queda esperando a la red. El pie del menú avisa cuando hay versión nueva.

Formato de `version.json`: `version`, `date`, `notes`, `url` (zip), `subdir` (carpeta del zip que trae el núcleo),
`min_version`, `min_php` y `sha256` opcional. Los zips que GitHub genera al vuelo no tienen una firma estable, así que
`sha256` conviene solo si publicas el zip tú.

## Catálogo remoto de temas y paquetes (1.21)

**Admin → Catálogo** lee uno o varios catálogos publicados en internet y permite instalar temas y paquetes de bloques
con un clic, además de activar o desactivar los paquetes ya instalados.

Un catálogo es un JSON servido por **https**:

```json
{ "name": "Catálogo de cms_simple",
  "items": [
    { "kind": "theme",            // "theme" o "pack"
      "key": "lienzo",            // carpeta donde se instalará
      "label": "Lienzo", "desc": "…", "version": "1.0.0", "author": "…", "license": "MIT",
      "tags": ["blog"], "screenshot": "https://…/x.jpg",
      "url": "https://…/algo.zip",       // el zip a descargar
      "subdir": "starters/lienzo",       // opcional: carpeta dentro del zip (sirve para el zip de un repositorio entero)
      "sha256": "…",                     // opcional: comprueba la descarga
      "requires": { "cms": "1.20.0" } }
  ] }
```

El oficial es `catalog.json` en la raíz de este repositorio, servido por raw.githubusercontent. En Admin → Temas y paquetes
(Catálogos propios) se pueden añadir otros (uno por línea). El resultado se guarda unas horas en `data/cache/`; si la red falla se usa
lo último descargado.

Los temas se instalan en `themes/<clave>` y los paquetes en `packs/<clave>`, en la raíz del sitio, así que sobreviven
al cambio de tema y a la actualización del núcleo. El núcleo busca cada paquete en `packs/`, luego en `<tema>/packs/`
y por último en `cms/packs/`. Los paquetes se activan y desactivan desde el Catálogo, sin editar el `config.php` del
tema; queda en Ajustes (`packs_on` y `packs_off`).

Seguridad: solo `https`, cada instalación la confirma la persona, se comprueba `sha256` cuando el catálogo lo trae,
se descartan rutas con `..` y extensiones ajenas a un tema o paquete, y un paquete del núcleo no se sobrescribe.
Aun así, instalar trae código que se ejecutará en tu servidor: usa solo catálogos de confianza.

## Varios temas y librería de temas (1.20)

Un sitio puede tener varios temas instalados en `themes/<clave>/` (cada uno con lo que hay en `site/`: `config.php`,
`inc/`, `templates/`, `blocks/`, `assets/`, `styles/`, y opcionalmente `theme.json` con nombre, descripción, versión y
autor, más `screenshot.jpg`). El activo se elige en **Admin → Diseño** y queda en `data/settings.json` (`theme`);
`CMS_SITE` se resuelve al arrancar. Un sitio con un solo tema sigue usando `site/` sin cambiar nada.

Desde esa página se puede **instalar un tema desde un zip** (admite el tema en la raíz del zip o dentro de una única
carpeta; filtra rutas con `..` y extensiones que no sean de un tema) y **descargar el tema en uso**, que es la forma
de llevarlo a otro sitio o de armar una librería propia. Un tema trae PHP que se ejecuta en el servidor: instala solo
los de confianza.

Antes de activar, la ficha avisa de lo que el tema destino **no** trae y tu contenido sí usa (tipos de contenido y
bloques). El contenido no se toca nunca: las secciones con bloques que el tema nuevo no conoce dejan de dibujarse y
vuelven si regresas al anterior. Los bloques de paquetes (`visual/…`, `motion/…`, `marketing/…`, `contenido/…`) los
pone el núcleo, así que funcionan en todos los temas. Al cambiar de tema se retiran los colores y tipografías que
hubiera copiado una variación anterior, para que la piel del nuevo se vea tal cual.

Rutas: `cms_asset()` y las imágenes por nombre apuntan al tema activo (`CMS_SITE_BASE`, `CMS_SITE_REL`).

## Variaciones de estilo (1.19)

Un tema puede traer **pieles**: `<tema>/styles/<clave>.json` con `label`, `desc`, `fonts` (familias de Google Fonts),
`vars` (las variables CSS que cambia) y `settings` (los colores y tipografías que sugiere para Ajustes → Diseño).
El núcleo las emite en el `<head>` con `cms_style_head()`, así que funcionan con cualquier tema sin tocarlo.

Admin → **Diseño** es una galería: cada variación se ve dibujada de verdad con los bloques del tema (el mismo sistema
de ejemplos en vivo), con su paleta y sus tipografías, y se aplica con un clic. Al aplicarla se copian sus colores y
tipografías a Ajustes → Diseño, salvo que marques «conservar mis colores». El contenido y las páginas no se tocan.

El tema lienzo trae seis: **Nítido** (el de serie), **Editorial** (serif y esquinas rectas), **Brutalista** (negro,
amarillo y bordes duros), **Suave** (muy redondeado, lila), **Corporativo** (azul marino, compacto) y **Oscuro**
(fondo casi negro y acento cian). Añadir una variación es añadir un JSON.

Precedencia de las variables: la hoja del tema, encima la variación (`:root:root`), y encima lo que el usuario haya
elegido a mano en Ajustes (`:root:root:root`). En la vista previa del panel la variación gana a todo para verse tal cual.

## Efectos con ajustes y color de acento por sección (1.18)

Los efectos dejan de ser un interruptor: cada uno declara en su paquete `'fields' => […]` (los mismos tipos de campo
que un bloque) y el panel los muestra bajo el selector de efecto, en la pestaña Estilo. Se guardan en
`style['fx']['<paquete/efecto>']` y solo los del efecto elegido; el núcleo los emite en el `<section>` como variables
CSS `--fx-<paquete>-<efecto>-<campo>` y como `data-fx` en JSON, que el script lee con `CMS.fx(section, clave)` y
`CMS.fxNum(opts, campo, defecto, min, max)`.

Ya se pueden ajustar: el **fondo de ondas** (color de las ondas, los dos colores del fondo, velocidad, cantidad de
ondas, tamaño del dibujo y rejilla), el **degradado animado** (tres colores, difuminado, velocidad, intensidad), las
**tarjetas con luz** (color y tamaño), el **texto revelado** (velocidad, separación, desde dónde aparece, por letras o
por palabras), la **aparición escalonada** (velocidad, separación, distancia), el **parallax** (intensidad y
dirección), el **cursor magnético** (tamaño, color y fuerza de atracción), la **aurora** (tres colores, intensidad,
difuminado, velocidad), la **rejilla** (tamaño, color, haz y desvanecido), las **partículas** (color, cantidad,
distancia de unión, velocidad e interacción con el ratón) y los **meteoros** (estrellas, meteoros, velocidad y color).

Además, la pestaña Estilo trae **Color de acento solo en esta sección**: define `--cms-accent` para esa sección, así
que recolorea de golpe todos los bloques y efectos que hay dentro. El tema puede mapearlo a sus propias variables con
`'sections' => ['accent_vars' => ['--lz-accent']]` en `site/config.php` (lienzo ya lo hace).

Algunos bloques ganan ajustes propios: el hero con palabras rotativas (segundo color del degradado, cada cuánto cambia
la palabra y color del halo) y las cifras animadas (cuánto tarda la cuenta).

**Corregido**: el fondo de ondas buscaba una clase `.hero` que ningún tema del proyecto usa, así que no llegaba a
dibujarse; ahora se ajusta a la sección. Su código GLSL se reescribió con los parámetros como uniforms.

## Paquete agencia y tema alldesign (1.31)

`cms/packs/agencia`: cuatro bandas de sitio de agencia o portafolio, extraídas del tema nuevo de alldesign.mx y
reescritas con clases `ag-*` y variables del tema para que sirvan en cualquier tema, claro u oscuro. Sin librerías.

- **Portada con pase de imágenes**: una o varias imágenes a todo el ancho que pasan solas (flechas, puntos, gesto de
  arrastre, pausa al pasar el ratón y con la pestaña oculta), altura a elegir, título y texto opcionales encima, y la
  **pestaña curva** al pie con el botón de **compartir** (Facebook, X, LinkedIn, WhatsApp y copiar enlace; en móvil usa
  el menú nativo del sistema). `ag_share_tab($lang)` la dibuja también desde una plantilla del tema.
- **Banda con círculo**: imagen ancha con un círculo del color de acento (o el que se elija) y una frase corta, con
  enlace opcional. Un separador o llamado a la acción.
- **Equipo (carrusel)**: una persona a la vez, foto a un lado (cuadrada, círculo o vertical; blanco y negro opcional),
  nombre, semblanza, puesto y redes; flechas y gesto de arrastre, pase automático opcional. Lee **cualquier colección**
  (nombre = `title_field`, puesto = `excerpt_field`, foto = `image_field`, texto = `body`/`bio`, redes = los campos `url`
  llamados `x`, `twitter`, `linkedin`, `instagram`…) o personas escritas a mano, una por línea.
- **Barras de habilidades**: texto a un lado y barras de porcentaje que se llenan al entrar en pantalla
  (`IntersectionObserver`; sin animación con `prefers-reduced-motion`), color por barra, cifra opcional, grosor.

La portada y la banda tienen la opción **parallax** (1.31.1): la imagen se queda fija al viewport y la página pasa por encima;
se hace con `position: fixed` dentro de un `clip-path: inset(0)`, sin JavaScript, así que funciona también en iOS. La banda
admite altura muy alta y el círculo puede ser translúcido sin que lo sea su texto. La portada pasa las imágenes con fundido
o con desplazamiento horizontal (1.31.2).

Se activa con `'packs' => ['agencia']` en `site/config.php` o desde el Catálogo; el tema lienzo ya lo trae.

**Tema alldesign** (`starters/alldesign`, también en el catálogo): el diseño de alldesign.mx, hecho originalmente con
Adobe Muse, para el constructor. Cabecera fija y translúcida (la portada pasa por debajo) con menú en mayúsculas y **desplegable automático** con las
páginas hijas de la página Portafolio; cuerpo gris oscuro; bloques propios `ad-*` (texto con sello, acordeón, etiqueta
espaciada, tarjetas de noticias, galería de proyectos con visor, servicios con icono, mosaico del portafolio, texto con
imagen circular y contacto con cuadros de Facebook y X); colecciones páginas, proyectos con categorías, equipo y
noticias. El sitio real, con su contenido migrado, vive fuera del repositorio.

## Selección múltiple en los listados (1.56)

En el listado de cualquier colección del panel (entradas, páginas, cursos, lecciones, evaluaciones…) cada fila tiene una
casilla, y la del encabezado marca todas las de la página (Mayús + clic marca un tramo). La barra de arriba **publica**,
**pasa a borrador** o **elimina** los seleccionados de una vez. Publicar y pasar a borrador guardan como el editor
(versión anterior en el historial, gancho `item.save`); una copia de «Duplicar» que aún tiene la URL «…-copia» no se
publica. Eliminar pide confirmación y usa `cms_item_remove()`, que ahora consulta el filtro `item.remove.block`: un
paquete puede impedir un borrado y dar el motivo. El aula lo usa para no dejar borrar un curso que todavía tiene
lecciones o evaluaciones (en la fila, en la selección múltiple, en el editor, en la API y en la línea de comandos).

## Filas repetibles, referencias entre colecciones, grupos de campos e índices con constructor (1.55)

Para colecciones con esquema propio (una landing por sector o por servicio) sin escribir HTML ni convenciones
«Texto | URL» en un área de texto:

- **Campo `rows`** (filas repetibles): cada fila tiene sus propios subcampos (`fields`), con botones para agregar,
  subir, bajar, duplicar y quitar. Los subcampos admiten los tipos normales (también `select`/`checks` con
  `options_from`, imágenes y casillas) y cada uno es bilingüe si declara `i18n`; `sections`, `rows` y `category` no se
  anidan y `html` se dibuja como área de texto. Opciones: `add` (texto del botón), `max`, `row_title` (subcampo que
  se ve en la cabecera de la fila), `empty`. Se guarda como lista de objetos y las filas vacías se descartan. Funciona
  en el editor, en los bloques del constructor, en la API y en la línea de comandos.
  ```php
  'capacidades' => ['type' => 'rows', 'label' => 'Capacidades', 'add' => 'Agregar', 'max' => 9, 'row_title' => 'title', 'fields' => [
      'title' => ['type' => 'text', 'i18n' => true, 'label' => 'Título'],
      'icon'  => ['type' => 'text', 'label' => 'Ícono', 'half' => true],
      'modulo' => ['type' => 'select', 'options_from' => 'modulos', 'label' => 'Módulo', 'half' => true],
  ]],
  ```
- **Referencias**: `cms_rows($item, 'campo')` da las filas (ya en el idioma de la página); `cms_refs('tipo', $slugs)`
  los elementos publicados en ese orden (los borrados o en borrador se omiten); `cms_referencing('tipo', 'campo',
  $slug, 'subcampo')` la relación inversa, para no guardarla dos veces: el sector dice qué módulos usa y la página del
  módulo pregunta qué sectores lo usan. Sirve con `select`, `checks` y columnas de `rows`.
- **Grupos de campos** (`'fieldset' => 'Portada'`): los campos seguidos con el mismo nombre van en un bloque plegable
  del editor (el primero abierto). Un campo obligatorio dentro de un grupo cerrado lo abre al guardar.
- **Índice con constructor** (`'list_page' => ['paginas', 'indice-modulos']` en un tipo): el listado `/modulos/` se
  dibuja con esa página del constructor, que se edita por secciones; su propia dirección redirige al listado y no entra
  al mapa del sitio. Con filtros (`?q=`, `?tag=`, `?cat=`) se usa la plantilla de listado de siempre.
- Prueba: `php tools/rows-smoke.php`.

## Aula: cursos en línea con alumnos y avance (1.41)

Paquete **lms** (`cms/packs/lms`), que se activa en Sistema → Temas y paquetes. Convierte el sitio en un LMS sencillo, sin base de datos:

- **Cursos y lecciones** son dos colecciones nuevas (grupo **Aula** del menú) que declara el propio paquete y se editan como cualquier otra. Curso: nombre, resumen, descripción, "lo que se aprende", imagen, nivel, duración, orden y **acceso**. Lección: curso (selector), módulo, orden, video (YouTube, Vimeo o MP4 de Medios), contenido, materiales ("Texto | ruta") y la casilla **lección de muestra** (visible para todos). Si el tema ya declara `cursos` o `lecciones`, gana la suya.
- **Acceso por curso**: *abierto* (cualquiera ve las lecciones; el avance se guarda solo con cuenta), *con cuenta* (cualquier alumno que entre) o *solo inscritos* (los que inscribe el administrador). El predeterminado está en Ajustes → Aula.
- **Alumnos**: cuentas propias, separadas de los usuarios del panel, en `data/lms/users.json`. Las da de alta el administrador (contraseña generada y aviso por correo opcional) o, si Ajustes lo permite, el propio alumno en `/aula/registro` (con código de invitación opcional). La sesión es una cookie firmada con `data/.secret`: no depende de las sesiones de PHP del hosting, y cambiar la contraseña o desactivar al alumno la cierra. 5 intentos fallidos bloquean ese correo desde esa conexión 15 minutos (30 bloquean la conexión entera); el panel muestra los bloqueos y los quita, y una contraseña nueva también.
- **Avance**: "Terminada: siguiente lección" marca la lección y pasa a la que sigue (o a la evaluación); el temario lateral muestra lo hecho, lo pendiente y lo bloqueado, y el curso su porcentaje. Al 100 % queda fechado como terminado. Un archivo por alumno en `data/lms/progress/<id>.json`.
- **Páginas del alumno**: `/aula` (sus cursos con el avance y "Continuar"), `/aula/entrar`, `/aula/registro`, `/aula/cuenta`. Añade "/aula" al Menú.
- **Panel → Aula → Alumnos y avance**: buscador, ficha con el avance lección por lección, inscribir o quitar, borrar avance, cambiar contraseña, desactivar; vista por curso (inscritos, terminados, avance promedio, inscribir por lista de correos) y exportación CSV.
- **Aspecto**: las plantillas usan `site_header()`/`site_footer()` del tema y sus clases (`.phead`, `.sec`, `.card`, `.btn`, `.form`, `.tag`); `assets/lms.css` solo añade avance, temario y reproductor con los colores del tema (`--cyan`, `--line`…) o `--lms-accent`. El tema puede dar sus plantillas `templates/cursos.php`, `curso.php`, `leccion.php`, `evaluacion.php` o `templates/lms/<vista>.php`.
- Quien tiene sesión en el panel ve todas las lecciones ("Vista de administración") para revisarlas.
- **Videos protegidos** (Ajustes → Aula, encendido de serie): un video o material que esté en una carpeta propia de Archivos y carpetas (p. ej. `capacitacion/arbitraje/videos/01.mp4`) se sirve por `/aula/video?l=<lección>` solo a quien puede ver la lección, con soporte de Range para adelantar; al guardar la lección, el aula le pone a esa carpeta un `.htaccess` que corta el acceso directo. Los de `uploads/` se sirven directo (no se pueden proteger sin moverlos).
- **Listado con portada** (1.41.1): `/cursos` lleva encabezado con etiqueta, título con `*énfasis*`, texto y cifras, tarjetas con tapa de color (estado, ícono, serie, nombre corto), temas, "para quién", avance y pie con lecciones y duración, y un bloque opcional "Cómo están hechos" ("ícono | título | texto" por línea). Todo en Ajustes → Aula; ícono, nombre en la tapa y serie en cada curso.
- **Importar cursos hechos a mano** (Cursos → **Subir e importar un curso**; antes de 1.61, Aula → Alumnos y avance → Importar): una carpeta con un `index.html` que trae la lista JS `MODULOS` (archivo, duración, título, para, texto) se convierte en un curso con una lección por video, sin mover los videos (desde 1.61.1 el .zip sube por partes, sin el tope de subida del servidor); del catálogo de la carpeta de arriba (`CURSOS`) toma temas, "para", color y duración, y puede crear los cursos "pronto" como **Próximamente**. Opcionalmente cambia los `index.html` viejos por una redirección al aula (copia en `data/backups/lms-import/`).
- **Evaluaciones** (1.43, paquete lms 1.2): colección **Aula → Evaluaciones**. Cada cuestionario o examen tiene curso, módulo y orden, así que va en el temario entre las lecciones (orden 2.5 = entre la 2 y la 3), y cuenta para el avance: está hecho al **aprobarse** (o, si es de práctica con 0 %, al enviarse). El curso se termina con lecciones y evaluaciones al 100 %. Las preguntas se escriben en texto, una por bloque separado por una línea en blanco:

  ```
  1. ¿Qué protocolo cifra el tráfico de la web?
  - FTP
  * HTTPS
  > HTTPS es HTTP sobre TLS.

  2. Marca los lenguajes de programación
  * PHP
  * Python
  - HTML

  3. El agua hierve a 100 °C al nivel del mar.
  = verdadero

  4. ¿Cuántos bits tiene un byte?
  = 8

  5. Explica con tus palabras qué es una API. {3}
  = ?
  ```

  `*` correcta y `-` incorrecta (varias `*` = opción múltiple con crédito parcial), `= verdadero|falso`, `= texto | otra forma` (respuesta corta: sin mayúsculas, acentos ni espacios de más), `= 3.5 ± 0.1` (numérica), `= ?` (abierta: la califica el instructor), `>` explicación, `{2}` puntos. En el texto, `**negritas**` y `` `código` ``. Cada evaluación decide: calificación para aprobar (vacío = 70 %), intentos, tiempo límite (se pulsa "Empezar", la hora queda en el servidor y al acabarse se envía sola; si cierra la página, el intento se cierra como fuera de tiempo), preguntas por intento (banco al azar), mezclar preguntas y opciones, qué ve el alumno al terminar y "se abre solo al terminar lo anterior". Los intentos se guardan en el archivo de avance del alumno (`courses.<curso>.exams.<evaluación>`). Con sesión en el panel, la página de la evaluación muestra las respuestas correctas y los avisos del formato.
- **Panel → Aula → Alumnos y avance → Evaluaciones**: intentos por calificar (y aviso por correo si Ajustes → Aula tiene un correo), cada evaluación con alumnos, aprobados, promedio y preguntas más falladas; revisión de cada intento con puntos y comentario por pregunta (también para corregir las automáticas), "darle un intento más", borrar intentos, cerrar un intento con tiempo abierto y CSV. La ficha del alumno y el CSV del curso traen las calificaciones.
- **Avance de los videos** (paquete lms 1.3): el reproductor (MP4/WebM, YouTube o Vimeo, por sus mensajes `postMessage`, sin cargar sus bibliotecas) divide el video en 100 tramos y cuenta solo los que se reproducen de corrido: adelantar no cuenta. Lo visto se suma entre visitas (en el navegador) y se manda a `/aula/visto`; al llegar al porcentaje de **Ajustes → Aula** (90 % de serie) la lección se marca sola. Modos: *auto* (se marca sola y también a mano), *exigir* (el botón "Marcar como terminada" no se habilita, y el servidor no lo acepta, hasta ver el video) y *manual*. La ficha del alumno muestra el % visto de cada lección. Quien tiene sesión en el panel **y** como alumno en el mismo navegador ya guarda su avance como alumno (antes veía la "Vista de administración" sin guardar nada).
- **Constancias** (paquete lms 1.3): al llegar al 100 % de un curso (lecciones y evaluaciones) se emite una constancia con código de verificación (`ABCD-2345`) y se le manda al alumno por correo. Se ve en `/aula/constancia?c=<curso>` como una hoja carta apaisada lista para imprimir o guardar en PDF desde el navegador: logotipo o nombre del sitio, título, nombre del alumno, curso, fecha, duración, promedio de las evaluaciones, firma (imagen, nombre y cargo) y código. Cualquiera la comprueba en `/aula/verificar` (deja de ser válida si se borra el avance o al alumno). Diseño y textos en Ajustes → Aula; cada curso puede activarla o no. El alumno las encuentra en `/aula` ("Mis constancias") y en la página del curso; el panel, en la ficha y en la vista del curso. Registro en `data/lms/certs.json`.
- **Correos**: al dar de alta un alumno, la casilla "Enviarle sus datos de acceso" viene marcada (dirección del aula, su correo y su contraseña), y quien se registra solo recibe una bienvenida. Si el servidor no logra enviar, el panel lo dice. **Correos enviados** (al pie de Alumnos) muestra los últimos con su resultado (`data/lms/mail.log`). El correo sale con `mail()` de PHP a nombre de `no-reply@<dominio>`.
- **Evaluación ligada a una lección** (1.44): campo "Va después de la lección" (la lista muestra cada lección con su curso). La evaluación se pone justo después y toma su módulo; si se reordenan las lecciones, la sigue. Sin lección, se ordena con "Módulo" y "Orden".
- **Materiales del curso** (1.44): campo del curso ("Texto | ruta" por línea); se ven en la página del curso y en cada lección a quien puede tomarlo, protegidos como los videos (`/aula/archivo?c=<curso>&n=`).
- **Importar el paquete completo** (1.44): además del `index.html` con `MODULOS`, el importador trae lo que acompaña al curso, en su carpeta o en `aula/<curso>/`: `contenido/leccion-NN.html` (campo Contenido de la lección NN), `materiales/*` (materiales del curso; si vienen de fuera de la carpeta del curso se copian adentro), `evaluaciones/*.txt|.gift|.xml` (`*-L03` va después de la lección 3, `*final` al final con requisito) y un `curso.json` opcional:

  ```json
  {"acceso": "abierto", "nivel": "Básico", "icono": "libro", "color": "#0891b2", "modulo": "Fundamentos · IU-102", "constancia": true,
   "materiales": [{"texto": "Cuaderno del alumno", "archivo": "materiales/cuaderno-alumno.html"}],
   "evaluaciones": [{"archivo": "evaluaciones/IU-102-L01.txt", "titulo": "Lección 1 · …", "despues": 1, "aprobar": 80, "intentos": 0,
                     "mezclar": true, "revelar": "", "requisito": false, "tiempo": 0, "preguntas": 0}]}
  ```

  Cada archivo de preguntas puede traer esas mismas opciones en una cabecera entre líneas `---` (`titulo:`, `despues:`, `aprobar:`…). El formulario pone los valores por omisión (aprobar 80 %, intentos, final con requisito, mezclar, qué ve el alumno, módulo de todas las lecciones). Si el curso ya existe solo como carátula (creado como **Próximamente** al importar otro curso del catálogo), **Importar sobre la carátula** lo llena y crea todo (1.46); `aula/<curso>/` también se encuentra junto a cualquier carpeta de arriba si el zip se subió dentro de otra carpeta. Un curso **ya importado** con lecciones se completa con "Completar el curso": llena el contenido de las lecciones vacías, agrega materiales y crea las evaluaciones (con casillas para reemplazar lo que ya había). Ojo: una carpeta `aula/` en la raíz tiene la misma dirección que el aula; el importador avisa.
- **Preguntas de Moodle** (1.44): cada evaluación exporta sus preguntas en **Moodle XML** y **GIFT**, e importa desde Moodle XML, GIFT o texto del aula (reemplazar o agregar). Opción única y múltiple, verdadero/falso, respuesta corta, numérica y ensayo van de ida y vuelta; emparejar, cloze y similares se omiten con aviso.
- **SCORM 1.2 — reproducir paquetes** (1.45): Aula → Alumnos y avance → **SCORM** sube un `.zip` SCORM (Articulate, iSpring, Captivate, H5P, Moodle…; o uno que ya esté en el sitio, para los grandes) y lo descomprime en `scorm/<nombre>/` sin archivos que el servidor ejecutaría (`.php`, `.htaccess`…); la carpeta queda sin acceso directo y se sirve por `/aula/sco/<lección>/…` solo a quien puede ver la lección. "Crear lección" (o el campo **Paquete SCORM** de una lección) lo pone en el curso: la lección lo muestra en un marco con pantalla completa y, si tiene varias partes (SCO), su índice. La página ofrece la API de SCORM 1.2 (`window.API`: `LMSInitialize`, `LMSGetValue`, `LMSSetValue`, `LMSCommit`, `LMSFinish`, errores y el modelo `cmi.core.*`, `cmi.suspend_data`, objetivos e interacciones) y guarda estado, calificación, ubicación, `suspend_data`, comentarios y tiempo en el avance del alumno (`courses.<curso>.scorm`); aplica la calificación mínima del manifiesto (`masteryscore`) y retoma donde se quedó (`entry = resume`). La lección se marca terminada cuando todas sus partes están *completed* o *passed*. La ficha del alumno muestra estado, calificación y tiempo.
- **SCORM 1.2 — exportar un curso** (1.45): en la vista del curso, **Exportar SCORM 1.2** arma un paquete de un solo SCO para el LMS de un cliente (Moodle, Canvas, Blackboard…): un reproductor propio con temario, videos (incluidos o de YouTube/Vimeo), contenido, materiales y evaluaciones calificadas en el navegador. Guarda el avance en `cmi.suspend_data` y el paso en `cmi.core.lesson_location`; reporta `incomplete` y, al terminar, `passed` (con algo que calificar) o `completed`, y la calificación (promedio de las evaluaciones y de las actividades H5P con calificación mínima) cuando ya se presentaron todas; el manifiesto lleva como `masteryscore` el promedio de los mínimos para aprobar. Sin LMS funciona igual y guarda en el navegador. Las preguntas abiertas no cuentan para la calificación.
- **Actividades H5P** (1.62, paquete lms 1.17): videos con preguntas, tarjetas, escenarios, arrastrar y soltar… hechos en un editor compatible con H5P (Lumi es gratis). Primero se instala el reproductor en Catálogo: **Aula: actividades interactivas** (`extras/aula-interactivas`, aparte del núcleo porque es GPL-3.0). En Aula → Alumnos y avance → **Actividades H5P** se sube el `.h5p`, por partes; se descomprime en `h5p/<nombre>/` (solo el contenido, las bibliotecas que usa y extensiones conocidas), sin acceso directo: se sirve por `/aula/h5p/<lección>/…` a quien puede ver la lección. Si le faltan bibliotecas (pasa con algunas descargas de h5p.org) lo dice y no lo instala. "Crear lección" o el campo **Actividad H5P** la ponen en el curso, junto al video y al contenido. Se guardan intentos, última y mejor calificación (`courses.<curso>.h5p.<lección>`) y dónde se quedó el alumno (`data/lms/h5p/`, hasta 512 KB). La lección se marca sola al terminar la actividad; con **Calificación mínima**, solo al alcanzarla (ni a mano ni por ver el video). Las que no avisan que terminaron, como el acordeón, se marcan con el botón: no les pongas mínimo. La calificación la calcula el navegador del alumno: para un examen formal usa una Evaluación. Los `.h5p` traen código que corre en la página: sube solo los de confianza. También van en la exportación SCORM 1.2 (1.63, paquete lms 1.18): cada una con su contenido, y el reproductor con su licencia en `h5p-player/`; las que piden **Calificación mínima** cuentan en la calificación del paquete como una evaluación más, y las demás quedan como práctica. Gancho: `lms.h5p.result` (uid, curso, lección, `['n', 'pct', 'pass', 'passed', 'was_passed', 'end']`).
- **Grupos** (1.47, paquete lms 1.6): cada alumno puede estar en grupos (ficha del alumno, alta, filtro y CSV en Alumnos y avance) y cada curso puede ser **Solo para los grupos** que elijas: los demás no lo ven en el listado ni en /aula, y su página dice que es privado. Útil para cursos internos de un cliente. Ganchos para paquetes: `lms.login.extra` (otras formas de entrar en /aula/entrar), `lms.admin.user` (datos propios en la ficha del alumno), y desde 1.48 `lms.course.completed` (uid, curso; al terminar la petición, con el avance ya guardado) y `lms.quiz.result` (uid, curso, evaluación, intento; también al calificar a mano); los usa el paquete privado `iurefficient-sso` (entrar con la sesión de una instancia de Iurefficient).
- **Cursos por idioma** (1.54, paquete lms 1.13): Ajustes → Aula → **Cursos por idioma** hace que `/cursos` liste solo los cursos con título en español y `/en/courses` solo los que lo tienen en inglés (también «Otros cursos» de `/aula`; los inscritos siguen en el aula en cualquier idioma). Las páginas de `/aula` llevan sus direcciones en cada idioma (`alt`), así el selector y el idioma según el visitante las llevan a la misma página. Importar: una carpeta de idioma (`<curso>/en/`) ya no se toma por otro curso aunque el `index.html` del curso se haya cambiado por la redirección al aula (se lee la copia de `data/backups/lms-import/`); si ya se creó un curso «en», Aula → Importar lo borra. Núcleo: Ajustes → General → **Navegador en otro idioma** (`lang_other`): con un idioma elegido solo cuenta el idioma principal del navegador; si no está activo, se usa el elegido (español → español, cualquier otro → inglés).
- **Subir e importar desde Cursos** (1.61, paquete lms 1.16): la lista de Cursos tiene **Subir e importar un curso**. El `.zip` se descomprime solo en `/capacitacion/`, venga o no con esa carpeta arriba (los archivos sueltos de la raíz del zip se ignoran); al subirlo abre directo la revisión del curso (`#importar-curso`, también desde «Revisar»), y al importar, **Videos en YouTube**: la dirección de cada lección, con la opción de borrar el `.mp4` local que deja de usarse (si ninguna otra lección lo usa). Un curso puede traer ya sus videos en YouTube: `youtube: "https://youtu.be/…"` en cada renglón de `MODULOS` (o `archivo` con la dirección), y entonces el zip puede ir sin los `.mp4`. La página de importar cuelga de Cursos en el menú. Núcleo: gancho `admin.list.actions` ($type) para botones junto a «+ Nuevo»; las funciones de Archivos y carpetas pasan a `cms/admin/inc/files.php`; `data-auto-submit` en un `<input type=file>` envía su formulario al elegir el archivo (antes no estaba conectado).
- **El mismo curso en dos idiomas** (1.53, paquete lms 1.12): **Video** y **Portada del video** de cada lección son bilingües (como título, resumen y contenido), así que la versión `/en/` puede tener su propio video; sin video en inglés se ve el de español. El video protegido se sirve por `/en/aula/video?l=` con el archivo del idioma de la página (`lms_lesson_media($lección, 'video', $idioma)`), al guardar se protege la carpeta del de cada idioma, y la exportación SCORM usa el del idioma elegido. Los datos de antes (una sola ruta) siguen funcionando igual. El avance es el mismo en los dos idiomas: la lección es una sola. **Importar la versión en inglés**: una subcarpeta `en/` en la carpeta del curso (o en `aula/<curso>/`) con la misma forma — `en/curso.json` (titulo, resumen, descripcion, objetivos, temas, para, nivel, duracion, nombre, serie, modulo; `"lecciones": {"1": {titulo, resumen, para, modulo, video, portada}}`; `"videos": {"1": "…"}`), `en/index.html` con `MODULOS` en inglés, `en/contenido/leccion-NN.html`, `en/evaluaciones/<mismo archivo que en español>`, `en/videos/<mismo nombre que el video en español>` (+ `en/portadas/`) y `en/materiales/` — se guarda en el campo EN del mismo curso, sus lecciones y sus evaluaciones, sin tocar el español (lo ya escrito en inglés se respeta salvo «Reemplazar»). Sirve para cualquier idioma activo que no sea el principal (la carpeta lleva su código). Detalle en el manual, capítulo 11. Prueba: `php tools/lms-i18n-smoke.php`.
- Cursos con **Próximamente**, **color** (tarjeta con tapa de color si no hay imagen), **temas** y **para quién**; lecciones con **resumen**, **para quién** y **portada del video**. La dirección del listado (`/cursos`) se cambia en Ajustes → Aula; no uses el nombre de una carpeta de Archivos y carpetas, porque el servidor la sirve antes que el aula.

Núcleo, para este y otros paquetes: manifiesto `'types'` (colecciones de un paquete), ganchos `route` (rutas propias, con POST y redirección) y `template` (plantilla de respaldo cuando el tema no tiene una), `'options_from' => 'tipo'` en los selectores, y `'admin' => ['group' => 'Aula']` pone la página del paquete junto a sus colecciones.

**Siguiente paso previsto: exámenes y calificaciones.** El avance de cada alumno ya reserva `courses.<curso>.exams.<examen>` (intentos y mejor calificación).

## Estadísticas de uso (1.40)

El panel tiene una página **Estadísticas** (y una tarjeta en Inicio) con visitas, páginas vistas, descargas, procedencia,
países, dispositivos e idiomas, por mes, mes anterior, 3 o 12 meses. Todo lo anota `cms/lib/stats.php`, sin cookies ni
servicios externos, en `data/stats/AAAA-MM.json` (un archivo por mes; se guardan 12 de serie):

- **Páginas**: el enrutador registra al terminar cada página pública que respondió 200. No cuentan los bots (por su
  User-Agent), las precargas, las vistas previas ni quien entró al panel (cookie `cms_staff`, que el panel pone al entrar).
- **Visitas**: una huella diaria (HMAC de fecha, IP y navegador con el secreto del sitio); no se guardan IPs y la huella
  cambia cada día. La primera página del día de cada visitante anota su procedencia (dominio del referer), país
  (`CF-IPCountry` de Cloudflare) y dispositivo.
- **Descargas**: PDF, Office/OpenDocument, comprimidos y audio de `uploads/`. Como Apache los sirve directo, el `.htaccess`
  de la raíz lleva un bloque `# BEGIN cms_simple descargas` que los manda a `/_cms/dl/<archivo>`: ahí se cuentan (una vez
  por visitante, archivo y día, así los trozos de un MP3 no suman) y se redirige (302, `no-store`) al archivo con
  `?cmsdirect=1`, que Apache entrega tal cual. El actualizador solo instala `cms/`, así que el panel pone o quita ese
  bloque por su cuenta (al entrar y al guardar Ajustes); si no puede escribir el `.htaccess`, Estadísticas muestra el
  bloque para pegarlo a mano. `_router-dev.php` lo emula. Imágenes y video no se cuentan.
- **Ajustes → Marca y SEO → Estadísticas** las apaga (`stats_on`) y fija los meses que se guardan (`stats_months`);
  `'stats' => false` en `site/config.php` las quita del todo.

## Feed RSS con texto completo y audio adjunto (1.39)

El núcleo publica un feed RSS 2.0 (`cms/lib/feed.php`), encendido de serie y configurable en **Ajustes → Marca y SEO → Feed RSS**
(apagarlo, cuántos artículos lleva y si incluye el texto completo):

- `/feed.xml`: todas las colecciones con feed, mezcladas por fecha; `/<coleccion>/feed.xml` una colección;
  `/<coleccion>/<categoria>/feed.xml` una categoría. También responde `/feed`, `/blog/feed`… al estilo de WordPress.
  Con varios idiomas hay uno por idioma (`/en/feed.xml`), y un artículo sin título traducido no entra en ese idioma.
- Entran las colecciones con `'schema'` Article, BlogPosting o NewsArticle; `'feed' => true|false` en la definición del
  tipo lo fuerza en cualquier sentido (las internas, `no_list` y `noindex` nunca entran). Un campo `feed_hidden`
  (casilla) en el tipo deja sacar un elemento concreto.
- Cada `<item>` lleva título, enlace, `guid`, `pubDate`, `dc:creator` (el autor de Ajustes), `<category>` por categoría
  y etiqueta, `<description>` con el resumen y `<content:encoded>` con el cuerpo completo: el HTML del editor pasado por
  los ganchos `content` (enlaces automáticos incluidos), con las URL relativas vueltas absolutas y la imagen destacada
  al principio. Las páginas del constructor sin campo html aportan los títulos y textos de sus bloques.
- Las páginas anuncian su feed en el `<head>` (`<link rel="alternate" type="application/rss+xml">`): el del sitio en
  todas y, en una colección, su categoría o uno de sus elementos, además el de la colección.
- **Gancho `feed.item`** (filtro `$fi, $type, $item, $lang`): el arreglo del elemento antes de escribirlo
  (`title`, `link`, `guid`, `date`, `author`, `categories`, `desc`, `html`, `enclosure`, `extra`). Un paquete puede
  cambiar cualquier cosa, poner un `enclosure` (`['url', 'length', 'type']`) o añadir etiquetas XML ya escapadas en
  `extra`. `feed.channel` (filtro sobre el XML del canal) permite añadir etiquetas de canal. En los ganchos `content`,
  `cms_current()['page']['route']` vale `feed` para distinguir el feed del sitio.
- **Paquete audio 1.1**: cada artículo con MP3 en el idioma del feed lleva `<enclosure url=… length=… type="audio/mpeg">`,
  así el mismo feed se suscribe en un lector de noticias o en una app de podcasts; dentro del `content:encoded` no se
  inserta el reproductor (el audio ya va adjunto).

## Vista previa de temas, páginas de muestra opcionales y créditos (1.36)

- **Vista previa sin activar**: en Diseño, cada tema instalado tiene "Vista previa ↗", que abre el sitio dibujado con ese
  tema y con sus páginas de muestra en memoria (nada se guarda; el sitio público sigue igual). La URL lleva una firma de
  una hora (`?cmstheme=clave&cmstoken=…`), los enlaces internos la conservan, la página va con `noindex` y una barra abajo
  ofrece "Activar este tema" o "Cerrar". El catálogo también la enlaza en los temas ya instalados, y la captura de cada
  tarjeta se abre en grande al pulsarla.
- **Páginas de muestra opcionales**: activar un tema ya no añade contenido. El tema activo muestra "Cargar N páginas de
  muestra", que las añade como borrador marcadas con `"sample": "<tema>"`, y después "Quitar N páginas de muestra", que
  borra solo las que conservan la marca.
- **Créditos**: `theme.json` y el catálogo admiten `author_url`, `inspired`, `inspired_url` y `url` (demo); Diseño y
  Catálogo muestran "por Autor ↗ · inspirado en X ↗ · demo ↗". Los diez temas de 1.35 enlazan al tema que los inspiró.

## Temas hijos y diez temas nuevos (1.35)

Un tema puede declarar en `theme.json` `"parent": "lienzo"` y aportar solo lo que cambia: el núcleo toma del padre el
layout, las plantillas, los bloques, los assets, los defaults y las variaciones de estilo, y el hijo pone encima su hoja
`assets/css/tema.css`, sus tipografías por defecto (`'theme_fonts' => [texto, títulos]` en `config.php`, que arranca de
`cms_parent_config()`), sus propios bloques o plantillas si los tiene, y **contenido de muestra** en
`defaults/content/<tipo>/*.json`, que se añade como borrador al activar el tema en Diseño. El padre vive en
`themes/<clave>` o es el `site/` clásico si su `theme.json` lleva `"key"`. El catálogo instala el padre solo cuando el
hijo lo requiere (`"requires": {"theme": "lienzo"}`). Diseño marca cada hijo con "sobre lienzo" y avisa si falta el padre.

Con eso llegan **diez temas** en `starters/` y en el catálogo, todos hijos del lienzo, de diseño propio (MIT) e
inspirados en los temas abiertos más usados: **Cima** (empresa, al estilo Astra), **Base** (blog minimalista, al estilo
GeneratePress), **Revista** (editorial serif, al estilo Twenty Twenty-Four), **Oceánico** (tienda y escaparate, al estilo
OceanWP), **Cadencia** (SaaS suave, al estilo Kadence), **Nieve** (startup con degradado, al estilo Neve), **Casiopea**
(institucional, al estilo del Cassiopeia de Joomla), **Hélice** (agencia en modo oscuro, al estilo Helix), **Cuaderno**
(papel y serif, al estilo del Editorial de HTML5 UP) y **Agencia** (amarillo sobre carbón, al estilo del Agency de Start
Bootstrap). Cada uno trae portada, servicios, nosotros y contacto de muestra y una captura. Ninguno copia código ni
recursos de los originales: son hojas de estilo sobre los bloques del lienzo.

## Archivos y carpetas, HTML libre y tamaño de imagen (1.34)

- **Archivos y carpetas** (Contenido → Archivos y carpetas): gestor de las carpetas propias de la raíz del sitio, fuera
  del CMS, para subir una presentación, una landing hecha a mano o cualquier conjunto de HTML, CSS, JS e imágenes con
  subcarpetas, que responde en `/nombre/`. Crea carpetas y subcarpetas, sube archivos sueltos o un **zip que se
  descomprime respetando sus carpetas**, renombra, elimina (archivos o carpetas enteras) y **edita los archivos de texto**
  con el editor de código (CodeMirror, Ctrl+S, respaldos en `data/backups/`). Nunca toca `cms/`, `site/`, `themes/`,
  `packs/`, `data/`, `uploads/` ni `admin/`; solo admite una lista cerrada de extensiones (nada de PHP) y deja en cada
  carpeta raíz un `.htaccess` que apaga PHP. El Mapa del sitio enlaza cada carpeta estática con el gestor. Se desactiva
  con `'file_manager' => false`.
- **Convertir una sección a HTML**: botón `</>` en la tarjeta de cualquier sección del constructor. La sección se dibuja
  tal como se ve y se sustituye por el bloque **HTML libre** (`estructura/html`, nuevo) con ese marcado, para retocarlo a
  mano como código. El mismo bloque sirve para insertar HTML tal cual (incrustados, mapas). Endpoint `?p=render`.
- **Imagen con tamaño real**: el selector "Ancho del contenido" de la pestaña Estilo cambia el contenedor de la sección,
  no la imagen (por eso una imagen importada, más estrecha que el contenedor, no cambiaba). Los bloques de imagen del
  lienzo y del tema Iurefficient ganan **Tamaño** (ancho del contenido, tamaño original, 320, 480, 720 o 960 px) y
  **Alineación**; el paquete estructura trae además un bloque **Imagen** genérico con lo mismo, para cualquier tema.

## Cabeceras y pies con nombre, hechos con el constructor (1.33)

**Diseño → Cabeceras y pies**: una colección interna donde cada elemento es una cabecera o un pie de página armado
con bloques, con nombre ("Cabecera principal", "Pie de la tienda", "Cabecera abogados"…), estado y vista previa en
vivo como cualquier página. Cada página del constructor elige los suyos en la barra lateral de su editor (campos
**Cabecera** y **Pie de página**, que el núcleo añade a todo tipo con un campo `sections`: predeterminada, ninguna o una
por nombre) y **Ajustes → Cabeceras y pies del constructor** fija los predeterminados. Solo lo publicado se usa en el
sitio; los borradores se ven en las vistas previas.

- El tema los dibuja con una línea en cada sitio: `$h = cms_layout_header($page); if ($h !== '') echo $h; else { …la
  cabecera de siempre… }` en `site_header()` y lo mismo con `cms_layout_footer($page)` en `site_footer()`. Si no elige
  nada, devuelven `''` y el tema pone los suyos, así que un tema sin adaptar sigue igual. La vista previa de una pieza
  avisa cuando el tema aún no llama a esas funciones y la dibuja de todos modos. Los temas lienzo, alldesign y el de
  katapolt ya las llaman.
- **Paquete `estructura`** (activo de serie donde hay constructor; se apaga en Catálogo): bloques neutros **Cabecera del
  sitio** (logotipo o nombre, menú con desplegables escribiendo `- Texto | URL` bajo una entrada, `@menu` para poner el
  menú de Diseño → Menú, uno o dos botones, barra superior, conmutador de idioma, fija al hacer scroll o transparente
  sobre la primera sección) y **Pie de página** (columnas de enlaces, `@menu`, contacto con `@ajustes` para tomar correo,
  teléfono y WhatsApp de Ajustes, redes con `@ajustes`, línea de derechos con `{year}` y enlaces legales). Toman color
  y tipografía del tema por variables `--cms-*` y admiten los fondos del vocabulario de secciones (`bg` claro u oscuro).
  El lienzo excluye estos dos bloques porque trae los suyos con los mismos campos.
- Los recursos (CSS y JS de paquetes) de la cabecera y el pie elegidos se cargan con los de la página. La colección no
  aparece en el sitio, el sitemap, el mapa ni el menú; sus vistas previas responden en `/_layout/<slug>?preview=…`.
- Se desactiva con `'layouts' => false` en `site/config.php`.

**Temas privados (1.33.1).** Los temas de clientes o con plantillas de licencia por sitio no van al catálogo público de este
repositorio: se instalan desde Diseño → "Instalar un tema (.zip)" o desde un **catálogo propio** (un JSON con sus zips en una
carpeta de tu servidor con dirección no adivinable, añadida en Catálogo → Catálogos propios). `"private": true` y `"license"`
en `theme.json` y en el catálogo se muestran en el panel con el distintivo **Privado**.

## Medios con buscador y renombrar, borrar páginas, botón + en el mapa e importador más robusto (1.32)

- **Medios**: buscador por nombre de archivo o carpeta (sin distinguir mayúsculas ni acentos, combinable con los
  filtros de tipo) y botón **Renombrar** en cada archivo: el nombre se normaliza (minúsculas, sin acentos ni espacios),
  se conserva la extensión y la carpeta, se renombra también la versión WebP y **las referencias en el contenido se
  actualizan** (ajustes, textos, menú, elementos e índices).
- **Eliminar páginas** desde el editor (botón al pie de la columna derecha) y desde el menú ⋯ del Mapa del sitio, además
  del listado. La portada (`home_item`) no se puede borrar; en colecciones en árbol, las páginas hijas de la borrada
  pasan al nivel superior en vez de perderse.
- **Mapa del sitio**: botón **+** a la vista en la raíz, en cada colección, en cada página (nueva hija) y en cada
  categoría, sin abrir el menú ⋯.
- **Panel**: las colecciones declaradas con `'group' => 'Contenido'` en `site/config.php` se funden con el grupo
  Contenido en vez de desaparecer del menú (antes el grupo propio con ese nombre chocaba con el predeterminado).
- **Ajustes → General** explica dónde se editan los textos fijos de cabecera y pie (Textos del sitio) y el menú.
- **Importar diseño**: el prompt incluye un ejemplo literal de la forma del JSON (secciones con sus campos dentro de
  `data`), así que funciona aunque el proveedor ignore el esquema; el esquema es compatible con el modo estricto de
  OpenRouter/OpenAI (`required` completo en `data` y `style`), que antes fallaba y caía en silencio a "sin esquema";
  la materialización acepta los campos aunque vengan en `fields`, `props`, `content` o sueltos en la sección, normaliza
  los nombres de campo y de bloque (mayúsculas, guiones, acentos), no envuelve dos veces los valores que ya vienen por
  idioma, admite `"#3 | pie"` e `"imagen #3"` como referencia y anota lo que descarta (campos que el bloque no tiene,
  secciones sin contenido, imágenes extraídas que el modelo no colocó). La respuesta cruda del modelo se guarda en
  `data/import/<slug>-respuesta.json` y el panel Diseño importado del editor muestra modelo, formato de respuesta
  (con aviso "sin esquema") e imágenes colocadas.

## Categorías como subsecciones y página Categorías (1.30)

Se activa por colección desde **Diseño → Categorías** (queda en Ajustes, `categories_on`) o fijándolo en el tipo con
`'categories' => true` (usa el campo `category` o `categoria`; con `['field' => 'x']` se elige otro). Con eso, cada
categoría se vuelve una **subsección con URL propia**, `/articulos/derecho/` o `/noticias/derecho/`:

- **Enrutador**: `/coleccion/categoria/` dibuja la plantilla de índice de la colección filtrada por esa categoría, con su
  título (o el título SEO de la categoría), descripción, canonical, `hreflang`, migas de pan y JSON-LD, e **indexable**.
  La plantilla recibe `$page['category']` (slug, etiqueta, URL, descripción) y `cms_items_in_category()`; una plantilla
  vieja que filtre por `?cat=` sigue funcionando porque el enrutador le pasa la etiqueta. El filtro viejo `?cat=Etiqueta`
  redirige con 301 a la subsección. `cms_url('cat:tipo', $lang, $slug)` construye la URL.
- **Registro** en `data/categories/<tipo>.json`: nombre por idioma, descripción, título y descripción SEO, orden. Se
  construye solo la primera vez con lo que ya traen los elementos. El elemento sigue guardando la etiqueta en su campo,
  así que índices, bloques y plantillas que leen `cms_f($item, 'category')` no cambian.
- **Editor**: el campo de categoría pasa a ser un **selector** con las existentes y "+ Nueva categoría…", para que no
  aparezcan "Derecho", "derecho" y "Derecho " como tres categorías. Desde el mapa, "+ Nuevo en esta categoría" abre el
  editor con la categoría puesta.
- **Diseño → Categorías**: nombre por idioma, descripción, SEO y orden por categoría; **renombrar** corrige todos los
  elementos; **fusionar** mueve los de una a otra y la borra (para erratas y duplicados); eliminar; "Añadir las que
  faltan" registra las escritas a mano. La página solo aparece si algún tipo usa categorías.
- **Mapa del sitio**: las categorías son ramas de la colección con sus elementos debajo; lo sin categoría, al final.
  **Sitemap**: entra cada subsección con algo publicado. **Listado del panel**: filtro por categoría.
- Funciones: `cms_categories($tipo)`, `cms_category($tipo, $slug)`, `cms_category_label($cat, $lang)`,
  `cms_item_category($tipo, $item)`, `cms_items_in_category($tipo, $slug)`, `cms_categories_counts($tipo)`.

Es opcional: un sitio que no lo active no cambia en nada. El tema de ejemplo lo activa en `posts`. (1.30.1: la
activación desde el panel; en 1.30.0 solo se podía desde `config.php`.)

Además, las páginas de los paquetes (Audio, Redacción IA) pasan del grupo Ajustes al grupo **Contenido** del menú, que
es lo que producen; un paquete puede pedir otro grupo con `'admin' => ['group' => 'diseno'|'ajustes'|'sistema']`.

## Panel ordenado: menú en grupos, Ajustes con pestañas y barra de guardar fija (1.29)

Con varios paquetes activos el panel se llenaba de entradas y Ajustes exigía mucho scroll con el botón Guardar al
final. Cambios, todos de panel (el núcleo de datos no se toca):

- **Menú lateral en cinco grupos plegables** (recuerdan si están abiertos): **Contenido** (las colecciones, Medios,
  Mapa del sitio y las páginas de los paquetes que producen contenido: Audio, Redacción IA…), **Diseño** (Diseño, Menú,
  Textos del sitio, Código del tema, Importar diseño), **Ajustes** (Ajustes y Redirecciones 301) y **Sistema** (Temas y paquetes, Respaldos,
  Usuarios, Actualizar), plegado por defecto; más Inicio y Manual sueltos. Las colecciones con `'group'` propio en
  `config.php` conservan su grupo. "Importar diseño" solo aparece si el tema tiene constructor.
- **Contraseña** deja de ser una entrada: la propia se cambia en Usuarios ("Tu contraseña"); `?p=password` redirige.
- **Ajustes en pestañas**: General, Contacto y redes, Marca y SEO, la sección del tema, una pestaña por paquete con
  ajustes y Cookies. Un solo formulario: **Guardar guarda todas las pestañas**. La pestaña activa va en `?tab=` (así la
  página de un paquete puede enlazar a la suya) y se conserva al guardar. **Barra de guardar fija abajo**, con aviso de
  "cambios sin guardar" y confirmación al salir con cambios.
- Lo que no era un ajuste se fue a su sitio: **Generar versiones WebP** a Medios y **Catálogos propios** a Temas y paquetes.
- **Campos condicionados**: `'show_if' => ['otro_campo' => 'valor']` en cualquier definición de campo (config, bloques,
  paquetes) lo muestra solo cuando ese control tiene ese valor (o uno de una lista). Audio y Redacción lo usan para
  enseñar solo las claves y opciones del proveedor elegido: la pestaña de Audio pasa de 21 campos a la vista a 8.
- Regla para que no vuelva a crecer: un paquete no añade entradas al menú salvo su página propia, que va en Contenido
  (o en el grupo que declare con `'admin' => ['group' => 'diseno'|'ajustes'|'sistema']`); sus ajustes van en su pestaña. Una pestaña larga se divide con subtítulos, no con otra pestaña.

## Audio (texto a voz), Redacción con IA, páginas de paquete y cron (1.28)

Dos paquetes nuevos incluidos con el núcleo, apagados por defecto (se activan en Catálogo), que son las reescrituras
de los plugins de WordPress "TTS SesoLibre" y "AI Content Generator" sobre el modelo de paquetes con código de 1.27.
Para ellos el núcleo ganó cuatro piezas, cada una pedida por un paquete real:

- **Página propia en el panel**: `'admin' => ['label' => 'Audio', 'file' => 'admin.php']` en `pack.php`. Aparece en el
  menú lateral y responde en `admin/?p=pack:<nombre>`, con `$pack` (el manifiesto) y todos los helpers del panel.
- **Gancho `admin.item.sidebar`** (acción `$type, $item`): la barra lateral del editor de un elemento ya guardado. Va dentro del `<form>` del editor: los botones propios apuntan con `form="id"` a formularios impresos en **`admin.item.after`** (1.39.1), después del editor.
- **Cron del hosting**: `/_cms/cron?token=…` (o `php cms/cron.php`) ejecuta el gancho `cron` de los paquetes activos con
  una función `$log`; el token sale de `cms_cron_token()` (derivado de `data/.secret`), un bloqueo evita solapes y el
  resumen queda en `data/cron.json`. Se programa cada 15 o 30 minutos; cada paquete decide si le toca algo.
- **`cms_http_post()`** en `cms/lib/registry.php`: POST con JSON o cuerpo crudo, respuesta de texto o binaria y error
  legible con el código HTTP.

**Paquete `audio`** (`cms/packs/audio`). Convierte artículos y páginas en MP3 y pone un reproductor al principio o al
final del cuerpo (o solo con el bloque "Reproductor de audio" y `au_player()` en temas propios). Proveedores por HTTP
puro, sin SDK: OpenAI, ElevenLabs, Azure y Google Cloud; y "prueba", que devuelve un MP3 en silencio sin clave para
revisar el flujo. Botón **Generar audio** por idioma en la barra lateral del editor; página Audio con prueba de voz y el
estado de cada colección; generación automática al publicar (opcional); máximo de caracteres para acotar el gasto. El
texto se limpia de HTML (título opcional, cuerpo y textos de las secciones del constructor), se parte por oraciones según
el límite del proveedor y los MP3 se concatenan en `uploads/audio/<tipo>/<slug>-<idioma>.mp3`; la ruta queda en el
campo `audio` del elemento, por idioma y sin respaldo a otro idioma. No lleva Amazon Polly (firma SigV4) ni Buzzsprout.

**Paquete `redaccion`** (`cms/packs/redaccion`). Escribe artículos completos sobre los temas de una lista (título,
secciones con subtítulo, resumen, categoría, imagen generada opcional con OpenAI) y resúmenes diarios de noticias por
tema (Google News RSS o cualquier feed con `{topic}`, filtrado por antigüedad, sin repetir URL, resumen fiel a los
titulares y fuentes enlazadas al final de cada sección). Guarda en la colección que elijas como borrador o publicado,
rellenando los campos según el esquema del tipo. Proveedores: OpenRouter, OpenAI, Anthropic, DeepSeek y "prueba".
Página Redacción IA con generar ahora, prueba del proveedor, historial con tokens y costo (cuando el proveedor lo
informa), y programación diaria o semanal que ejecuta el cron; la lista de temas rota en orden. Estado e historial en
`data/redaccion/`. Lo que no se portó del plugin: marca de agua en imágenes, carrusel de imágenes de las noticias y la
resolución de las URL acortadas de Google News (se enlaza la URL del feed, que redirige a la fuente).

## Paquetes con código, ganchos, caducidad y enlaces automáticos (1.27)

Un paquete ya no es solo bloques y efectos: puede traer **código** que el núcleo carga en cada petición y engancharse
en tres puntos concretos. Es el modelo de "plugin" de cms_simple, y cabe en 80 líneas de núcleo porque reutiliza lo
que ya existía (paquetes, Catálogo para activar y desactivar, instalación desde zip, Ajustes por esquema).

- **`<paquete>/inc.php`** se carga una vez por petición si el paquete está activo (al final de `cms/bootstrap.php`,
  después de `site/inc/functions.php`). Ahí van los ganchos y los helpers. Un paquete puede no traer bloques.
- **Ganchos** (`cms/lib/hooks.php`): `cms_on('gancho', $fn, $prio)` registra; `cms_apply('gancho', $valor, …)` filtra un
  valor; `cms_do('gancho', …)` avisa. Puntos del núcleo, y solo estos por ahora:
  `content` (filtro: el HTML de `cms_content()`, es decir, los campos html y los bloques de texto, con
  `cms_current()` como contexto), `head` (acción al final de `cms_head()`, para emitir `<style>`, `<script>` o `<meta>`)
  e `item.save` (acción tras guardar un elemento). La regla para que el núcleo no engorde: un punto de gancho se añade
  cuando un paquete real lo necesita, nunca "por si acaso".
- **Declaraciones en el manifiesto** en lugar de una API de interfaz: `'settings' => ['Grupo' => [campo => def]]` añade
  un grupo a Admin → Ajustes, e `'item_fields' => ['*' | tipo => [campo => def]]` añade campos a la barra lateral del
  editor (todos los tipos o los que se indiquen). Misma sintaxis de campos que `site/config.php`.
- **`cms_current()`**: lo que se está dibujando en la petición (`type`, `item`, `page`, `lang`); lo fija el enrutador.

**Caducidad en el núcleo.** Junto a "Publicar a partir de" hay **Retirar a partir de**: desde ese día el elemento deja
de verse en el sitio, los listados, el menú, los bloques de colección y el sitemap, pero sigue publicado; quita o cambia
la fecha y vuelve. Se evalúa al leer (`cms_item_is_live()`), sin cron. El listado del panel y el mapa del sitio lo marcan
como **Caducado** (`cms_item_is_expired()`), y hay filtro de caducados. La fecha de retiro debe ser posterior a la de
publicación.

**Paquete `enlaces`** (`cms/packs/enlaces`, incluido con el núcleo, apagado por defecto: se activa en Catálogo o con
`'packs' => ['enlaces']`). Enlazado interno automático: al dibujar el contenido convierte en enlace las palabras de una
lista "palabra | URL" (Ajustes → Enlaces automáticos, por idioma; las URL relativas se ajustan al idioma) y,
opcionalmente, las etiquetas de las colecciones hacia el filtro `?tag=` de su índice (apagado por defecto: esos filtros
llevan `noindex`, así que enlazarlos no aporta a buscadores). Reglas: un enlace por palabra y página (configurable),
tope de enlaces por página, largo mínimo, lista negra, nunca dentro de títulos, enlaces existentes, botones, código ni
scripts, nunca hacia la propia página, y sin `target=_blank`. Cada elemento tiene la casilla "No enlazar palabras en
este elemento". Los términos se compilan en una sola expresión regular, del más largo al más corto, con límites de
palabra Unicode (`\p{L}`, no `\b`, para que "México" no coincida dentro de "Méxicos"). Lo guardado no cambia: si cambias
la lista, cambian los enlaces. Clase `cms-autolink` y CSS propio opcional desde el `<head>`.

## Índice ligero y sitios con miles de páginas (1.26)

Hasta ahora `cms_items('tipo')` leía todos los JSON del tipo, cuerpo y secciones incluidos, en cada petición que tocara
ese tipo: un listado, el sitemap, el menú, cualquier `cms_url()` de una página en árbol y hasta la página de detalle
de un solo artículo. Con 5,000 artículos eran unos 230 ms y 40 MB por página. Ahora:

- Cada tipo tiene un **índice ligero** en `data/index/<tipo>.json` con todos sus elementos sin los campos pesados (los
  de tipo `html`, `sections` y `code`). Al guardar o borrar desde el panel se actualiza solo la entrada que cambia. Si
  alguien toca `data/content/` por fuera (un importador, rsync, `git pull`), la firma de la carpeta (cantidad de
  archivos y fecha del más nuevo) deja de coincidir y el índice se reconstruye solo en la siguiente lectura; el botón
  **Reconstruir los índices de contenido** del Inicio del panel lo fuerza. `data/index/` va en `.gitignore`.
- `cms_items('tipo')` devuelve los elementos del índice: todo lo que necesita un listado, un menú, el sitemap o un
  bloque de colección, pero sin cuerpo. Para buscar dentro del cuerpo o exportar, `cms_items('tipo', true, true)` lee
  los archivos completos como antes.
- `cms_item('tipo', $slug)` lee **solo el archivo de ese elemento**, con cuerpo y secciones: la página de detalle ya no
  carga la colección entera. `cms_tree_item()` localiza la ruta en el índice y lee ese archivo.
- Un campo `html` corto que haga falta en listados (la respuesta de una pregunta frecuente que dibuja un bloque FAQ)
  se conserva en el índice con `'index' => true` en su definición; `'index' => false` saca del índice un campo que
  no lo sea por tipo. Un tipo con `'no_index' => true` no usa índice (siempre lee completo).
- Paginación en el núcleo: `cms_paginate($items, 12)` devuelve la porción de `?pg=` con `page`, `pages` y `total`, y
  `cms_pager($pg, $base, $filtros)` dibuja `<nav class="cms-pager">` con Anterior/Siguiente y números compactos
  (primera, última y dos a cada lado); el tema pone el CSS.
- Bloque **contenido/indice**, "Índice del sitio": mapa HTML de todas las páginas publicadas, por colección (con las
  hijas anidadas bajo su padre), por año, por letra inicial o por categoría; 1 a 3 columnas; fecha y conteo por grupo
  opcionales; máximo por grupo con enlace al índice de la colección; y el grupo "Secciones" con la portada, las páginas
  fijas y los índices de las colecciones. "Todas las colecciones" salta las marcadas `noindex`. Sale del índice ligero,
  así que aguanta miles de páginas.

Medido con 5,000 artículos en el servidor de desarrollo de PHP (mediana de cinco peticiones):

| Página | 1.25 | 1.26 |
|---|---|---|
| Un artículo (`/articulos/x`) | 193 ms | 2 ms |
| Índice de artículos (`/articulos/`, 12 por página) | 228 ms | 70 ms |
| `sitemap.xml` | 247 ms | 98 ms |
| `cms_items('articulos')` en memoria | 40 MB | 23 MB |

Buscar dentro del cuerpo de miles de artículos sigue leyendo todos los archivos (`/buscar` en el tema de Iurefficient);
si algún sitio lo necesita a esa escala, el siguiente paso sería un índice de texto aparte, no una base de datos.

## Reordenar arrastrando y bandas sobre la cabecera (1.25)

En el constructor, el asa ⋮⋮ de cada sección arrastra de verdad (antes el arranque del arrastre se cancelaba porque
el evento llegaba a la tarjeta y no al asa): mientras se arrastra, todas las tarjetas se pliegan para que la lista
quepa en pantalla, y acercar el cursor al borde superior o inferior de la ventana desplaza la página. Además hay
botones ⤒ y ⤓ para mover una sección al principio o al final de un golpe.

La banda de aviso y el ticker tienen la opción **Arriba de la cabecera del sitio**. `cms_sections_top($sections)`
devuelve `[$top, $rest]`; el tema que lo admita dibuja `$top` antes de su `<header>` y `$rest` donde iban. Un tema
que no la llame ignora la opción. El tema de Iurefficient la implementa con la cabecera fija: la banda se queda
arriba y el menú baja lo que mide la banda mientras esta se ve.



El cuadro "Añadir sección" del constructor tiene un buscador arriba: filtra por nombre, descripción, grupo, clave
(`contenido/ticker`) y paquete mientras se escribe; los grupos sin coincidencias se ocultan, Enter añade el bloque
cuando queda uno solo y Escape limpia o cierra. Cada bloque de paquete muestra el nombre del paquete junto al título.

## Ticker de novedades (1.23)

Bloque `contenido/ticker`: una franja estrecha, como la banda de aviso, que enseña los últimos títulos de:

- **una colección del sitio** (artículos, proyectos…), con filtro por categoría o etiqueta;
- **un blog externo**: basta la dirección del sitio si es WordPress (se lee `/feed/` y, con categoría,
  `/category/<slug>/feed/`), o la de cualquier feed RSS 2.0, RSS 1.0 o Atom (la categoría filtra entonces por nombre).
  Si la dirección es una página HTML, se busca su `<link rel="alternate" type="application/rss+xml">`. Lo descargado
  queda en `data/cache/feed-*.json` el tiempo que elija el editor (15 minutos a 12 horas); si el blog no responde se
  sigue mostrando lo último que se leyó, y solo se vuelve a intentar pasado ese plazo. Las descargas van por
  `cms_http_get()` (https, 2 MB, 8 s). En el constructor, si no sale nada, la vista previa dice por qué y lista las
  categorías que trae el feed;
- **textos escritos a mano** ("Texto | URL").

Movimiento a elegir: cinta que se desplaza (se pausa al pasar el ratón y se detiene con "reducir movimiento"), un
título a la vez con fundido, o sin movimiento. Icono de una lista de Tabler incrustados como SVG (o un emoji o imagen
propia), etiqueta al principio, fecha opcional, enlace al final (por defecto el índice de la colección o la portada del
blog) y equis para cerrarlo que se recuerda como en la banda de aviso.

## Paquete contenido (1.17)

`cms/packs/contenido`: seis bloques que conectan las páginas con las colecciones del sitio.

- **Listado de una colección**: los últimos elementos publicados de cualquier tipo (artículos, proyectos, productos)
  en rejilla de 2, 3 o 4, en lista con imagen a un lado, o con uno destacado y el resto en columna. Filtra por
  categoría o etiqueta, elige cuántos y en qué orden, y añade un botón al índice de la colección. La página se
  actualiza sola al publicar. El selector de colección se llena desde los tipos de `site/config.php`.
- **Catálogo de tarjetas**: rejilla con imagen, etiqueta o precio, título, texto y enlace, escrita a mano.
- **Banda de aviso**: franja estrecha con anuncio, enlace y equis para cerrarla; quien la cierra no la vuelve a ver
  (queda en `localStorage`, con un nombre que el editor cambia para volver a mostrarla).
- **Ticker de novedades** (1.23): últimos títulos de una colección, de un blog externo por RSS o a mano; ver arriba.
- **Acordeón** de apartados plegables y **pasos numerados** unidos por una línea.

El marcado sigue patrones de [HyperUI](https://hyperui.dev) (Tailwind CSS, MIT, © Mark Mead), reescritos con CSS
propio y variables del tema; el aviso de copyright está en `cms/packs/contenido/LICENSES.md`.

Para que los ejemplos del manual se entiendan aunque la colección esté vacía, `cms_is_demo()` indica a un bloque que
se está dibujando un ejemplo del panel; el listado de colección inventa entonces sus tarjetas.

## Paquete marketing (1.16)

`cms/packs/marketing`: ocho secciones de página de venta y cuatro fondos animados, en PHP, CSS y JS propios, sin
librerías (solo los iconos Tabler, opcionales). Bloques: **hero con palabras rotativas** (una palabra del titular
cambia sola y el ancho se anima para que nada salte), **cuadrícula bento** (tarjetas de distinto tamaño con icono o
imagen), **pestañas con imagen** (lista de funciones que cambia la captura, con avance automático y barra de
progreso), **comparador antes y después** (tirador arrastrable), **cinta de testimonios** (una o dos filas en
sentidos opuestos, con estrellas), **precios con interruptor mensual/anual** (insignia de ahorro y plan destacado),
**línea de tiempo** (hitos que se encienden y línea que se rellena con el scroll) y **cinta de logotipos**. Efectos
para la pestaña Estilo: **aurora**, **rejilla con haz de luz**, **partículas conectadas** (canvas, reaccionan al
ratón) y **meteoros**. Todo respeta `prefers-reduced-motion` y usa las variables del tema (`--cms-accent`,
`--cms-muted`, `--cms-radius`) y `currentColor`, así que funciona igual sobre fondo claro u oscuro. Se activa con
`'packs' => ['marketing']` en `site/config.php`; el tema lienzo ya lo trae.

Los patrones de diseño son los habituales de las páginas de producto actuales y de catálogos como 21st.dev; el código
es propio y MIT, sin copiar el de ningún catálogo. Ver `cms/packs/marketing/LICENSES.md`.

## Vistas previas de bloques y Respaldos (1.8)

Desde 1.15 las vistas previas son **ejemplos en vivo**: `admin/?p=demo&block=<clave>` (o `&effect=<paquete/efecto>`)
arma en memoria una página del constructor con esa sección y datos de muestra, y el tema la dibuja en modo `?cmsbare=1`
(sin cabecera ni pie). El manual y el selector del constructor la muestran en un iframe escalado, así que siempre se ve
con el diseño actual y con los efectos funcionando. Cada bloque declara sus datos de ejemplo en `'sample' => […]`
(lo que falte se deduce de los valores por defecto y de las imágenes de muestra de `cms/assets/img/demo/`); cada efecto
declara en `'sample'` con qué bloque se demuestra (`[['block' => 'tarjetas'], ['block' => 'motion/cifras']]`, el
primero que exista en el sitio). Si el tema no usa el constructor, se sigue mostrando la imagen estática
`site/assets/previews/<clave>.*` si la hay. Admin → Respaldos: zip de `data/` y `uploads/` en `/backups`, descargar, restaurar y eliminar.

## Manual embebido (1.7)

Admin → Manual: capítulos en `cms/manual/*.md` con capturas, desde instalar hasta SEO/GEO y mantenimiento; el
capítulo de bloques lista el catálogo real del sitio. Capítulos propios en `site/manual/*.md`.

## Paquetes de bloques y efectos (1.6)

`cms/packs/<nombre>/` (compartido) o `site/packs/<nombre>/`: `pack.php` (manifiesto con efectos y recursos),
`blocks.php`, `blocks/*.php`, `assets/`, `LICENSES.md`. Se activan con `'packs' => ['visual', 'motion']` en
`site/config.php` (con opciones: `['motion' => ['site' => ['cursor']]]`). Bloques `paquete/bloque`, efectos
`paquete/efecto` (pestaña Estilo). CSS, JS y librerías se cargan solo en las páginas que los usan; las librerías
abiertas (GSAP 3.13, three.js, Swiper, GLightbox, AOS) las descarga `cms/assets/cms.js` bajo demanda
(`CMS.load('gsap')`). Los bloques de paquete usan clases neutras `cms-*` con variables `--cms-*` que el tema puede
definir, y `sections.classes` mapea la cabecera estándar a las clases del tema.
Incluidos: **visual** (galería 3D, carrusel, lightbox; shader de ondas, luz en tarjetas, degradado animado) y
**motion** (marquesina, cifras, titular, galería con parallax; texto revelado, aparición escalonada, parallax, cursor
magnético). Sin jQuery ni temas comerciales; cada paquete documenta sus licencias.

## Constructor de páginas por secciones, mapa del sitio y flujo de contenido (1.5)

- **Secciones**: un campo `'type' => 'sections'` convierte un tipo en páginas armadas con bloques que declara el
  tema en `site/blocks.php` (campos como en `config.php`, `wrap_class`, `styles` permitidos) y dibuja en
  `site/blocks/<clave>.php` (`$b` datos, `$st` estilo, `$sec`, `$lang`, `$S`, `$t`, `$page`, `$item`). El núcleo
  envuelve cada bloque en `<section class="sec sec-<clave> sec-bg-* sec-text-* sec-pad-* sec-w-* sec-align-*">`
  (más `sec-has-bg` con `--sec-bg`/`--sec-overlay`, `sec-hide-mobile`, ancla, clases); el tema implementa esas
  clases en su CSS. Paleta de fondos: `'sections' => ['palette' => [clave => etiqueta]]` en `config.php`.
  Panel: tarjetas plegables con pestañas Contenido/Estilo, selector por grupos, subir/bajar, arrastrar, duplicar,
  ocultar; **vista previa en vivo** (`admin/?p=preview`) que dibuja el formulario sin guardar con el tema en un
  iframe (escritorio/tableta/móvil); clic en una sección de la vista previa abre su tarjeta.
- **Tipos en árbol**: `'tree' => true` da página padre, ruta completa (`path`), migas de pan y resolución a
  cualquier profundidad; `'routes' => ['es' => '']` las cuelga de la raíz (con validación de segmentos reservados).
- **Mapa del sitio** (Admin → Mapa del sitio): árbol de todo lo que responde, con estado y origen; desde ahí se
  crean páginas hijas, se mueven arrastrando, se ordenan, se publican y se añaden al menú.
- **Flujo de contenido**: vista previa de borradores con token (`?preview=`), publicación programada
  (`publish_at`), versiones (últimas 10, restaurables) y duplicar.
- **Portada del constructor**: `'home_item' => ['paginas', 'inicio']` en `config.php` hace que `/` dibuje ese elemento
  (su ruta propia redirige a `/`).
- Campo `code` (textarea monoespaciado). `admin_read_item()` compartido. Elementos en memoria
  (`$GLOBALS['cms_item_override']`) y `cms_items_flush()`.

Un tema que no defina `site/blocks.php` no cambia en nada.

## Editor visual (1.4)

Barra completa (títulos 1-4, negritas, cursivas, subrayado, tachado, listas con sangría, cita, bloque de código,
línea horizontal, alineación, enlace, video, subir imagen, biblioteca, quitar formato) y botón **HTML** que cambia
a un editor de código (CodeMirror bajo demanda) para editar el HTML directamente; lo escrito ahí se guarda tal cual.
Los videos de YouTube/Vimeo se insertan como `<div class="video-embed"><iframe class="ql-video" …></div>`: el tema
debe estilizar `.video-embed` (por ejemplo `position:relative; aspect-ratio:16/9` con el iframe absoluto al 100 %);
los temas que ya estilizan `iframe.ql-video` siguen funcionando.

## Opciones del núcleo añadidas en 1.3 (todas opcionales)

- **Grupos en el menú del panel**: `'group' => 'Páginas'` en un tipo lo agrupa bajo ese encabezado plegable
  (recuerda si está abierto o cerrado). Los tipos sin grupo se listan sueltos como siempre.
- **`'noindex' => true` en un tipo**: sus detalles llevan `<meta name="robots" content="noindex">` y no entran al
  sitemap. Útil para elementos que solo se muestran embebidos en otras páginas (planes, preguntas, equipo).
- **URL canónica fija**: `'site_url' => 'https://midominio.com'` en `site/config.php` (o Ajustes → SEO → URL
  canónica, que tiene prioridad) fija el dominio en canonical, sitemap y JSON-LD aunque el sitio se abra por
  `www` u otro alias. Sin definir, se usa el host de la petición como antes.
- **`/llms.txt`**: si existe `site/llms.txt` se sirve como texto plano; `{{site}}` se sustituye por la URL del sitio.
- **Textos por defecto**: `cms_strings_all()` completa las claves que falten en `data/strings.json` con las de
  `site/defaults/strings.json`, así un tema puede añadir textos nuevos sin tocar `data/` en producción; al guardar
  desde el panel quedan en `data/`.
- `cms_jsonld_graph()` acepta `null` (páginas de `pages` sin `schema` ya no fallan).

## Actualizar el núcleo en un sitio existente

Sustituye la carpeta `cms/` por la nueva versión. `site/`, `data/` y `uploads/` no cambian.

## Seguridad

Contraseñas con `password_hash`; sesión HttpOnly/SameSite; token CSRF en todos los formularios; bloqueo de 15 min tras 5 intentos fallidos;
subida validada por tipo real de archivo (sin SVG ni ejecutables) y sin ejecución de PHP en `uploads/`; `.htaccess` impide leer `data/`, el PHP de `cms/` y `site/`.
Si el servidor no es Apache hay que replicar esas reglas.

## Apoya este proyecto

☕ Si este proyecto te sirve, puedes apoyarlo: [cómprame un café](https://buymeacoffee.com/ellaguno).

## Licencia

MIT. Incluye [Parsedown](https://github.com/erusev/parsedown) (MIT). El panel carga [Quill](https://quilljs.com/) desde CDN (BSD-3). El paquete opcional `extras/aula-interactivas` (reproductor de actividades H5P) es GPL-3.0 y se distribuye aparte.

---

## English summary

`cms_simple` is a flat-file PHP CMS: JSON content, a schema-driven admin panel (content types and fields declared in `site/config.php`),
multilingual fields with a language switcher, media library (images/PDF/video with automatic WebP), menus, site texts, settings,
301 redirects, users, a built-in code editor for theme files (with backups and PHP syntax check), and SEO out of the box (meta, canonical, hreflang, Open Graph, JSON-LD, sitemap with lastmod, robots, `<picture>`), and an RSS 2.0 feed (site, per collection and per category, with `content:encoded` full text and an audio `<enclosure>` when the audio pack generated an MP3, so it doubles as a podcast feed).
Packs extend it with page-builder blocks and, since 1.27, with code: a pack's `inc.php` is loaded on every request and can hook `content`, `head`, `item.save`, `admin.item.sidebar`, `cron` and `feed.item`, declare a settings group, per-item fields and its own admin page. Categories per collection with their own registry and indexable `/collection/category/` subsections. Scheduled publishing and an expiry date per item, no cron needed; a host cron endpoint (`/_cms/cron?token=…`) runs pack jobs. Bundled packs: `enlaces` (automatic internal linking), `audio` (text-to-speech with OpenAI, ElevenLabs, Azure or Google) and `redaccion` (AI-written articles and news digests with OpenRouter, OpenAI, Anthropic or DeepSeek).
Requires PHP 7.4+ and Apache with mod_rewrite. Copy to your web root, make `data/` and `uploads/` writable, open `/admin/` and create the first user.
The admin UI is in Spanish. MIT license.
