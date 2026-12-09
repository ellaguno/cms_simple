# 13. Audio y redacción con IA

> Dos paquetes que se activan en Catálogo: uno convierte tus artículos en audio y otro escribe artículos y resúmenes de noticias. Los dos funcionan sin clave con un proveedor de prueba, para que veas el flujo antes de pagar nada.

## Antes de empezar

Ve a **Catálogo → Paquetes instalados** y activa **Audio: texto a voz** o **Redacción con IA** (o los dos). Cada uno añade un grupo en **Ajustes** y una página en el menú lateral. Con el proveedor **Prueba** que traen por defecto no se conecta a ningún servicio: el audio es un MP3 en silencio y el artículo es un texto de muestra. Cuando el flujo te convenza, elige un proveedor real y pega su clave.

Las claves se guardan en `data/settings.json`, que no se sirve por internet. Aun así, usa claves con límite de gasto: cada proveedor cobra por carácter o por token.

## Audio: texto a voz

En **Ajustes → Audio** eliges proveedor y voz: OpenAI, ElevenLabs, Cartesia, Azure o Google Cloud. Con Cartesia pegas la clave y el ID de la voz (de su biblioteca en play.cartesia.ai) y puedes ajustar la velocidad.

**Voces.** En un sitio con varios idiomas, cada proveedor tiene una voz por idioma (por ejemplo, es-MX-DaliaNeural para el español y en-US-JennyNeural para el inglés): el audio de cada idioma se genera con la suya, y si un idioma no tiene voz se usa la del principal. Además puedes anotar **otras voces** (una por línea: el ID y, si quieres, `|` y un nombre para reconocerla). Con más de una voz disponible, junto a *Generar audio* aparece un selector para elegir con cuál se genera ese artículo; la elegida se recuerda, así que *Volver a generar* y el automático la repiten. Con OpenAI se puede elegir cualquiera de sus voces sin anotarlas. Ahí decides también el estilo del reproductor y dónde va (al principio o al final del texto, o solo donde tú lo pongas), en qué colecciones se ofrece, si se lee el título y el máximo de caracteres a convertir.

En cada artículo, la barra lateral del editor tiene **Generar audio**, uno por idioma. Convierte el texto tal como está guardado (guarda antes tus cambios), tarda unos segundos por cada 4,000 caracteres y deja el MP3 en `uploads/audio/`. Si editas el texto después, vuelve a generar: el audio no se actualiza solo. **Quitar** borra el archivo.

La página **Audio** del menú tiene **Probar conexión**, que comprueba la clave (y la voz, si el proveedor lo permite) sin convertir nada ni gastar créditos, y **Probar la voz**, que convierte una frase corta con la voz que elijas. Debajo hay una tabla por colección con qué elementos tienen audio y cuáles no, con los mismos botones.

Opciones útiles:

- **Números**: las voces en español suelen tomar la coma como decimal, así que "4.7 millones" se oye mal y "1,000" sale como "uno coma cero cero cero". Indica cómo escribes los números (punto decimal, como en México, o coma decimal, como en España) y antes de convertir se escriben "4 punto 7" y "1000". Fechas, versiones y direcciones IP no se tocan, ni el texto en inglés.
- **Partes que no se leen**: clases (`.clase`) o ID (`#id`) de lo que la voz se salta. De serie, las fuentes de los resúmenes de noticias (`.cms-fuentes`); añade, por ejemplo, la clase de tus referencias numeradas. Lo marcado con `aria-hidden="true"` nunca se lee.
- **Automático al publicar**: genera el audio al guardar un elemento publicado que no lo tenga. Cómodo, pero el guardado tarda más.
- El estilo **compacto** (el de serie) es una píldora pequeña con botón redondo, título, tiempo, una onda que se rellena al avanzar (clic o arrastre para saltar; flechas del teclado ±5 s), velocidad (1× a 2×) y descarga. Toma el color de acento del tema (`--cms-accent`) y se ve igual en Firefox, Chrome y Safari, en temas claros y oscuros. El estilo **del navegador** usa el reproductor nativo, que cambia de un navegador a otro. Un tema puede ajustar el compacto con `.cms-audio` y las variables `--au-accent` y `--au-on-accent`.
- En una página del constructor, el bloque **Reproductor de audio** pone el reproductor donde quieras, con un texto al lado; sin archivo indicado usa el audio de esa página.
- Puedes escribir a mano la ruta de un MP3 propio (subido por FTP a `uploads/`) en el campo Audio del elemento.
- **Podcast sin más trabajo**: cada artículo con audio lleva su MP3 adjunto en el feed RSS del sitio (`/feed.xml`, o el de la colección, `/blog/feed.xml`). Esa dirección se da de alta en Apple Podcasts, Spotify o cualquier app de podcasts y los episodios aparecen solos al publicar; ver [SEO](cap:07-seo).

## Redacción con IA

En **Ajustes → Redacción con IA** eliges el proveedor (OpenRouter da acceso a casi cualquier modelo con una sola clave; también OpenAI, Anthropic y DeepSeek) y el modelo: la lista trae los recomendados de cada proveedor (con Anthropic, Claude Opus 5.5 de serie) y admite cualquier otro ID. Si el modelo guardado no es del proveedor elegido o ya fue retirado, se usa el recomendado, la colección donde se guardan los textos y si entran como **borrador** (recomendado: los revisas y publicas tú) o publicados.

**Artículos.** Escribe una lista de temas, uno por línea, y la longitud y el número de secciones. En la página **Redacción IA**, elige un tema de la lista o escribe uno nuevo y pulsa *Escribir artículo*: en uno o dos minutos se abre el borrador con título, resumen, secciones con subtítulo y, si lo activaste, una imagen generada. Las instrucciones de estilo se aplican a todo lo que se escriba.

**Resumen de noticias.** Escribe los temas del resumen (o deja la lista vacía para la portada general). Cada tema busca en Google News las noticias de las últimas horas, descarta las que ya se usaron, pide un resumen que se ciña a los titulares y deja las fuentes enlazadas al final de cada sección. *Resumir las noticias de hoy* lo hace en el momento. En el título del resumen, `{fecha}` (o `{date}`) se cambia por la fecha del día.

**Programación.** Un artículo al día o por semana (toma el siguiente tema de la lista cada vez) y un resumen de noticias diario, a partir de la hora que indiques. Para que ocurra solo, el hosting tiene que llamar cada 15 o 30 minutos a la dirección que muestra la página Redacción IA (en cPanel, *Trabajos de cron*). Sin ese cron, el botón *Ejecutar lo pendiente ahora* hace lo mismo a mano.

**Historial.** La página lista cada generación con su resultado, los tokens que gastó y el costo cuando el proveedor lo informa (OpenRouter lo hace). Desde ahí se abre cada texto.

## Qué revisar antes de publicar

Un modelo escribe con soltura, no con verdad. Antes de publicar un artículo generado, comprueba los datos y las cifras, quita lo que suene a relleno y añade lo que solo tú sabes. En los resúmenes de noticias, las fuentes enlazadas sirven justo para eso: abre dos o tres y confirma que el resumen dice lo que dicen ellas.
