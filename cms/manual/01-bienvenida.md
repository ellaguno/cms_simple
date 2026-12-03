# 1. Bienvenida: qué es este panel y cómo pensarlo

> Las tres ideas que explican todo lo demás, y un recorrido por el panel en dos minutos.

## La idea central

Este sistema separa dos trabajos que en otros gestores se mezclan:

- **Quien escribe decide qué va en la página y en qué orden.** Añade secciones, escribe textos, sube imágenes, publica.
- **Quien programa el tema decide cómo se ve.** Tipografía, colores, espacios, animaciones.

Por eso en el panel no encontrarás controles de "margen izquierdo" ni "color de este título". Encontrarás secciones con contenido y una pestaña de estilo con opciones acotadas, como el fondo de una paleta o el ancho. Esa restricción es a propósito: mantiene el sitio coherente y hace que editar sea rápido y sin miedo.

## Tres cosas que conviene saber

1. **Todo lo que editas se guarda en archivos**, dentro de la carpeta `data/` del sitio. No hay base de datos. Respaldar el sitio es copiar esa carpeta y `uploads/`. Cada guardado conserva la versión anterior.
2. **Nada se publica hasta que lo marcas como publicado.** Un borrador se puede ver con el enlace de vista previa, pero no aparece en el sitio ni en buscadores.
3. **El sitio es un árbol.** Hay una portada, páginas que cuelgan de la raíz o de otras páginas, y colecciones como artículos o planes. El Mapa del sitio lo dibuja completo.

## Modo simple y todas las opciones

Al entrar, el panel abre en **modo simple**: tu sitio en un recuadro y un menú corto (Ver y editar, Nueva página, cada colección de contenido, Imágenes y archivos, Menú del sitio, Ayuda).

- **Ver y editar**: navega tu sitio dentro del recuadro, con clics o con «Ir a una página…». Arriba se lee qué página estás viendo, si está visible o en borrador y cuándo se cambió. **Editar esta página** abre su editor. Al pasar el ratón sobre una parte (una sección, la cabecera, el pie o el menú) aparece **Cambiar esta parte**, que abre el editor justo en esa parte.
- **En el editor**, el modo simple esconde lo avanzado: SEO, fechas de publicación y retiro, la URL, el orden, la cabecera y el pie de cada página, la pestaña Estilo de las secciones y convertir a HTML. Siguen en el formulario y se guardan igual. **Guardar y ver en el sitio** te regresa al recuadro en esa página, y **Deshacer el último guardado** vuelve a como estaba antes.
- **Nueva página** pregunta tres cosas: cómo se llama, cómo se ve (en blanco, un modelo del tema o «como otra página», con miniaturas) y dónde va (dentro de qué página, si ya se ve y si entra al menú). Si la creas oculta con «Agregarla al menú», el enlace se pone solo cuando la publicas.
- **Mis datos**: nombre, logotipo, correos, teléfono, WhatsApp y redes en una sola página. Al señalar el pie del tema en Ver y editar aparece «Cambiar mis datos».
- **Menú del sitio**: cada enlace elige su página de una lista; «Otra dirección…» permite escribir una a mano.
- **Todas las opciones** (abajo a la izquierda) abre el panel completo que se describe en el resto de este capítulo, y **Volver al modo simple** regresa. Cada usuario conserva el modo que eligió.

En **Usuarios**, un usuario puede ser **administrador** (todo el panel) o **editor**. Un editor trabaja solo en el modo simple: cambia páginas, entradas, imágenes y el menú, pero no entra a Diseño, Ajustes ni Sistema. Sirve para entregar el sitio a un cliente.

Un tema puede marcar un campo propio como avanzado con `'advanced' => true` para que el modo simple no lo muestre.

## El panel en dos minutos (todas las opciones)

![Inicio del panel](img/panel-inicio.png)

- **Inicio**: conteos, accesos rápidos y últimos cambios.
- **Contenido** (grupo plegable): cada colección de contenido (las páginas libres se arman con secciones; los artículos, con el editor visual; los planes, preguntas o integrantes son piezas que las páginas muestran), **Medios** (imágenes, PDF y video subidos), el **Mapa del sitio** (el árbol de todo lo que responde en el sitio, con su estado; desde ahí se crean, mueven y publican páginas) y las páginas de los paquetes que producen contenido (Audio, Redacción IA).
- **Diseño** (grupo): el tema y sus variaciones, el **Menú**, los **Textos del sitio** que no pertenecen a ninguna página, las **Categorías** de las colecciones que las usan, el **Código del tema** (solo para quien programa) e **Importar diseño** cuando el tema tiene constructor.
- **Ajustes** (grupo): la configuración general en pestañas (General, Contacto y redes, Marca y SEO, tema, un paquete por pestaña, Cookies), con un solo botón Guardar siempre a la vista; y **Redirecciones 301** para que las URL viejas sigan funcionando.
- **Sistema** (grupo, plegado): Temas y paquetes, Respaldos, Usuarios (ahí cambias tu contraseña) y Actualizar.
- **Manual**: este texto.

## Cómo seguir

Si el sitio es nuevo, sigue el capítulo [Tu primer portal desde cero](cap:02-primer-portal). Si el sitio ya existe y solo vas a editar, ve directo a [Construir una página con secciones](cap:04-construir-paginas) y a [Artículos y el editor visual](cap:06-articulos-y-editor).
