<?php
/** Cambia el modo del panel del usuario actual: simple (de serie) o todas las opciones. Un editor no puede salir de simple. */
declare(strict_types=1);
if (!admin_is_post()) admin_redirect(admin_url());
admin_csrf_check();
$mode = admin_post('mode') === 'full' ? 'full' : 'simple';
$me = admin_user();
if ($mode === 'full' && admin_is_editor($me)) { admin_flash('Tu usuario trabaja solo en el modo simple.', 'err'); admin_redirect(admin_url('sitio')); }
$users = cms_users();
foreach ($users as &$u) if (($u['user'] ?? '') === ($me['user'] ?? '')) $u['mode'] = $mode;
unset($u);
if (!cms_json_write(CMS_DATA . '/users.json', $users)) admin_flash('No se pudo guardar users.json.', 'err');
// vuelve a donde estaba si esa página existe en el otro modo; si no, a la entrada del modo
$back = (string) ($_POST['back'] ?? '');
admin_redirect($back !== '' && strpos($back, ADMIN_URL . '/') === 0 ? $back : admin_url($mode === 'simple' ? 'sitio' : 'dashboard'));
