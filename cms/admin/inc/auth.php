<?php
/** cms_simple admin — sesión, autenticación, CSRF, avisos, utilidades de POST. */
declare(strict_types=1);

define('ADMIN_URL', CMS_BASE . '/admin');
define('ADMIN_SESSION_TTL', 60 * 60 * 8);

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

// la API (/admin/api/…) y la línea de comandos (cms/cli.php) se autentican con token o por estar en el servidor: sin sesión ni cookie
if (!defined('CMS_API')) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name('cmsadmin');
    session_set_cookie_params(['lifetime' => 0, 'path' => (CMS_BASE ?: '/'), 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    if (!empty($_SESSION['user']) && isset($_SESSION['last']) && time() - (int) $_SESSION['last'] > ADMIN_SESSION_TTL) {
        session_unset(); session_destroy(); session_start();
    }
    $_SESSION['last'] = time();
}

/**
 * Blindaje contra firewalls del hosting (mod_security): el panel manda codificados los campos con HTML o código
 * (<script>, <?php…), que de otro modo el firewall rechaza con "Not Acceptable" antes de llegar aquí.
 *   =?rb64?=  base64 con la cadena invertida: si el firewall decodifica el base64, obtiene bytes revueltos, no las
 *             etiquetas, así que tampoco lo corta. Es la que emite el panel.
 *   =?b64?=   base64 normal (compatibilidad con instalaciones anteriores).
 * Aquí se decodifican, así que el resto del panel no se entera.
 */
function admin_unarmor(&$v): void
{
    if (is_array($v)) { foreach ($v as &$x) admin_unarmor($x); unset($x); }
    elseif (is_string($v)) {
        if (strncmp($v, '=?rb64?=', 8) === 0) { $d = base64_decode(strrev(substr($v, 8)), true); if ($d !== false) $v = $d; }
        elseif (strncmp($v, '=?b64?=', 7) === 0) { $d = base64_decode(substr($v, 7), true); if ($d !== false) $v = $d; }
    }
}
admin_unarmor($_POST);

function admin_url(string $page = 'dashboard', array $params = []): string
{
    $q = array_merge(['p' => $page], $params);
    return ADMIN_URL . '/?' . http_build_query($q);
}

function admin_user(): ?array
{
    if (empty($_SESSION['user'])) return null;
    foreach (cms_users() as $u) if (($u['user'] ?? '') === $_SESSION['user']) return $u;
    return null;
}

/**
 * Modo del panel (1.58): 'simple' (de serie: el sitio en un recuadro, menú corto, editor sin opciones avanzadas) o
 * 'full' (todas las opciones). Se guarda por usuario en users.json ('mode'); un editor ('role' => 'editor') siempre
 * está en simple y no puede entrar a Diseño, Ajustes ni Sistema.
 */
function admin_is_editor(?array $u = null): bool
{
    $u = $u ?? admin_user();
    return ($u['role'] ?? '') === 'editor';
}
function admin_mode(): string
{
    $u = admin_user();
    if (!$u) return 'full';
    if (admin_is_editor($u)) return 'simple';
    return ($u['mode'] ?? 'simple') === 'full' ? 'full' : 'simple';
}
function admin_simple(): bool { return admin_mode() === 'simple'; }
/** Páginas del panel a las que entra un editor (las de los paquetes se deciden por su grupo, en admin/index.php). */
function admin_editor_pages(): array
{
    return ['sitio', 'nueva', 'datos', 'dashboard', 'content', 'edit', 'preview', 'render', 'demo', 'upload', 'media', 'menu', 'map', 'manual', 'estadisticas', 'users', 'password', 'login', 'logout'];
}

function admin_require_login(): void
{
    if (!admin_user()) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? admin_url();
        admin_redirect(admin_url('login'));
    }
}

/* intentos de acceso */
function admin_throttle_file(): string { return CMS_DATA . '/login-attempts.json'; }
function admin_throttle_blocked(string $ip): int
{
    $e = cms_json_read(admin_throttle_file(), [])[$ip] ?? null;
    if ($e && ($e['count'] ?? 0) >= 5 && time() < ($e['until'] ?? 0)) return (int) ($e['until'] - time());
    return 0;
}
function admin_throttle_record(string $ip, bool $ok): void
{
    $a = cms_json_read(admin_throttle_file(), []);
    foreach ($a as $k => $e) if (($e['until'] ?? 0) < time() - 3600) unset($a[$k]);
    if ($ok) unset($a[$ip]);
    else { $e = $a[$ip] ?? ['count' => 0]; $e['count'] = ($e['count'] ?? 0) + 1; $e['until'] = time() + 15 * 60; $a[$ip] = $e; }
    cms_json_write(admin_throttle_file(), $a);
}

/* CSRF */
function admin_csrf(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}
function admin_csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . cms_e(admin_csrf()) . '">'; }
function admin_csrf_check(): void
{
    // 1.61.1: si el envío pasa de post_max_size, PHP descarta todo el formulario (también _csrf); sin esto se leía
    // como «sesión inválida» cuando el problema es el tamaño
    $len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if (!$_POST && !$_FILES && $len > 0) require_once __DIR__ . '/media.php';
    if (!$_POST && !$_FILES && $len > 0 && $len > media_limit_bytes()) {
        http_response_code(413);
        exit('El envío pesa ' . media_human($len) . ' y el servidor acepta hasta ' . media_human(media_limit_bytes()) . '. Súbelo en partes más chicas o por FTP.');
    }
    $tok = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!is_string($tok) || !hash_equals(admin_csrf(), $tok)) { http_response_code(403); exit('Sesión inválida (CSRF). Vuelve a intentarlo.'); }
}
function admin_is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }

/* avisos y redirección */
function admin_flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = ['msg' => $msg, 'type' => $type]; }
function admin_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function admin_redirect(string $to): void
{
    // formularios con data-busy (1.60.1): el panel los envía con fetch para mostrar el progreso y avisar si se sale de la
    // página; en vez de redirigir (fetch seguiría la redirección y se comería el aviso), responde adónde ir
    if (($_SERVER['HTTP_X_CMS_BUSY'] ?? '') === '1') { header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode(['redirect' => $to], JSON_UNESCAPED_SLASHES); exit; }
    header('Location: ' . $to, true, 303);
    exit;
}
function admin_post(string $k, string $default = ''): string
{
    $v = $_POST[$k] ?? $default;
    return is_string($v) ? trim(str_replace("\r\n", "\n", $v)) : $default;
}

/** Limpieza mínima del HTML del editor visual. */
/**
 * Quita del HTML del editor visual los colores en línea (color, background) que llegan al pegar desde Google Docs,
 * Word o un visor de Markdown: fijan el negro del documento y pisan el color del tema (modo oscuro, textos claros).
 * Los <span> que se quedan sin atributos se desenvuelven.
 */
function admin_strip_colors(string $html): string
{
    $html = preg_replace_callback('/\sstyle\s*=\s*("([^"]*)"|\'([^\']*)\')/i', function (array $m): string {
        $css = html_entity_decode($m[2] !== '' ? $m[2] : ($m[3] ?? ''), ENT_QUOTES, 'UTF-8');
        $keep = [];
        foreach (explode(';', $css) as $decl) {
            $decl = trim($decl);
            if ($decl === '' || preg_match('/^(color|background(-color|-image)?)\s*:/i', $decl)) continue;
            $keep[] = $decl;
        }
        return $keep ? ' style="' . htmlspecialchars(implode('; ', $keep), ENT_QUOTES, 'UTF-8') . '"' : '';
    }, $html) ?? $html;
    $html = preg_replace('/<font\b[^>]*>(.*?)<\/font>/is', '$1', $html) ?? $html;
    for ($i = 0; $i < 5; $i++) {   // spans anidados sin atributos
        $n = preg_replace('/<span\s*>((?:(?!<span\b).)*?)<\/span>/is', '$1', $html);
        if ($n === null || $n === $html) break;
        $html = $n;
    }
    return $html;
}

function admin_clean_html(string $html): string
{
    $html = preg_replace('#<\s*(script|style|object|embed)[^>]*>.*?<\s*/\s*\1\s*>#is', '', $html) ?? $html;
    $html = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
    $html = preg_replace('/(href|src)\s*=\s*("|\')\s*javascript:[^"\']*\2/i', '$1=$2#$2', $html) ?? $html;
    $html = admin_strip_colors($html);
    $html = trim($html);
    return in_array($html, ['<p><br></p>', '<p></p>'], true) ? '' : $html;
}

/**
 * Añade un enlace al menú de un idioma (data/menu.json; si aún no existe, parte del menú del tema). No duplica una URL
 * que ya esté. Devuelve false si ya estaba o no se pudo escribir.
 */
function admin_menu_add(string $label, string $url, ?string $lang = null): bool
{
    $lang = $lang ?? cms_default_lang();
    $m = cms_json_read(CMS_DATA . '/menu.json', []);
    if (!$m && is_file(CMS_SITE . '/defaults/menu.json')) $m = cms_json_read(CMS_SITE . '/defaults/menu.json');
    $m[$lang] = (array) ($m[$lang] ?? []);
    if (in_array($url, array_column($m[$lang], 'url'), true) || in_array(rtrim($url, '/') . '/', array_column($m[$lang], 'url'), true)) return false;
    $m[$lang][] = ['label' => $label, 'url' => $url];
    return cms_json_write(CMS_DATA . '/menu.json', $m);
}

/** Dirección de un elemento para el menú: relativa al sitio y al idioma (sin host ni la carpeta base). */
function admin_menu_url(string $type, string $slug, ?string $lang = null): string
{
    $lang = $lang ?? cms_default_lang();
    $rel = (string) preg_replace('#^https?://[^/]+#i', '', cms_url('item:' . $type, $lang, $slug));
    if (CMS_BASE !== '' && strpos($rel, CMS_BASE) === 0) $rel = substr($rel, strlen(CMS_BASE));
    if ($lang !== cms_default_lang() && strpos($rel, '/' . $lang . '/') === 0) $rel = substr($rel, strlen($lang) + 1);
    return $rel === '' ? '/' : $rel;
}
