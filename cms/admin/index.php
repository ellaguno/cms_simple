<?php
/**
 * cms_simple — despachador del panel de administración.
 * URL: /admin/?p=<página>   (dashboard por defecto)
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/fields.php';
require_once __DIR__ . '/inc/media.php';

$pages = ['dashboard', 'sitio', 'modo', 'nueva', 'datos', 'map', 'importar', 'manual', 'login', 'logout', 'content', 'edit', 'preview', 'demo', 'diseno', 'catalogo', 'actualizar', 'media', 'menu', 'strings', 'settings', 'redirects', 'backup', 'users', 'password', 'upload', 'code', 'categorias', 'render', 'archivos', 'estadisticas'];
$p = (string) ($_GET['p'] ?? '');
// página propia de un paquete activo: ?p=pack:<nombre> → <paquete>/<archivo declarado en 'admin' => ['file' => …]>
$packPage = '';
if (preg_match('/^pack:([a-z0-9_-]+)$/i', $p, $m)) {
    $pk = cms_packs()[$m[1]] ?? null;
    $f = (string) ($pk['admin']['file'] ?? '');
    if ($pk && $f !== '' && preg_match('/^[a-z0-9_\/-]+\.php$/i', $f) && strpos($f, '..') === false && is_file($pk['dir'] . '/' . $f)) $packPage = $pk['dir'] . '/' . $f;
}
if ($packPage === '' && !in_array($p, $pages, true)) $p = '';
if (!in_array($p, ['login', 'logout'], true)) admin_require_login();
// sin página pedida: en modo simple se entra al sitio (Ver y editar); en el completo, a Inicio
if ($p === '') $p = admin_simple() ? 'sitio' : 'dashboard';
// un editor solo entra a lo del modo simple: ni Diseño, ni Ajustes, ni Sistema (tampoco a las páginas de esos grupos de los paquetes)
if (admin_user() && admin_is_editor()) {
    $packGroup = $packPage !== '' ? (string) ($pk['admin']['group'] ?? 'contenido') : '';
    if (($packPage === '' && !in_array($p, admin_editor_pages(), true)) || in_array($packGroup, ['diseno', 'ajustes', 'sistema'], true)) {
        admin_flash('Esa sección no está disponible para tu usuario.', 'err');
        admin_redirect(admin_url('sitio'));
    }
}
if (admin_user()) {
    // quien entra al panel no cuenta en las estadísticas del sitio (lib/stats.php), ni después de cerrar la sesión
    if (!isset($_COOKIE['cms_staff'])) setcookie('cms_staff', '1', ['expires' => time() + 86400 * 400, 'path' => (CMS_BASE ?: '/'), 'httponly' => true, 'samesite' => 'Lax']);
    // el bloque de descargas del .htaccess de la raíz: el actualizador solo instala cms/, así que se pone (o se quita) desde aquí
    if (cms_stats_htaccess_state() !== (cms_stats_enabled() ? 'ok' : 'missing')) cms_stats_htaccess_sync();
}
if ($packPage !== '') { $pack = $pk; require $packPage; exit; }
require __DIR__ . '/pages/' . $p . '.php';
