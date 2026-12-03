<?php
/**
 * cms_simple — enrutador público.
 * Rutas (por idioma, con prefijo /xx para los no predeterminados):
 *   /                          → plantilla "home" o, con config 'home_item' => [tipo, slug], ese elemento (constructor)
 *   /{segmento-tipo}/          → plantilla de listado del tipo (template_list)
 *   /{segmento-tipo}/{slug}    → plantilla de detalle (template_single)
 *   /{segmento-página}         → páginas estáticas de config 'pages'
 *   /{ruta/completa}           → tipos en árbol ('tree' => true; con 'routes' vacío cuelgan de la raíz)
 *   /sitemap.xml  /robots.txt  /llms.txt (site/llms.txt, si existe)  /_cms/form (POST del formulario de contacto)
 *   /feed.xml  /{segmento-tipo}/feed.xml  /{segmento-tipo}/{categoría}/feed.xml   → RSS 2.0 (lib/feed.php; también /feed)
 *   /admin/api/…               → API del contenido con token (cms/admin/api.php)
 *   /_cms/dl/{archivo}         → descarga contada de uploads/ (el .htaccess manda aquí PDF, MP3, ZIP…; lib/stats.php)
 *   lo demás                   → rutas de los paquetes (gancho 'route'), y si no, 404
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once cms_theme_file('inc/layout.php');

// ---- ruta solicitada
if (isset($_GET['p'])) {
    $path = (string) $_GET['p'];
} else {
    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (CMS_BASE !== '' && strpos($path, CMS_BASE) === 0) $path = substr($path, strlen(CMS_BASE));
    $path = preg_replace('#^/index\.php#', '', $path);
}
$path = trim(rawurldecode($path), '/');

if ($path === 'admin/api' || strpos($path, 'admin/api/') === 0) { $api_route = (string) substr($path, 9); require CMS_DIR . '/admin/api.php'; exit; }
if ($path !== '' && ($to = cms_redirect_for($path)) !== null) { header('Location: ' . $to, true, 301); exit; }
if ($path === 'robots.txt') { cms_robots(); exit; }
if ($path === 'sitemap.xml') { cms_sitemap(); exit; }
if ($path === 'llms.txt' && is_file(cms_theme_file('llms.txt'))) { header('Content-Type: text/plain; charset=utf-8'); echo str_replace('{{site}}', cms_site_url(), (string) file_get_contents(cms_theme_file('llms.txt'))); exit; }
if ($path === '_cms/form') { require CMS_DIR . '/form.php'; exit; }
if ($path === '_cms/cron') { require CMS_DIR . '/cron.php'; exit; }
if (strpos($path, '_cms/dl/') === 0) { cms_stats_download(substr($path, 8)); exit; }

// ---- idioma
$lang = cms_default_lang();
foreach (cms_langs() as $l) {
    if ($l === cms_default_lang()) continue;
    if ($path === $l || strpos($path, $l . '/') === 0) { $lang = $l; $path = trim(substr($path, strlen($l)), '/'); break; }
}
if (!in_array($lang, cms_active_langs(), true)) { header('Location: ' . cms_url('home', cms_default_lang()), true, 302); exit; }
$GLOBALS['cms_render_lang'] = $lang;   // los campos bilingües del contenido llegan resueltos a este idioma (cms_localize)
if (cms_theme_preview() !== '') {   // vista previa de un tema: sus páginas de muestra existen solo en memoria, publicadas
    header('X-Robots-Tag: noindex'); header('Cache-Control: no-store');
    foreach (glob(CMS_SITE . '/defaults/content/*/*.json') ?: [] as $sf) {
        $ty = basename(dirname($sf)); $it = cms_json_read($sf, null);
        if (!is_array($it) || empty($it['slug']) || !cms_type($ty)) continue;
        $it['status'] = 'published'; unset($it['publish_at'], $it['unpublish_at']);
        $GLOBALS['cms_item_override'][$ty][$it['slug']] = $it;
    }
}
cms_items_flush();

$S = cms_settings();
$site = $S['site_name'] ?? cms_config('name');
$t = fn(string $k, $d = '') => cms_t($k, $lang, $d);
$seg = $path === '' ? [] : explode('/', $path);

// feed RSS: /feed.xml (todo), /coleccion/feed.xml, /coleccion/categoria/feed.xml (también /feed, al estilo de WordPress)
if ($seg !== [] && in_array(end($seg), ['feed.xml', 'feed'], true) && count($seg) <= 3) {
    if (cms_feed($lang, array_slice($seg, 0, -1))) exit;
}

$alt = function (string $route, ?string $slug = null): array {
    $out = [];
    foreach (cms_active_langs() as $l) $out[$l] = cms_url($route, $l, $slug);
    return $out;
};
$home_crumb = [$t('crumb_home', $lang === 'en' ? 'Home' : 'Inicio'), cms_url('home', $lang)];

/** Borrador o programado con token de vista previa válido (?preview=…). */
function cms_preview_item(string $type, string $slug): ?array
{
    $tok = (string) ($_GET['preview'] ?? '');
    if ($tok === '') return null;
    $it = cms_item($type, $slug, false);
    if (!$it || cms_item_is_live($it)) return null;
    return hash_equals(cms_preview_token($type, $slug), $tok) ? $it : null;
}

$page = ['lang' => $lang, 'path' => $path, 'route' => '404'];
$template = null;
$item = null;
$type = null;
$def = null;

if ($seg === []) {
    $template = 'home';
    $page += ['title' => $t('home_meta_title', $site), 'desc' => $t('home_meta_desc'), 'alt' => $alt('home')];
    $page['route'] = 'home';
    $website = ['@type' => 'WebSite', '@id' => cms_site_url() . '/#website', 'url' => cms_site_url() . '/', 'name' => $site,
        'inLanguage' => $lang === 'en' ? 'en' : $lang . '-MX', 'publisher' => ['@id' => cms_site_url() . '/#organization']];
    $page['jsonld'] = [cms_jsonld_graph(cms_jsonld_org(), $website)];
    // portada del constructor: config 'home_item' => [tipo, slug]
    $hi = cms_config('home_item');
    if (is_array($hi) && ($def = cms_type((string) $hi[0]))) {
        $type = (string) $hi[0];
        $item = cms_item($type, (string) $hi[1]) ?: cms_preview_item($type, (string) $hi[1]);
        if ($item) {
            $template = $def['template_single'] ?? rtrim($type, 's');
            $page['title'] = cms_f($item, 'seo_title', $lang) ?: $t('home_meta_title', $site);
            $page['desc'] = cms_f($item, 'seo_desc', $lang) ?: ((string) cms_f($item, $def['excerpt_field'] ?? 'excerpt', $lang) ?: $t('home_meta_desc'));
            if (!empty($item[$def['image_field'] ?? 'image'])) $page['og_image'] = $item[$def['image_field'] ?? 'image'];
            if (!cms_item_is_live($item)) { $page['noindex'] = true; $page['preview'] = true; }
        } else { $type = null; $def = null; }
    }
} else {
    // tipos de contenido
    foreach (cms_config('types') as $k => $d) {
        if (!empty($d['internal'])) continue;
        $d += ['key' => $k];
        if ($seg[0] !== cms_segment($d, $lang)) continue;
        if (count($seg) === 1 && empty($d['no_list'])) {
            // filtro viejo ?cat=Etiqueta → la subsección /coleccion/categoria/ (301), si el tipo usa categorías
            if (($_GET['cat'] ?? '') !== '' && ($_GET['q'] ?? '') === '' && ($_GET['tag'] ?? '') === '' && cms_categories_field($k) !== null
                && ($cs = cms_category_slug_of($k, (string) $_GET['cat'])) !== '' && cms_category($k, $cs)) {
                header('Location: ' . cms_url('cat:' . $k, $lang, $cs) . (!empty($_GET['pg']) ? '?pg=' . (int) $_GET['pg'] : ''), true, 301); exit;
            }
            $template = $d['template_list'] ?? $k;
            $type = $k; $def = $d;
            $filtered = ($_GET['q'] ?? '') !== '' || ($_GET['tag'] ?? '') !== '' || ($_GET['cat'] ?? '') !== '';
            $label = $t($k . '_title', $d['label'] ?? $k);
            $page += ['title' => $t($k . '_meta_title', $label) . ' · ' . $site, 'desc' => $t($k . '_meta_desc'), 'alt' => $alt('list:' . $k), 'noindex' => $filtered];
            $page['route'] = 'list:' . $k;
            // índice hecho con el constructor ('list_page' => [tipo, slug], 1.55): la página dibuja el listado
            $lp = $d['list_page'] ?? null;
            if (!$filtered && is_array($lp) && count($lp) >= 2 && ($lpd = cms_type((string) $lp[0]))) {
                $lpi = cms_item((string) $lp[0], (string) $lp[1]) ?: cms_preview_item((string) $lp[0], (string) $lp[1]);
                if ($lpi) {
                    $item = $lpi; $type = (string) $lp[0]; $def = $lpd;
                    $template = $lpd['template_single'] ?? rtrim($type, 's');
                    $page['title'] = cms_f($lpi, 'seo_title', $lang) ?: ((string) cms_f($lpi, $lpd['title_field'] ?? 'title', $lang) ?: $label) . ' · ' . $site;
                    $page['desc'] = cms_f($lpi, 'seo_desc', $lang) ?: ((string) cms_f($lpi, $lpd['excerpt_field'] ?? 'excerpt', $lang) ?: $page['desc']);
                    if (!empty($lpi[$lpd['image_field'] ?? 'image'])) $page['og_image'] = $lpi[$lpd['image_field'] ?? 'image'];
                    $page['list_page'] = $k;
                    if (!cms_item_is_live($lpi)) { $page['noindex'] = true; $page['preview'] = true; }
                }
            }
            $page['jsonld'] = [cms_jsonld_graph(cms_jsonld_org(), cms_jsonld_breadcrumbs([$home_crumb, [$label, cms_url('list:' . $k, $lang)]]))];
        } elseif (count($seg) === 2 && (($item = cms_item($k, $seg[1])) || ($item = cms_preview_item($k, $seg[1])))) {
            $template = $d['template_single'] ?? rtrim($k, 's');
            $type = $k; $def = $d;
            $title = (string) cms_f($item, $d['title_field'] ?? 'title', $lang);
            $url = cms_url('item:' . $k, $lang, $item['slug']);
            $label = $t($k . '_title', $d['label'] ?? $k);
            $page += ['slug' => $item['slug'],
                'title' => cms_f($item, 'seo_title', $lang) ?: $title . ' · ' . $site,
                'desc' => cms_f($item, 'seo_desc', $lang) ?: (string) cms_f($item, $d['excerpt_field'] ?? 'excerpt', $lang),
                'alt' => $alt('item:' . $k, $item['slug']),
                'og_image' => $item[$d['image_field'] ?? 'image'] ?? '',
                'og_type' => in_array($d['schema'] ?? '', ['Article', 'BlogPosting', 'NewsArticle'], true) ? 'article' : 'website',
                'noindex' => !empty($d['noindex'])];
            $page['route'] = 'item:' . $k;
            if (!cms_item_is_live($item)) { $page['noindex'] = true; $page['preview'] = true; }
            $page['jsonld'] = [cms_jsonld_graph(cms_jsonld_org(), cms_jsonld_breadcrumbs([$home_crumb, [$label, cms_url('list:' . $k, $lang)], [$title, $url]]), cms_jsonld_item($d, $item, $lang, $url))];
        } elseif (count($seg) === 2 && empty($d['no_list']) && cms_categories_field($k) !== null && ($cat = cms_category($k, $seg[1]))) {
            // subsección por categoría: el índice de la colección filtrado, indexable, con su título y descripción
            $template = $d['template_list'] ?? $k;
            $type = $k; $def = $d;
            $label = $t($k . '_title', $d['label'] ?? $k);
            $cl = cms_category_label($cat, $lang);
            $curl = cms_url('cat:' . $k, $lang, $cat['slug']);
            $page += ['title' => (cms_category_text($cat, 'seo_title', $lang) ?: $cl . ' · ' . $label) . ' · ' . $site,
                'desc' => cms_category_text($cat, 'seo_desc', $lang) ?: cms_category_text($cat, 'desc', $lang),
                'alt' => $alt('cat:' . $k, $cat['slug']), 'noindex' => !empty($d['noindex']),
                'category' => $cat + ['label_text' => $cl, 'url' => $curl, 'type' => $k]];
            $page['route'] = 'cat:' . $k;
            $page['jsonld'] = [cms_jsonld_graph(cms_jsonld_org(), cms_jsonld_breadcrumbs([$home_crumb, [$label, cms_url('list:' . $k, $lang)], [$cl, $curl]]))];
            $_GET['cat'] = $cl;   // compatibilidad: una plantilla de índice que filtra por ?cat= funciona sin cambios
        }
        break;
    }
    // páginas estáticas
    if ($template === null && count($seg) === 1) {
        foreach (cms_config('pages') as $k => $d) {
            $d += ['key' => $k];
            if ($seg[0] !== cms_segment($d, $lang)) continue;
            $template = $d['template'] ?? $k;
            $label = $t($k . '_title', $d['label'] ?? $k);
            $page += ['title' => $t($k . '_meta_title', $label) . ' · ' . $site, 'desc' => $t($k . '_meta_desc'), 'alt' => $alt('page:' . $k), 'noindex' => !empty($d['noindex'])];
            $page['route'] = 'page:' . $k;
            $page['jsonld'] = [cms_jsonld_graph(cms_jsonld_org(), cms_jsonld_breadcrumbs([$home_crumb, [$label, cms_url('page:' . $k, $lang)]]),
                !empty($d['schema']) ? ['@type' => $d['schema'], 'url' => cms_abs_url(cms_url('page:' . $k, $lang)), 'name' => $label, 'mainEntity' => ['@id' => cms_site_url() . '/#organization']] : null)];
            break;
        }
    }
}

// vista previa de una cabecera o pie del constructor (/_layout/<slug>?preview=token): la página de muestra con la pieza puesta
if ($template === null && count($seg) === 2 && $seg[0] === '_layout' && cms_layouts_enabled()) {
    $lit = cms_item(CMS_LAYOUTS, $seg[1], false);
    if ($lit && hash_equals(cms_preview_token(CMS_LAYOUTS, (string) $lit['slug']), (string) ($_GET['preview'] ?? ''))) {
        $template = '_layout'; $type = CMS_LAYOUTS; $def = cms_type($type); $item = $lit;
        $page += ['title' => (string) ($lit['title'] ?? '') . ' · ' . $site, 'desc' => '', 'alt' => $alt('home'), 'noindex' => true, 'preview' => true, 'layout_preview' => $lit];
        $page['route'] = 'layout';
    }
}

// tipos en árbol: /ruta/completa (raíz) o /segmento/ruta/completa
if ($template === null && $seg !== []) {
    foreach (cms_config('types') as $k => $d) {
        if (empty($d['tree']) || !empty($d['internal'])) continue;
        $d += ['key' => $k];
        $tseg = cms_segment($d, $lang);
        $rel = $path;
        if ($tseg !== '') { if (strpos($path, $tseg . '/') !== 0) continue; $rel = substr($path, strlen($tseg) + 1); }
        $item = cms_tree_item($k, $rel);
        if ($item && cms_is_home_item($k, $item['slug'])) { header('Location: ' . cms_url('home', $lang), true, 301); exit; }
        if ($item && ($lt = cms_list_page_of($k, (string) $item['slug'])) !== '') { header('Location: ' . cms_url('list:' . $lt, $lang), true, 301); exit; }
        if (!$item && ($_GET['preview'] ?? '') !== '') { $cand = cms_tree_item($k, $rel, false); if ($cand && !cms_item_is_live($cand) && hash_equals(cms_preview_token($k, $cand['slug']), (string) $_GET['preview'])) $item = $cand; }
        if (!$item) continue;
        $template = $d['template_single'] ?? rtrim($k, 's');
        $type = $k; $def = $d;
        $title = (string) cms_f($item, $d['title_field'] ?? 'title', $lang);
        $url = cms_url('item:' . $k, $lang, $item['slug']);
        $crumbs = [$home_crumb];
        foreach (cms_tree_ancestors($k, $item, false) as $a) $crumbs[] = [(string) cms_f($a, $d['title_field'] ?? 'title', $lang), cms_url('item:' . $k, $lang, $a['slug'])];
        $crumbs[] = [$title, $url];
        $page += ['slug' => $item['slug'], 'title' => cms_f($item, 'seo_title', $lang) ?: $title . ' · ' . $site,
            'desc' => cms_f($item, 'seo_desc', $lang) ?: (string) cms_f($item, $d['excerpt_field'] ?? 'excerpt', $lang),
            'alt' => $alt('item:' . $k, $item['slug']), 'og_image' => $item[$d['image_field'] ?? 'image'] ?? '', 'og_type' => 'website',
            'noindex' => !empty($d['noindex']) || !cms_item_is_live($item), 'crumbs' => $crumbs];
        $page['route'] = 'item:' . $k;
        if (!cms_item_is_live($item)) $page['preview'] = true;
        $page['jsonld'] = [cms_jsonld_graph(cms_jsonld_org(), cms_jsonld_breadcrumbs($crumbs), cms_jsonld_item($d, $item, $lang, $url))];
        break;
    }
}

// rutas propias de los paquetes (gancho 'route', 1.41): lo que nada de lo anterior atendió. La función recibe los
// segmentos (sin el prefijo de idioma) y el idioma; puede atender un POST y redirigir (aún no hay salida) o devolver
// ['file' => plantilla absoluta, 'page' => [title, desc, alt, noindex…], 'type' => …, 'item' => …] para dibujarla
// entre site_header() y site_footer() del tema. null = no es suya.
$tplFile = '';
if ($template === null && $seg !== [] && cms_has_hook('route')) {
    $r = cms_apply('route', null, $seg, $lang);
    if (is_array($r) && is_file((string) ($r['file'] ?? ''))) {
        $tplFile = (string) $r['file'];
        $template = 'route';
        $type = isset($r['type']) ? (string) $r['type'] : null; $def = $type ? cms_type($type) : null;
        $item = is_array($r['item'] ?? null) ? $r['item'] : null;
        $page = array_replace($page, (array) ($r['page'] ?? []));
        $page += ['title' => $site, 'desc' => '', 'alt' => [$lang => CMS_BASE . '/' . ($lang === cms_default_lang() ? '' : $lang . '/') . $path]];
        $page['route'] = (string) ($r['page']['route'] ?? 'route');
    }
}

if ($template === '_layout') {
    $page['canonical'] = cms_abs_url(cms_url('home', $lang));
    $page['sections'] = (array) ($item['sections'] ?? []);
    $GLOBALS['cms_current'] = ['type' => $type, 'item' => $item, 'page' => $page, 'lang' => $lang];
    cms_layout_preview_page($page);
    exit;
}
// plantilla: la del tema; un paquete puede dar la suya cuando el tema no la trae (gancho 'template', 1.41)
if ($template !== null && $tplFile === '') $tplFile = (string) cms_apply('template', cms_theme_file('templates/' . $template . '.php'), $template, is_string($type) ? $type : '', $page['route']);
if ($template === null || !is_file($tplFile)) {
    http_response_code(404);
    $template = '404';
    $tplFile = cms_theme_file('templates/404.php');
    $page += ['title' => $t('not_found_title', '404') . ' · ' . $site, 'desc' => '', 'alt' => $alt('home'), 'noindex' => true];
}
if ($template !== '404' && !defined('CMS_RESOLVE')) cms_lang_negotiate($lang, $page, is_string($type ?? null) ? $type : '', is_array($item ?? null) ? (string) ($item['slug'] ?? '') : '');   // Ajustes → idioma según el visitante
$page['canonical'] = cms_abs_url($page['alt'][$lang] ?? cms_url('home', $lang));
if (is_array($item ?? null) && is_array($item['sections'] ?? null)) $page['sections'] = $item['sections'];
$GLOBALS['cms_current'] = ['type' => $type, 'item' => is_array($item ?? null) ? $item : null, 'page' => $page, 'lang' => $lang];   // cms_current(), para los ganchos
// los bloques de la cabecera y el pie elegidos cuentan para los recursos (CSS/JS de paquetes) de la página
foreach (['header', 'footer'] as $lk) if (($lit = cms_layout($lk, $page)) !== null) $page['sections'] = array_merge((array) ($page['sections'] ?? []), (array) ($lit['sections'] ?? []));
$GLOBALS['cms_current']['page'] = $page;

// el panel pregunta qué es esta dirección (Ver y editar, admin/?p=sitio&resolve=…): hasta aquí, sin dibujar ni contar la visita
if (defined('CMS_RESOLVE')) return;
// estadísticas (lib/stats.php): al terminar, si la página respondió 200 y no es de un bot ni de alguien del panel
if ($template !== '404') register_shutdown_function('cms_stats_page', $page, is_string($type ?? null) ? $type : '', is_array($item ?? null) ? (string) ($item['slug'] ?? '') : '');

site_header($page);
require $tplFile;
site_footer($page);
