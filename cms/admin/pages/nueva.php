<?php
/**
 * Página nueva en tres decisiones (modo simple, 1.59): cómo se llama, cómo se ve y dónde va. El diseño se elige con
 * miniaturas: en blanco, uno de los modelos del tema (config 'page_presets') o «como otra página» (copia sus secciones
 * con su contenido como ejemplo). Crea la página y abre su editor; con «Agregarla al menú», el enlace se pone ya si es
 * visible o al publicarla (marca menu_pending, que lee el editor).
 *
 * config 'page_presets' => ['clave' => ['label' => …, 'desc' => …, 'image' => URL de una captura (opcional),
 *     'sections' => [['type' => 'bloque', 'data' => […], 'style' => […]], …]]]   (data vacío = el ejemplo del bloque)
 */
declare(strict_types=1);

// el tipo de las páginas: el primero en árbol con constructor (o, si no hay, el primero en árbol)
$type = null;
foreach (cms_config('types') as $k => $d) {
    if (empty($d['tree']) || !empty($d['internal'])) continue;
    $hasSections = (bool) array_filter((array) ($d['fields'] ?? []), fn($f) => ($f['type'] ?? '') === 'sections');
    if ($hasSections) { $type = $k; break; }
    $type = $type ?? $k;
}
if ($type === null) admin_redirect(admin_url('edit', ['type' => (string) array_key_first(array_filter(cms_config('types'), fn($d) => empty($d['internal'])))]));
$def = cms_type($type);
$fields = (array) ($def['fields'] ?? []);
$sectionsField = (string) (array_key_first(array_filter($fields, fn($f) => ($f['type'] ?? '') === 'sections')) ?? '');
$titleField = $def['title_field'] ?? 'title';
$dl = cms_default_lang();
$singular = mb_strtolower((string) ($def['label_singular'] ?? 'página'));
$all = cms_items($type, false);

/** Secciones de un diseño con ids nuevos (dos páginas no comparten ids: Ver y editar los usa para reconocerlas). */
function admin_new_sections(array $sections): array
{
    $out = [];
    foreach ($sections as $sec) {
        if (!is_array($sec) || !($bd = cms_block((string) ($sec['type'] ?? '')))) continue;
        $data = (array) ($sec['data'] ?? []);
        $out[] = ['id' => cms_section_id(), 'type' => (string) $bd['key'], 'data' => $data ?: cms_block_sample($bd), 'style' => (array) ($sec['style'] ?? [])] + (!empty($sec['hidden']) ? ['hidden' => true] : []);
    }
    return $out;
}

$presets = [];
foreach ((array) cms_config('page_presets', []) as $pk => $p) if (is_array($p) && !empty($p['sections'])) $presets['preset:' . $pk] = $p;

if (admin_is_post()) {
    admin_csrf_check();
    $title = admin_post('title');
    $design = admin_post('design');
    $parent = cms_slugify(admin_post('parent'));
    if ($parent !== '' && !isset($all[$parent])) $parent = '';
    $visible = admin_post('visible') === '1';
    $toMenu = !empty($_POST['menu']);
    $errors = [];
    if ($title === '') $errors[] = 'Escribe cómo se llama la ' . $singular . '.';
    $base = cms_slugify($title) ?: 'pagina';
    if ($parent === '' && in_array($base, cms_reserved_segments(), true)) $base .= '-' . $singular;
    $slug = $base; $n = 2;
    while (is_file(cms_content_dir($type) . '/' . $slug . '.json')) $slug = $base . '-' . $n++;
    if (!$errors) {
        $item = ['slug' => $slug, 'status' => $visible ? 'published' : 'draft'];
        foreach ($fields as $name => $fd) {
            $d = $fd['default'] ?? (($fd['type'] ?? '') === 'date' ? date('Y-m-d') : '');
            if ($name === 'order' && ($fd['type'] ?? '') === 'number' && !isset($fd['default'])) $d = count($all) + 1;
            $item[$name] = !empty($fd['i18n']) ? array_fill_keys(cms_langs(), $d) : $d;
        }
        $item[$titleField] = !empty($fields[$titleField]['i18n']) ? array_merge(array_fill_keys(cms_langs(), ''), [$dl => $title]) : $title;
        if ($sectionsField !== '') {
            $src = [];
            if (isset($presets[$design])) $src = (array) $presets[$design]['sections'];
            elseif (strpos($design, 'copy:') === 0 && ($from = cms_item($type, substr($design, 5), false))) $src = (array) ($from[$sectionsField] ?? []);
            $item[$sectionsField] = admin_new_sections($src);
        }
        $item['parent'] = $parent;
        $item['publish_at'] = ''; $item['unpublish_at'] = '';
        $item['created'] = date('Y-m-d'); $item['updated'] = date('Y-m-d');
        if ($toMenu && !$visible) $item['menu_pending'] = $title;   // el editor pone el enlace cuando se publique
        $all2 = $all; $all2[$slug] = $item; $item['path'] = cms_tree_path($type, $all2, $slug);
        if (cms_item_save($type, $item)) {
            cms_tree_rebuild($type);
            if ($toMenu && $visible) admin_menu_add($title, admin_menu_url($type, $slug));
            admin_flash($visible ? 'Listo: la ' . $singular . ' ya está en tu sitio. Cambia los textos de ejemplo.' : 'Listo: la ' . $singular . ' se creó oculta. Cambia los textos y, cuando esté lista, elige «Visible en el sitio».');
            admin_redirect(admin_url('edit', ['type' => $type, 'slug' => $slug, 'back' => (string) preg_replace('#^https?://[^/]+#i', '', cms_item_url($type, cms_item($type, $slug, false) ?? $item, $dl))]));
        }
        $errors[] = 'No se pudo guardar en data/content/' . $type . '/. Revisa permisos.';
    }
    foreach ($errors as $e) admin_flash($e, 'err');
    admin_redirect(admin_url('nueva', array_filter(['parent' => $parent])));
}

// páginas para copiar su diseño: las que tienen secciones, la portada primero
$copies = [];
if ($sectionsField !== '') foreach (array_keys($all) as $sl) {
    $it = cms_item($type, (string) $sl, false);
    if (!$it || empty($it[$sectionsField])) continue;
    $copies[$sl] = ['label' => (string) (cms_f($it, $titleField, $dl) ?: $sl), 'url' => (string) preg_replace('#^https?://[^/]+#i', '', cms_is_home_item($type, (string) $sl) ? cms_url('home', $dl) : cms_item_url($type, $it, $dl)),
        'n' => count((array) $it[$sectionsField]), 'home' => cms_is_home_item($type, (string) $sl)];
}
uasort($copies, fn($a, $b) => [$b['home'], $a['label']] <=> [$a['home'], $b['label']]);
$copies = array_slice($copies, 0, 12, true);
$parentSel = cms_slugify((string) ($_GET['parent'] ?? ''));
$paths = [];
foreach ($all as $sl => $it) if (!cms_is_home_item($type, (string) $sl)) $paths[$sl] = $it['path'] ?? $sl;
asort($paths);

admin_header('Nueva ' . $singular, 'nueva');
?>
<form method="post" class="ad-form ad-wizard">
  <?= admin_csrf_field() ?>
  <section class="ad-box ad-wizard-step">
    <h2><span class="ad-step">1</span> ¿Cómo se llama?</h2>
    <input class="ad-wizard-title" type="text" name="title" required autofocus placeholder="Por ejemplo: Servicios, Quiénes somos, Precios" maxlength="120">
    <p class="ad-help">Es el título de la <?= cms_e($singular) ?> y, si va en el menú, el texto del enlace. Después lo puedes cambiar.</p>
  </section>
<?php if ($sectionsField !== ''): ?>
  <section class="ad-box ad-wizard-step">
    <h2><span class="ad-step">2</span> ¿Cómo se ve?</h2>
    <div class="ad-designs">
      <label class="ad-design"><input type="radio" name="design" value="blank"<?= !$presets && !$copies ? ' checked' : '' ?>><span class="ad-design-thumb ad-design-blank"><span>＋</span></span><strong>En blanco</strong><small>Agregas tú cada parte.</small></label>
<?php $first = true; foreach ($presets as $pk => $p): ?>
      <label class="ad-design"><input type="radio" name="design" value="<?= cms_e($pk) ?>"<?= $first ? ' checked' : '' ?>><span class="ad-design-thumb"><?php if (!empty($p['image'])): ?><img src="<?= cms_e(cms_img((string) $p['image'])) ?>" alt="" loading="lazy"><?php else: ?><span class="ad-design-list"><?php foreach (array_slice((array) $p['sections'], 0, 5) as $sc): $bd = cms_block((string) ($sc['type'] ?? '')); ?><i><?= cms_e($bd['label'] ?? '') ?></i><?php endforeach; ?></span><?php endif; ?></span><strong><?= cms_e((string) ($p['label'] ?? $pk)) ?></strong><small><?= cms_e((string) ($p['desc'] ?? count((array) $p['sections']) . ' partes')) ?></small></label>
<?php $first = false; endforeach; ?>
<?php foreach ($copies as $sl => $c): ?>
      <label class="ad-design"><input type="radio" name="design" value="copy:<?= cms_e((string) $sl) ?>"<?= $first ? ' checked' : '' ?>><span class="ad-design-thumb"><iframe src="<?= cms_e($c['url']) ?>" loading="lazy" tabindex="-1" title="Vista de <?= cms_e($c['label']) ?>" aria-hidden="true"></iframe></span><strong>Como «<?= cms_e($c['label']) ?>»</strong><small><?= (int) $c['n'] ?> partes, con su contenido de ejemplo</small></label>
<?php $first = false; endforeach; ?>
    </div>
  </section>
<?php endif; ?>
  <section class="ad-box ad-wizard-step">
    <h2><span class="ad-step"><?= $sectionsField !== '' ? 3 : 2 ?></span> ¿Dónde va?</h2>
    <div class="ad-two">
      <div class="ad-field"><label>Dentro de</label>
        <select name="parent"><option value="">El sitio (dirección propia, p. ej. /servicios)</option><?php foreach ($paths as $sl => $pth): ?><option value="<?= cms_e((string) $sl) ?>"<?= $parentSel === (string) $sl ? ' selected' : '' ?>><?= cms_e(str_repeat('· ', substr_count((string) $pth, '/')) . cms_f($all[$sl], $titleField, $dl)) ?>  (/<?= cms_e((string) $pth) ?>/…)</option><?php endforeach; ?></select>
      </div>
      <div class="ad-field"><label>¿Se ve ya en el sitio?</label>
        <label class="ad-check"><input type="radio" name="visible" value="0" checked> Todavía no: la reviso primero</label>
        <label class="ad-check"><input type="radio" name="visible" value="1"> Sí, publicarla ya</label>
      </div>
    </div>
    <label class="ad-check"><input type="checkbox" name="menu" value="1" checked> Agregarla al menú del sitio <small class="ad-help">(si queda oculta, el enlace se pone al publicarla)</small></label>
  </section>
  <p class="ad-sticky-save"><button class="ad-btn" type="submit">Crear la <?= cms_e($singular) ?> y editarla</button> <a class="ad-btn ad-btn-light" href="<?= admin_url('sitio') ?>">Cancelar</a></p>
</form>
<?php admin_footer();
