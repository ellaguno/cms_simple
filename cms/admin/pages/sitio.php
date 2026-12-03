<?php
/**
 * Ver y editar (modo simple, 1.58): el sitio real en un recuadro. Se navega con clics o con el selector de páginas; la
 * barra dice qué página es y lleva a su editor, y al pasar el ratón sobre una parte (sección del constructor, cabecera
 * o pie) aparece «Cambiar esta parte», que abre el editor con esa sección y vuelve aquí al guardar.
 *
 * ?resolve=<dirección del sitio> devuelve en JSON qué es esa dirección: el enrutador público la atiende hasta antes de
 * dibujarla (CMS_RESOLVE) y aquí se lee el tipo, el elemento, sus secciones y la cabecera y el pie que lleva.
 */
declare(strict_types=1);

/** Dirección relativa al sitio (sin esquema ni host), tal como la ve el recuadro. */
function admin_explore_rel(string $url): string
{
    return (string) preg_replace('#^https?://[^/]+#i', '', $url);
}

/** Secciones visibles de un elemento: [{id, dom, label}] (dom = el id que lleva en la página: su ancla o sec-<id>). */
function admin_explore_sections(array $sections): array
{
    $out = [];
    foreach (array_values($sections) as $i => $sec) {
        if (!is_array($sec) || !empty($sec['hidden'])) continue;
        $bd = cms_block((string) ($sec['type'] ?? ''));
        if (!$bd) continue;
        $id = (string) ($sec['id'] ?? ('s' . $i));
        $anchor = !empty($sec['style']['anchor']) ? cms_slugify((string) $sec['style']['anchor']) : '';
        $out[] = ['id' => $id, 'dom' => $anchor !== '' ? $anchor : 'sec-' . $id, 'label' => (string) $bd['label']];
    }
    return $out;
}

if (isset($_GET['resolve'])) {
    $rel = (string) $_GET['resolve'];
    $parts = parse_url($rel) ?: [];
    $rpath = (string) ($parts['path'] ?? '/');
    if (CMS_BASE !== '' && strpos($rpath, CMS_BASE) === 0) $rpath = substr($rpath, strlen(CMS_BASE));
    parse_str((string) ($parts['query'] ?? ''), $rq);
    $editor = admin_is_editor();
    // si el enrutador termina antes (redirección, archivo de un paquete…), se responde «otra cosa» en vez de seguirla
    $GLOBALS['cms_resolve_done'] = false;
    register_shutdown_function(function () {
        if ($GLOBALS['cms_resolve_done']) return;
        while (ob_get_level()) ob_end_clean();
        header_remove('Location'); header_remove('Content-Disposition');
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo '{"kind":"other"}';
    });
    define('CMS_RESOLVE', true);
    $_GET = ['p' => trim($rpath, '/')] + $rq;
    $_SERVER['REQUEST_METHOD'] = 'GET';
    ob_start();
    require CMS_DIR . '/router.php';
    ob_end_clean();

    $route = (string) ($page['route'] ?? '404');
    // una página fija del tema (o la portada sin 'home_item') puede dibujar una página del constructor por su cuenta: se
    // dibuja aquí sin mostrarla y se busca el elemento al que pertenecen las secciones que salieron
    if (!is_array($item ?? null) && ($route === 'home' || strpos($route, 'page:') === 0) && is_file($tplFile ?? '')) {
        $GLOBALS['cms_sections_seen'] = [];
        ob_start();
        // en una función aparte: la plantilla asigna $item, $sections… y no debe pisar lo que el enrutador ya resolvió
        try { (static function () use ($page, $tplFile, $lang, $S, $t) { $item = null; site_header($page); require $tplFile; site_footer($page); })(); } catch (\Throwable $e) {}
        ob_end_clean();
        $seen = (array) $GLOBALS['cms_sections_seen']; $best = 0;
        if ($seen) foreach (cms_config('types') as $tk => $td) {
            if (!empty($td['internal']) || !array_filter((array) ($td['fields'] ?? []), fn($f) => ($f['type'] ?? '') === 'sections')) continue;
            foreach (array_keys(cms_items($tk, false)) as $sl) {   // el índice ligero no trae las secciones: el elemento completo
                $it = cms_item($tk, (string) $sl, false);
                if (!$it) continue;
                $n = count(array_filter((array) ($it['sections'] ?? []), fn($sc) => is_array($sc) && isset($seen[(string) ($sc['id'] ?? '')])));
                if ($n > $best) { $best = $n; $item = $it; $type = $tk; }
            }
        }
    }
    $out = ['kind' => 'other', 'title' => '', 'what' => '', 'status' => '', 'updated' => '', 'lang' => (string) ($page['lang'] ?? cms_default_lang())];
    $typeDef = is_string($type ?? null) ? cms_type($type) : null;
    if (is_array($item ?? null) && $typeDef && !empty($item['slug']) && empty($typeDef['internal'])) {
        $out['kind'] = 'item';
        $out['title'] = (string) (cms_f($item, $typeDef['title_field'] ?? 'title', $out['lang']) ?: $item['slug']);
        $out['what'] = (string) ($typeDef['label_singular'] ?? 'Página');
        $out['status'] = cms_map_item_status($item);
        $out['updated'] = (string) ($item['updated'] ?? '');
        $out['edit'] = admin_url('edit', ['type' => $type, 'slug' => $item['slug']]);
        $out['sections'] = admin_explore_sections((array) ($item['sections'] ?? []));
        if (!empty($page['list_page']) && ($ld = cms_type((string) $page['list_page']))) {   // índice de una colección hecho con el constructor
            $out['list'] = admin_url('content', ['type' => $page['list_page']]);
            $out['listLabel'] = (string) ($ld['label'] ?? $page['list_page']);
            $out['new'] = admin_url('edit', ['type' => $page['list_page']]);
            $out['newLabel'] = (string) ($ld['label_singular'] ?? 'elemento');
        }
    } elseif ($typeDef && (strpos($route, 'list:') === 0 || strpos($route, 'cat:') === 0)) {
        $out['kind'] = 'list';
        $out['title'] = (string) (!empty($page['category']['label_text']) ? $page['category']['label_text'] : ($typeDef['label'] ?? $type));
        $out['what'] = strpos($route, 'cat:') === 0 ? 'Categoría de ' . mb_strtolower((string) ($typeDef['label'] ?? $type)) : 'Lista';
        $out['list'] = admin_url('content', ['type' => $type]);
        $out['listLabel'] = (string) ($typeDef['label'] ?? $type);
        $out['new'] = admin_url('edit', ['type' => $type] + (!empty($page['category']['slug']) ? ['cat' => $page['category']['slug']] : []));
        $out['newLabel'] = (string) ($typeDef['label_singular'] ?? 'elemento');
    } elseif ($route === 'home' || strpos($route, 'page:') === 0) {
        $out['kind'] = 'page';
        $out['title'] = $route === 'home' ? 'Portada' : (string) cms_t(substr($route, 5) . '_title', $out['lang'], (string) (cms_config('pages')[substr($route, 5)]['label'] ?? substr($route, 5)));
        $out['what'] = 'Página del tema';
        if (!$editor) $out['strings'] = admin_url('strings');
    } elseif ($route === '404') {
        $out['kind'] = '404';
    }
    // cabecera y pie hechos con bloques (Diseño → Cabeceras y pies)
    foreach (['header', 'footer'] as $lk) {
        $lit = $route !== '404' ? cms_layout($lk, $page) : null;
        if ($lit) $out[$lk] = ['edit' => admin_url('edit', ['type' => CMS_LAYOUTS, 'slug' => $lit['slug']]), 'title' => (string) ($lit['title'] ?? ''), 'sections' => admin_explore_sections((array) ($lit['sections'] ?? []))];
    }
    $out['menu'] = admin_url('menu');
    $out['datos'] = admin_url('datos');
    $GLOBALS['cms_resolve_done'] = true;
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Páginas para el selector «Ir a»: portada, páginas fijas, índices de colecciones y el árbol de páginas (sin cada entrada). */
function admin_explore_pages(array $n, int $depth, array &$out): void
{
    $types = cms_config('types');
    $tree = isset($n['type']) && !empty($types[$n['type']]['tree']);
    $url = (string) ($n['url'] ?? '');
    if ($n['kind'] === 'item') {
        if (!$tree) return;
        $it = cms_item((string) $n['type'], (string) $n['slug'], false);
        if ($it) $url = cms_item_url((string) $n['type'], $it, cms_default_lang());
    }
    if (in_array($n['kind'], ['category', 'static', 'external'], true)) return;
    if ($url !== '') $out[] = [admin_explore_rel($url), str_repeat('   ', $depth) . $n['label'] . ($n['kind'] === 'item' && ($n['status'] ?? '') !== 'published' ? ' (oculta)' : '') . ($n['kind'] === 'type' && !$tree ? ' — lista' : '')];
    if ($n['kind'] === 'type' && !$tree) return;   // las entradas de una colección no van en el selector
    foreach ((array) ($n['children'] ?? []) as $c) admin_explore_pages($c, $n['kind'] === 'home' ? 0 : $depth + 1, $out);
}

$pagesList = [];
admin_explore_pages(cms_site_map(cms_default_lang()), 0, $pagesList);
$start = (string) ($_GET['url'] ?? '');
// solo direcciones de este sitio: una ruta que empieza con / (no //otro-sitio)
if ($start === '' || $start[0] !== '/' || (isset($start[1]) && ($start[1] === '/' || $start[1] === '\\'))) $start = admin_explore_rel(cms_url('home', cms_default_lang()));
$langs = cms_active_langs();

admin_header('Ver y editar', 'sitio');
?>
<div class="ad-explore" data-explore data-resolve="<?= cms_e(admin_url('sitio', ['resolve' => ''])) ?>" data-admin="<?= cms_e(ADMIN_URL) ?>">
  <div class="ad-explore-bar">
    <span class="ad-explore-nav">
      <button type="button" data-x-back title="Atrás" aria-label="Atrás" disabled>←</button><button type="button" data-x-fwd title="Adelante" aria-label="Adelante" disabled>→</button><button type="button" data-x-reload title="Volver a cargar" aria-label="Volver a cargar">⟳</button>
    </span>
    <select data-x-pages aria-label="Ir a una página">
      <option value="">Ir a una página…</option>
<?php foreach ($pagesList as [$u, $l]): ?>
      <option value="<?= cms_e($u) ?>"><?= cms_e($l) ?></option>
<?php endforeach; ?>
    </select>
<?php if (count($langs) > 1): ?>
    <span class="ad-builder-devices" aria-label="Idioma"><?php foreach ($langs as $l): ?><button type="button" data-x-go="<?= cms_e(admin_explore_rel(cms_url('home', $l))) ?>" title="Portada en <?= strtoupper($l) ?>"><?= strtoupper($l) ?></button><?php endforeach; ?></span>
<?php endif; ?>
    <span class="ad-builder-devices"><button type="button" class="on" data-x-device="desktop" title="Computadora" aria-label="Computadora">▭</button><button type="button" data-x-device="mobile" title="Teléfono" aria-label="Teléfono">▯</button></span>
    <span class="ad-help ad-explore-keys" title="Atajos: E edita esta página · / o G abre «Ir a una página» · R vuelve a cargar · en el editor, Ctrl+S guarda y Ctrl+Enter guarda y vuelve aquí">⌨ E · / · R</span>
    <label class="ad-explore-hints"><input type="checkbox" data-x-hints checked> Señalar lo que puedo cambiar</label>
  </div>
  <div class="ad-explore-info">
    <div class="ad-explore-what" data-x-info aria-live="polite"><span class="ad-help">Cargando el sitio…</span></div>
    <div class="ad-explore-actions" data-x-actions></div>
  </div>
  <div class="ad-explore-stage" data-x-stage><iframe data-x-frame title="Tu sitio" src="<?= cms_e($start) ?>"></iframe></div>
</div>
<script src="<?= CMS_BASE ?>/cms/admin/assets/explore.js?v=<?= CMS_VERSION ?>" defer></script>
<?php admin_footer();
