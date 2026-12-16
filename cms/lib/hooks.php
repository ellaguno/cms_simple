<?php
/**
 * cms_simple — ganchos mínimos para que un paquete (o el tema) intervenga en el núcleo sin tocarlo.
 *
 *   cms_on('nombre', $fn, $prio = 10)   registra una función (menor prioridad = antes)
 *   cms_apply('nombre', $valor, ...$x)  filtro: pasa $valor por cada función registrada y devuelve el resultado
 *   cms_do('nombre', ...$x)             acción: llama a cada función registrada, sin retorno
 *
 * Puntos de gancho del núcleo (se añade uno solo cuando un paquete real lo necesita):
 *   content    filtro  ($html, $ctx)     en cms_content(): el HTML de un campo html o de un bloque de texto, antes de
 *                                        dibujarlo. $ctx = cms_current(): 'type', 'item', 'page', 'lang' de la petición.
 *   head       acción  ($page)           al final de cms_head(): para emitir <style>, <script> o <meta> propios.
 *   item.save  acción  ($type, $item)    tras guardar un elemento desde el panel (o con cms_item_save()).
 *   item.remove.block  filtro ('', $type, $slug, $item)  en cms_item_remove() (1.56), antes de borrar: un texto
 *                                        no vacío impide el borrado y es el motivo que ve el usuario (p. ej. el aula
 *                                        no deja borrar un curso que todavía tiene lecciones).
 *   admin.item.sidebar  acción ($type, $item)  en la barra lateral del editor de un elemento ya guardado (1.28):
 *                                        para botones o información propios del paquete (echo HTML). Está dentro del
 *                                        <form> del editor: sin <form> propios (no se anidan); botones con form="id".
 *   admin.item.after    acción ($type, $item)  después del <form> del editor (1.39.1): para los <form> de esos botones.
 *   admin.list.actions  acción ($type)  en la lista de una colección, junto a «+ Nuevo» (1.61): botones propios del
 *                                        paquete (echo HTML; p. ej. el aula pone «Subir e importar un curso» en Cursos).
 *   route      filtro  (null, $seg, $lang)  en el enrutador, para una URL que nada atendió (1.41): devuelve
 *                                        ['file' => plantilla, 'page' => [...], 'type', 'item'] o null. Puede atender
 *                                        un POST y redirigir: todavía no se ha enviado nada al navegador.
 *   template   filtro  ($file, $plantilla, $tipo, $ruta)  ruta de la plantilla del tema que se va a dibujar (1.41):
 *                                        un paquete da la suya cuando el tema no la tiene (is_file($file) es false).
 *   layout.choice  filtro ('', $kind, $page, $item)  en cms_layout() (1.49), cuando la página no elige cabecera o pie:
 *                                        el slug de una pieza de Diseño → Cabeceras y pies, 'none' (la del tema) o ''
 *                                        (la predeterminada de Ajustes). $kind: header | footer.
 *   sitemap.item  filtro (true, $tipo, $item)  en /sitemap.xml (1.52): false deja fuera ese elemento (p. ej. un curso
 *                                        que solo ven los alumnos con cuenta).
 *   cron       acción  ($log)            cuando el cron del hosting llama a /_cms/cron?token=… (o php cms/cron.php).
 *                                        $log es una función ($mensaje) para dejar constancia en data/cron.json.
 *
 * Un paquete registra sus ganchos en <paquete>/inc.php, que el arranque carga una vez si el paquete está activo.
 * Además del manifiesto: 'admin' => ['label' => 'Audio', 'file' => 'admin.php'] da al paquete una página en el panel
 * (?p=pack:<nombre>, con $pack disponible), que aparece en el menú lateral. Y 'types' => [clave => definición] añade
 * colecciones como las de config.php (1.41); si el tema ya declara esa clave, gana la del tema.
 */
declare(strict_types=1);

function cms_on(string $hook, callable $fn, int $prio = 10): void
{
    $GLOBALS['cms_hooks'][$hook][$prio][] = $fn;
}

function cms_has_hook(string $hook): bool
{
    return !empty($GLOBALS['cms_hooks'][$hook]);
}

/** Lista de funciones de un gancho, ordenadas por prioridad. */
function cms_hook_fns(string $hook): array
{
    $h = (array) ($GLOBALS['cms_hooks'][$hook] ?? []);
    if (!$h) return [];
    ksort($h);
    return array_merge(...array_values($h));
}

function cms_apply(string $hook, $value, ...$args)
{
    foreach (cms_hook_fns($hook) as $fn) $value = $fn($value, ...$args);
    return $value;
}

function cms_do(string $hook, ...$args): void
{
    foreach (cms_hook_fns($hook) as $fn) $fn(...$args);
}
