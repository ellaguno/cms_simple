<?php
/** Página "Audio" del panel: estado del proveedor, prueba de voz y audio por colección. $pack trae el manifiesto. */
declare(strict_types=1);
$o = au_settings();
$langs = cms_active_langs();
$multi = count(cms_langs()) > 1;

if (admin_is_post()) {
    admin_csrf_check();
    $action = admin_post('action');
    $type = preg_replace('/[^a-z0-9_-]/i', '', admin_post('type'));
    $slug = cms_slugify(admin_post('slug'));
    $lang = in_array(admin_post('lang'), cms_langs(), true) ? admin_post('lang') : cms_default_lang();
    $back = admin_post('back');
    if (strpos($back, ADMIN_URL . '/') !== 0 && strpos($back, cms_origin() . ADMIN_URL . '/') !== 0) $back = admin_url('pack:audio');
    if ($action === 'generate' && cms_type($type)) {
        [$ok, $msg] = au_generate($type, $slug, $lang, admin_post('voice'));
        admin_flash($msg, $ok ? 'ok' : 'err');
    } elseif ($action === 'remove' && cms_type($type)) {
        admin_flash(au_remove($type, $slug, $lang) ? 'Audio quitado.' : 'No se pudo quitar el audio.', 'ok');
    } elseif ($action === 'connection') {
        [$ok, $msg, $ms] = au_test_connection();
        admin_flash($msg . ' (' . $ms . ' ms)', $ok ? 'ok' : 'err');
    } elseif ($action === 'test') {
        @set_time_limit(120);
        try {
            // «idioma|voz» del selector (vacío = la voz del idioma principal)
            [$tl, $tv] = array_pad(explode('|', admin_post('voice'), 2), 2, '');
            if (!in_array($tl, cms_langs(), true)) $tl = cms_default_lang();
            if ($tv !== '' && !isset(au_voices($tl)[$tv])) $tv = '';
            $mp3 = au_synth($tl === 'en' ? 'Hello. This is a voice test from the site.' : 'Hola. Esta es una prueba de voz del sitio.', $tl, $tv);
            $dir = CMS_ROOT . '/uploads/audio';
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            if (strlen($mp3) > 100 && @file_put_contents($dir . '/prueba-' . $o['provider'] . '.mp3', $mp3) !== false) admin_flash('Prueba generada con ' . au_provider_label($o['provider']) . ($o['provider'] !== 'prueba' ? ', voz ' . au_voice_name($tv !== '' ? $tv : au_voice($tl)) : '') . ' (' . (int) round(strlen($mp3) / 1024) . ' KB).');
            else admin_flash('El proveedor no devolvió audio o no se pudo escribir en uploads/audio/.', 'err');
        } catch (\Throwable $e) {
            admin_flash(au_provider_label($o['provider']) . ': ' . $e->getMessage(), 'err');
        }
    }
    admin_redirect($back);
}

$keyOk = $o['provider'] === 'prueba' || $o[$o['provider'] . '_key'] !== '';
$testFile = 'uploads/audio/prueba-' . $o['provider'] . '.mp3';
admin_header('Audio: texto a voz', 'pack:audio');
?>
<div class="ad-grid2">
  <section class="ad-box">
    <h2>Proveedor</h2>
    <p><strong><?= cms_e(au_provider_label($o['provider'])) ?></strong>
      <?php if ($o['provider'] === 'openai'): ?> · <?= cms_e($o['openai_model']) ?>
      <?php elseif ($o['provider'] === 'elevenlabs'): ?> · <?= cms_e($o['elevenlabs_model']) ?>
      <?php elseif ($o['provider'] === 'cartesia'): ?> · <?= cms_e($o['cartesia_model']) ?><?= abs($o['cartesia_speed'] - 1.0) > 0.001 ? ' · velocidad ' . cms_e((string) $o['cartesia_speed']) : '' ?>
      <?php elseif ($o['provider'] === 'azure'): ?> · región <?= cms_e($o['azure_region']) ?><?php endif; ?>
      <?php if (!$keyOk): ?> <span class="ad-pill warn">falta la clave</span><?php endif; ?></p>
<?php if ($o['provider'] !== 'prueba'): ?>
    <p class="ad-help">Voz<?= $multi ? ' de cada idioma' : '' ?>: <?php foreach ($langs as $i => $l): $v = au_voice($l); ?><?= $i ? ' · ' : '' ?><?= $multi ? strtoupper($l) . ' ' : '' ?><strong><?= $v !== '' ? cms_e(au_voice_name($v)) : 'falta el ID' ?></strong><?php endforeach; ?>.
      <?php $extra = count($o['voice_list'][$o['provider']] ?? []); if ($o['provider'] === 'openai'): ?>Al generar se puede elegir cualquier voz de OpenAI.<?php elseif ($extra): ?>Al generar se puede elegir además entre <?= $extra ?> <?= $extra === 1 ? 'voz' : 'voces' ?> de la lista.<?php endif; ?></p>
<?php endif; ?>
    <p class="ad-help">Reproductor: <?= ['top' => 'al principio del texto', 'bottom' => 'al final del texto', 'none' => 'solo con el bloque o desde el tema'][$o['player']] ?> · Automático al publicar: <?= $o['auto'] ? 'sí' : 'no' ?> · Máximo <?= number_format($o['max_chars']) ?> caracteres · Colecciones: <?= $o['types'] ? cms_e(implode(', ', $o['types'])) : 'todas' ?>.
      Se cambia en <a href="<?= admin_url('settings') ?>#audio">Ajustes → Audio</a>.</p>
    <form method="post" class="ad-inline" data-busy="Probando la conexión…"><?= admin_csrf_field() ?><input type="hidden" name="action" value="connection"><button class="ad-btn ad-btn-sm ad-btn-light" type="submit" title="Comprueba la clave (y la voz, si el proveedor lo permite) sin convertir texto ni gastar créditos">Probar conexión</button></form>
    <form method="post" class="ad-inline" data-busy="Generando la prueba de voz…"><?= admin_csrf_field() ?><input type="hidden" name="action" value="test"><?php
      $opts = []; foreach ($langs as $l) foreach (au_voices($l) as $id => $lab) $opts[$l][$l . '|' . $id] = $lab;
      if (array_sum(array_map('count', $opts)) > 1): ?><select name="voice" aria-label="Voz para la prueba" style="width:auto;max-width:100%;margin-right:6px"><?php foreach ($opts as $l => $list): ?><?= $multi ? '<optgroup label="' . cms_e(strtoupper($l) . ': frase en ' . ($l === 'en' ? 'inglés' : 'español')) . '">' : '' ?><?php foreach ($list as $k => $lab): ?><option value="<?= cms_e($k) ?>"><?= cms_e($lab) ?></option><?php endforeach; ?><?= $multi ? '</optgroup>' : '' ?><?php endforeach; ?></select><?php endif; ?><button class="ad-btn ad-btn-sm" type="submit" title="Convierte una frase corta (gasta unos pocos caracteres)">Probar la voz</button></form>
    <?php if (is_file(CMS_ROOT . '/' . $testFile)): ?><p><audio controls preload="none" src="<?= cms_e(cms_img($testFile)) ?>?v=<?= filemtime(CMS_ROOT . '/' . $testFile) ?>" style="width:100%;height:36px"></audio></p><?php endif; ?>
  </section>
  <section class="ad-box">
    <h2>Cómo funciona</h2>
    <ul class="ad-list">
      <li>En cada elemento, la barra lateral tiene <strong>Generar audio</strong> por idioma. Convierte el texto guardado (título, cuerpo y textos de las secciones) y guarda el MP3 en <code>uploads/audio/</code>.</li>
      <li>El reproductor se pone solo en el cuerpo del artículo. En páginas del constructor usa el bloque <strong>Reproductor</strong>; en un tema propio, <code>au_player($ruta, $lang)</code>.</li>
      <li>Antes de convertir se quitan las partes marcadas para no leerse (por defecto, las fuentes de los resúmenes de noticias) y los números se escriben para que la voz los diga bien ("4.7" → "4 punto 7"), según el formato de Ajustes.</li>
      <li>Cada proveedor cobra por carácter: el máximo de caracteres de Ajustes limita el gasto. El proveedor de prueba no llama a nadie: genera un MP3 en silencio para revisar el flujo.</li>
      <li>Si editas el texto, vuelve a generar: el audio no se actualiza solo (salvo con "automático al publicar", que solo genera cuando falta).</li>
    </ul>
  </section>
</div>
<?php foreach (cms_config('types') as $k => $def): if (!au_type_ok($k) || !empty($def['internal'])) continue; $all = cms_items($k, false); if (!$all) continue;
    $with = 0; foreach ($all as $it) if (au_path($it, cms_default_lang()) !== '') $with++; ?>
<section class="ad-box">
  <h2><?= cms_e($def['label'] ?? $k) ?> <small class="ad-help"><?= $with ?> de <?= count($all) ?> con audio<?= $multi ? ' en ' . strtoupper(cms_default_lang()) : '' ?></small></h2>
  <table class="ad-table">
    <thead><tr><th>Elemento</th><th>Estado</th><?php foreach ($langs as $l): ?><th>Audio<?= $multi ? ' ' . strtoupper($l) : '' ?></th><?php endforeach; ?></tr></thead>
    <tbody>
<?php $n = 0; foreach ($all as $it): if (++$n > 100) break; $live = cms_item_is_live($it); ?>
      <tr>
        <td><a href="<?= admin_url('edit', ['type' => $k, 'slug' => $it['slug']]) ?>"><?= cms_e(cms_f($it, $def['title_field'] ?? 'title', cms_default_lang()) ?: $it['slug']) ?></a></td>
        <td><span class="ad-pill <?= $live ? 'on' : '' ?>"><?= $live ? 'Publicado' : (($it['status'] ?? '') === 'published' ? 'Programado' : 'Borrador') ?></span></td>
<?php foreach ($langs as $l): $p = au_path($it, $l); ?>
        <td class="ad-row-actions">
<?php if ($p !== ''): ?>          <audio controls preload="none" src="<?= cms_e(cms_img($p)) ?>" style="height:28px;width:180px;vertical-align:middle"></audio>
<?php endif; ?>
          <form method="post" class="ad-inline" data-busy="Generando el audio…" data-busy-note="Tarda unos segundos por cada 4,000 caracteres. No cierres ni salgas de esta página hasta que termine."><?= admin_csrf_field() ?><input type="hidden" name="action" value="generate"><input type="hidden" name="type" value="<?= cms_e($k) ?>"><input type="hidden" name="slug" value="<?= cms_e($it['slug']) ?>"><input type="hidden" name="lang" value="<?= cms_e($l) ?>">
            <button class="ad-btn ad-btn-sm<?= $p !== '' ? ' ad-btn-light' : '' ?>" type="submit"><?= $p !== '' ? 'Regenerar' : 'Generar' ?></button></form>
<?php if ($p !== ''): ?>          <form method="post" class="ad-inline" data-confirm="¿Quitar este audio?"><?= admin_csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="type" value="<?= cms_e($k) ?>"><input type="hidden" name="slug" value="<?= cms_e($it['slug']) ?>"><input type="hidden" name="lang" value="<?= cms_e($l) ?>"><button class="ad-btn ad-btn-sm ad-btn-light" type="submit">Quitar</button></form>
<?php endif; ?>
        </td>
<?php endforeach; ?>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
<?php if (count($all) > 100): ?>  <p class="ad-help">Se muestran los primeros 100; el resto se genera desde su editor.</p><?php endif; ?>
</section>
<?php endforeach; ?>
<?php admin_footer();
