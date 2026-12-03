<?php
/**
 * Mis datos (modo simple, 1.59): nombre, logotipo, contacto y redes en una sola página corta. Guarda solo esas claves en
 * data/settings.json (el resto de Ajustes no se toca), así que también la usa un editor, que no entra a Ajustes.
 */
declare(strict_types=1);

$S = cms_json_read(CMS_DATA . '/settings.json', []) ?: cms_settings();
$socials = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'x' => 'X (Twitter)', 'youtube' => 'YouTube', 'behance' => 'Behance'];
$back = (string) ($_GET['back'] ?? '');
if ($back === '' || $back[0] !== '/' || (isset($back[1]) && ($back[1] === '/' || $back[1] === '\\'))) $back = '';

if (admin_is_post()) {
    admin_csrf_check();
    $S['site_name'] = admin_post('site_name') ?: ($S['site_name'] ?? cms_config('name'));
    $S['logo'] = admin_post('logo');
    $S['email'] = admin_post('email');
    $S['form_to'] = admin_post('form_to');
    $oldPhone = preg_replace('/\D+/', '', (string) ($S['phone'] ?? '')); $oldHref = (string) ($S['phone_href'] ?? '');
    $S['phone'] = admin_post('phone');
    // número para marcar: el que se escriba; si no se tocó y cambió el teléfono, sigue al teléfono nuevo con la misma lada
    $digits = preg_replace('/\D+/', '', $S['phone']);
    $href = preg_replace('/[^\d+]/', '', admin_post('phone_href'));
    if ($href === $oldHref && $digits !== $oldPhone) {
        $href = $digits === '' ? '' : ($oldPhone !== '' && substr($oldHref, -strlen($oldPhone)) === $oldPhone ? substr($oldHref, 0, -strlen($oldPhone)) . $digits : $digits);
    }
    $S['phone_href'] = $href;
    $S['whatsapp'] = preg_replace('/\D+/', '', admin_post('whatsapp'));
    foreach ($socials as $k => $_) {
        $v = admin_post('social_' . $k);
        if ($v !== '' && !preg_match('#^https?://#i', $v)) $v = 'https://' . ltrim($v, '/');
        $S['social'][$k] = $v;
    }
    $bad = array_filter([$S['email'], $S['form_to']], fn($e) => $e !== '' && !filter_var($e, FILTER_VALIDATE_EMAIL));
    if ($bad) admin_flash('Revisa el correo: «' . reset($bad) . '» no parece una dirección válida.', 'err');
    elseif (cms_json_write(CMS_DATA . '/settings.json', $S)) {
        cms_settings(true);
        admin_flash('Tus datos se guardaron.');
        admin_redirect($back !== '' ? admin_url('sitio', ['url' => $back]) : admin_url('datos'));
    } else admin_flash('No se pudieron guardar los datos.', 'err');
}

admin_header('Mis datos', 'datos');
?>
<p class="ad-help">Lo que tu sitio muestra de ti: el nombre, el logotipo y cómo te contactan. Deja vacío lo que no uses; no aparecerá.</p>
<form method="post" class="ad-form ad-datos">
  <?= admin_csrf_field() ?>
  <div class="ad-grid2">
    <section class="ad-box">
      <h2>Tu sitio</h2>
      <div class="ad-field"><label>Nombre del sitio o del negocio</label><input type="text" name="site_name" value="<?= cms_e($S['site_name'] ?? '') ?>" required></div>
      <?php admin_field('logo', ['type' => 'image', 'label' => 'Logotipo'], $S['logo'] ?? ''); ?>
    </section>
    <section class="ad-box">
      <h2>Cómo te contactan</h2>
      <div class="ad-field"><label>Correo que se ve en el sitio</label><input type="email" name="email" value="<?= cms_e($S['email'] ?? '') ?>" placeholder="hola@tunegocio.com"></div>
      <div class="ad-field"><label>Correo donde te llegan los mensajes del formulario</label><input type="email" name="form_to" value="<?= cms_e($S['form_to'] ?? '') ?>" placeholder="vacío = el mismo de arriba"></div>
      <div class="ad-field"><label>Teléfono</label><input type="tel" name="phone" value="<?= cms_e($S['phone'] ?? '') ?>" placeholder="55 1234 5678"></div>
      <?php $pd = preg_replace('/\D+/', '', (string) ($S['phone'] ?? '')); $ph = (string) ($S['phone_href'] ?? ''); ?>
      <details class="ad-adv-inline"<?= $ph !== '' && ($pd === '' || substr($ph, -strlen($pd)) !== $pd) ? ' open' : '' ?>><summary class="ad-help">Número para marcar desde el celular (opcional)</summary>
        <div class="ad-field"><input type="text" name="phone_href" value="<?= cms_e($S['phone_href'] ?? '') ?>" placeholder="+525512345678"><p class="ad-help">Con lada internacional. Si cambias el teléfono de arriba, este lo sigue con la misma lada.</p></div>
      </details>
      <div class="ad-field"><label>WhatsApp</label><input type="tel" name="whatsapp" value="<?= cms_e($S['whatsapp'] ?? '') ?>" placeholder="52 1 55 1234 5678"><p class="ad-help">Con la lada del país (52 para México). Vacío = sin botón de WhatsApp.</p></div>
    </section>
  </div>
  <section class="ad-box">
    <h2>Redes sociales</h2>
    <div class="ad-three">
<?php foreach ($socials as $k => $label): ?>
      <div class="ad-field"><label><?= cms_e($label) ?></label><input type="text" name="social_<?= $k ?>" value="<?= cms_e($S['social'][$k] ?? '') ?>" placeholder="https://…" inputmode="url"></div>
<?php endforeach; ?>
    </div>
  </section>
  <p class="ad-sticky-save"><button class="ad-btn" type="submit">Guardar mis datos</button><?php if ($back !== ''): ?> <a class="ad-btn ad-btn-light" href="<?= admin_url('sitio', ['url' => $back]) ?>">← Volver al sitio</a><?php endif; ?><?php if (!admin_is_editor()): ?> <a class="ad-help" href="<?= admin_url('settings', ['tab' => 'contacto']) ?>">Más opciones en Ajustes</a><?php endif; ?></p>
</form>
<?php admin_footer();
