<?php
/** cms_simple admin — layout (cabecera con navegación, pie con scripts). */
declare(strict_types=1);

/**
 * Entradas del menú lateral (1.29: cinco grupos plegables). Cada entrada es [label, href] o un grupo
 * ['group' => label, 'items' => [clave => [label, href], …], 'collapsed' => bool]. Las colecciones van en "Contenido",
 * salvo las que declaren 'group' => 'Nombre' en site/config.php, que conservan su grupo propio.
 */
function admin_nav(): array
{
    $nav = ['dashboard' => ['Inicio', admin_url('dashboard')]];
    if (cms_stats_enabled()) $nav['estadisticas'] = ['Estadísticas', admin_url('estadisticas')];
    // Contenido: las colecciones sin grupo propio, Medios y Mapa del sitio; las colecciones con 'group' conservan su grupo
    $content = []; $groups = [];
    $internal = [];
    foreach (cms_config('types') as $k => $def) {
        $entry = [$def['label'] ?? $k, admin_url('content', ['type' => $k])];
        if (!empty($def['internal'])) { $internal['content:' . $k] = $entry; continue; }   // cabeceras y pies: en Diseño
        $g = trim((string) ($def['group'] ?? ''));
        if ($g === '' || cms_slugify($g) === 'contenido') { $content['content:' . $k] = $entry; continue; }   // "Contenido" es el grupo por defecto
        $gk = 'group:' . cms_slugify($g);
        if (!isset($groups[$gk])) $groups[$gk] = ['group' => $g, 'items' => []];
        $groups[$gk]['items']['content:' . $k] = $entry;
    }
    $content = ['sitio' => ['Ver y editar', admin_url('sitio')]] + $content;   // el sitio en un recuadro, también en el modo completo
    $content['media'] = ['Medios', admin_url('media')];
    if (cms_config('file_manager', true) !== false) $content['archivos'] = ['Archivos y carpetas', admin_url('archivos')];
    $content['map'] = ['Mapa del sitio', admin_url('map')];
    // páginas propias de los paquetes activos: 'admin' => ['label' => …, 'file' => …, 'group' => contenido|diseno|ajustes|sistema]
    // (por defecto en Contenido: Audio, Redacción IA… producen contenido; sus ajustes ya están en Ajustes)
    $packPages = ['contenido' => [], 'diseno' => [], 'ajustes' => [], 'sistema' => []];
    foreach (cms_packs() as $pn => $pk) {
        if (empty($pk['admin']['file'])) continue;
        $g = (string) ($pk['admin']['group'] ?? 'contenido');
        $entry = [(string) ($pk['admin']['label'] ?? $pk['label']), admin_url('pack:' . $pn)];
        // o el grupo propio de unas colecciones ('group' => 'Aula'), para que la página vaya junto a ellas (1.41)
        if (!isset($packPages[$g]) && isset($groups['group:' . cms_slugify($g)])) { $groups['group:' . cms_slugify($g)]['items'] = ['pack:' . $pn => $entry] + $groups['group:' . cms_slugify($g)]['items']; continue; }
        $packPages[isset($packPages[$g]) ? $g : 'contenido']['pack:' . $pn] = $entry;
    }
    $nav['group:contenido'] = ['group' => 'Contenido', 'items' => $content + $packPages['contenido']];
    $nav += $groups;
    // Diseño: temas y variaciones, menú, textos, código del tema e importar (solo si el tema tiene constructor)
    $design = ['diseno' => ['Diseño', admin_url('diseno')], 'menu' => ['Menú', admin_url('menu')], 'strings' => ['Textos del sitio', admin_url('strings')]];
    $design += $internal;
    $design['categorias'] = ['Categorías', admin_url('categorias')];
    if (cms_config('code_editor', true) !== false) $design['code'] = ['Código del tema', admin_url('code')];
    if (cms_config('importer', true) !== false && cms_builder_type() !== null) $design['importar'] = ['Importar diseño', admin_url('importar')];
    $nav['group:diseno'] = ['group' => 'Diseño', 'items' => $design + $packPages['diseno']];
    // Ajustes: ajustes y redirecciones (los ajustes de cada paquete son una pestaña de Ajustes)
    $nav['group:ajustes'] = ['group' => 'Ajustes', 'items' => ['settings' => ['Ajustes', admin_url('settings')], 'redirects' => ['Redirecciones 301', admin_url('redirects')]] + $packPages['ajustes']];
    // Sistema: lo que se abre pocas veces; plegado por defecto
    $nav['group:sistema'] = ['group' => 'Sistema', 'collapsed' => true, 'items' => [
        'catalogo' => ['Temas y paquetes', admin_url('catalogo')], 'backup' => ['Respaldos', admin_url('backup')],
        'users' => ['Usuarios', admin_url('users')], 'actualizar' => ['Actualizar', admin_url('actualizar')],
    ] + $packPages['sistema']];
    $nav['manual'] = ['Manual', admin_url('manual')];
    return $nav;
}

/**
 * Menú del modo simple (1.58): pocas entradas con ícono, pensadas para quien solo quiere cambiar su sitio. Las colecciones
 * del grupo Contenido van sueltas; las de un grupo propio (Aula…) y las páginas de paquete de ese grupo, como grupo.
 * Cada entrada: [label, href, ícono] o un grupo como en admin_nav().
 */
function admin_nav_simple(): array
{
    $nav = ['sitio' => ['Ver y editar', admin_url('sitio'), 'eye']];
    $types = cms_config('types');
    foreach ($types as $k => $def) {
        if (!empty($def['tree']) && empty($def['internal'])) { $nav['nueva'] = ['Nueva ' . mb_strtolower((string) ($def['label_singular'] ?? 'página')), admin_url('nueva'), 'plus']; break; }
    }
    $groups = [];
    foreach ($types as $k => $def) {
        if (!empty($def['internal'])) continue;
        $g = trim((string) ($def['group'] ?? ''));
        $entry = [$def['label'] ?? $k, admin_url('content', ['type' => $k]), !empty($def['tree']) ? 'pages' : 'list'];
        if ($g === '' || cms_slugify($g) === 'contenido') { $nav['content:' . $k] = $entry; continue; }
        $gk = 'group:' . cms_slugify($g);
        if (!isset($groups[$gk])) $groups[$gk] = ['group' => $g, 'items' => []];
        $groups[$gk]['items']['content:' . $k] = $entry;
    }
    foreach (cms_packs() as $pn => $pk) {   // páginas de paquete que viven junto a sus colecciones (p. ej. Aula → Alumnos y avance)
        $g = (string) ($pk['admin']['group'] ?? '');
        if (empty($pk['admin']['file']) || !isset($groups['group:' . cms_slugify($g)])) continue;
        $groups['group:' . cms_slugify($g)]['items'] = ['pack:' . $pn => [(string) ($pk['admin']['label'] ?? $pk['label']), admin_url('pack:' . $pn)]] + $groups['group:' . cms_slugify($g)]['items'];
    }
    $nav['media'] = ['Imágenes y archivos', admin_url('media'), 'image'];
    $nav['menu'] = ['Menú del sitio', admin_url('menu'), 'menu'];
    $nav['datos'] = ['Mis datos', admin_url('datos'), 'id'];
    return $nav + $groups + ['manual' => ['Ayuda', admin_url('manual'), 'help']];
}

/** Íconos de trazo del menú simple (24×24, currentColor). */
function admin_icon(string $name): string
{
    $p = [
        'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'plus' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8Z"/><path d="M14 3v5h5M12 11v6M9 14h6"/>',
        'pages' => '<path d="M4 5h16M4 12h16M4 19h10"/>',
        'list' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 9h10M7 13h10M7 17h6"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14M12 17.5v.01"/>',
        'id' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.6-1.4 1.7-2 3-2s2.4.6 3 2M15 10h3M15 13h3"/>',
        'sliders' => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
    ];
    return '<svg class="ad-ico" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}

function admin_header(string $title, string $active = ''): void
{
    $u = admin_user();
    $S = cms_settings();
    $site = $S['site_name'] ?? cms_config('name');
    $logo = cms_config('admin_logo') ?: ($S['logo'] ?? '');
    $assets = CMS_BASE . '/cms/admin/assets';
    $simple = $u && admin_simple();
    ?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= cms_e($title) ?> · Admin <?= cms_e($site) ?></title>
<link rel="icon" href="<?= !empty($S['favicon']) ? cms_e(cms_img($S['favicon'])) : 'data:,' ?>">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css">
<?php if ($active === 'code' || $active === 'archivos'): ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/theme/eclipse.min.css">
<?php endif; ?>
<link rel="stylesheet" href="<?= $assets ?>/admin.css?v=<?= CMS_VERSION ?>">
</head>
<body<?= $u && $simple ? ' class="ad-simple"' : '' ?>>
<div class="ad-shell">
<?php if ($u): ?>
  <aside class="ad-side">
    <a class="ad-brand" href="<?= admin_url() ?>"><?php if ($logo): ?><img src="<?= cms_e(cms_img($logo)) ?>" alt="<?= cms_e($site) ?>"><?php else: ?><strong><?= cms_e($site) ?></strong><?php endif; ?><span>Admin</span></a>
    <nav class="ad-nav">
<?php foreach ($simple ? admin_nav_simple() : admin_nav() as $k => $entry): if (isset($entry['group'])): $inside = isset($entry['items'][$active]) || ($active === 'password' && isset($entry['items']['users'])); ?>
      <details class="ad-nav-group" data-nav-group="<?= cms_e($k) ?>"<?= $inside ? ' open data-active' : '' ?><?= !empty($entry['collapsed']) ? ' data-collapsed' : '' ?>>
        <summary><?= cms_e($entry['group']) ?></summary>
<?php foreach ($entry['items'] as $ik => [$label, $href]): ?>
        <a href="<?= cms_e($href) ?>"<?= $active === $ik ? ' class="on"' : '' ?>><?= cms_e($label) ?></a>
<?php endforeach; ?>
      </details>
<?php else: [$label, $href] = $entry; ?>
      <a href="<?= cms_e($href) ?>"<?= $active === $k ? ' class="on"' : '' ?>><?= isset($entry[2]) ? admin_icon($entry[2]) : '' ?><?= cms_e($label) ?></a>
<?php endif; endforeach; ?>
    </nav>
    <div class="ad-side-foot">
<?php if (!admin_is_editor($u)): ?>
      <form method="post" action="<?= admin_url('modo') ?>" class="ad-mode-switch"><?= admin_csrf_field() ?><input type="hidden" name="mode" value="<?= $simple ? 'full' : 'simple' ?>"><input type="hidden" name="back" value="<?= cms_e($simple && ($_GET['p'] ?? '') !== 'sitio' ? (string) ($_SERVER['REQUEST_URI'] ?? '') : '') ?>">
        <button type="submit" title="<?= $simple ? 'El panel completo: diseño, ajustes, código, respaldos, usuarios…' : 'Menú corto y el sitio en un recuadro para editar lo que ves' ?>"><?= admin_icon('sliders') ?><?= $simple ? 'Todas las opciones' : 'Volver al modo simple' ?></button>
      </form>
<?php endif; ?>
<?php foreach (cms_active_langs() as $l): ?>
      <a href="<?= cms_url('home', $l) ?>" target="_blank" rel="noopener">Ver sitio <?= strtoupper($l) ?> ↗</a>
<?php endforeach; ?>
      <a class="ad-user" href="<?= admin_url('users') ?>" title="Tu contraseña"><?= cms_e($u['name'] ?? $u['user']) ?></a>
      <a href="<?= admin_url('logout') ?>">Salir</a>
      <small class="ad-version">cms_simple <?= CMS_VERSION ?><?php [$u] = cms_update_check(false); if ($u && $u['newer']): ?> · <a href="<?= admin_url('actualizar') ?>">actualizar a <?= cms_e($u['version']) ?></a><?php endif; ?></small>
    </div>
  </aside>
<?php endif; ?>
  <main class="ad-main">
    <h1 class="ad-title"><?= cms_e($title) ?></h1>
<?php foreach (admin_flashes() as $f): ?>
    <div class="ad-flash <?= cms_e($f['type']) ?>"><?= cms_e($f['msg']) ?></div>
<?php endforeach; ?>
<?php
}

function admin_footer(): void
{
    $assets = CMS_BASE . '/cms/admin/assets';
    $code = in_array($_GET['p'] ?? '', ['code', 'archivos'], true);
    ?>
  </main>
</div>
<script>window.CMS_ADMIN = {base: <?= json_encode(CMS_BASE) ?>, upload: <?= json_encode(admin_url('upload')) ?>, media: <?= json_encode(admin_url('media', ['json' => 1])) ?>, csrf: <?= json_encode(admin_csrf()) ?>, langs: <?= json_encode(cms_langs()) ?>, defaultLang: <?= json_encode(cms_default_lang()) ?>};</script>
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<?php if ($code): $cm = 'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16'; foreach (['codemirror.min.js', 'mode/xml/xml.min.js', 'mode/javascript/javascript.min.js', 'mode/css/css.min.js', 'mode/htmlmixed/htmlmixed.min.js', 'mode/clike/clike.min.js', 'mode/php/php.min.js', 'mode/markdown/markdown.min.js', 'addon/edit/matchbrackets.min.js', 'addon/edit/closebrackets.min.js', 'addon/edit/closetag.min.js', 'addon/selection/active-line.min.js'] as $f): ?>
<script src="<?= $cm . '/' . $f ?>"></script>
<?php endforeach; endif; ?>
<script src="<?= $assets ?>/admin.js?v=<?= CMS_VERSION ?>"></script>
<script src="<?= $assets ?>/builder.js?v=<?= CMS_VERSION ?>"></script>
</body>
</html>
<?php
}
