<?php
/**
 * Paquete lms — actividades H5P (1.17). Lo carga inc.php.
 *
 * Una actividad es un archivo .h5p (hecho en Lumi, Moodle, WordPress, H5P.com…). Se sube en Aula → Alumnos y avance →
 * Actividades H5P y se descomprime en h5p/<nombre>/: solo content/, las bibliotecas que usa y extensiones conocidas; la
 * carpeta queda sin acceso directo. Una lección la usa con el campo "Actividad H5P" (h5p/<nombre>), junto a su video y
 * su contenido. Los archivos se sirven por /aula/h5p/<lección>/v<versión>/<archivo> a quien puede ver la lección.
 *
 * El reproductor (JavaScript, GPL-3.0) no viene con el núcleo: es el paquete "aula-interactivas" del catálogo.
 *
 * Avance: assets/lms-h5p.js manda a /aula/h5p (POST) el resultado al terminar y el estado para continuar después.
 *   courses.<curso>.h5p.<lección> = ['pct', 'best' (null = sin calificación), 'tries', 'passed', 'first', 'updated']
 *   data/lms/h5p/<alumno>/<curso>__<lección>.json = ['rev', 'state'] (aparte: puede ser grande)
 * Sin calificación mínima, la lección se marca al terminar la actividad; con mínima, solo al alcanzarla (tampoco a mano
 * ni por ver el video). La calificación la calcula el navegador del alumno, como en SCORM.
 * Gancho: lms.h5p.result (uid, curso, lección, ['n', 'pct', 'pass', 'passed', 'was_passed', 'end']).
 */
declare(strict_types=1);

const LMS_H5P_EXT = '/\.(json|png|jpe?g|gif|bmp|tiff?|webp|svg|eot|ttf|woff2?|otf|webm|mp4|ogg|oga|ogv|mp3|m4a|wav|txt|pdf|rtf|docx?|xlsx?|pptx?|od[tsp]|csv|md|vtt|webvtt|gltf|glb|js|css)$/i';
const LMS_H5P_STATE_MAX = 524288;

function lms_h5p_root(): string { return CMS_ROOT . '/h5p'; }

/** Ruta relativa limpia de una actividad ("h5p/repaso-1") o '' si no es válida. */
function lms_h5p_rel(string $p): string
{
    $p = trim(str_replace('\\', '/', $p), '/');
    return preg_match('#^h5p/[a-z0-9][a-z0-9_-]*$#i', $p) ? $p : '';
}

/** El paquete con el reproductor si está instalado y activo, o null. */
function lms_h5p_player(): ?array
{
    $p = cms_packs()['aula-interactivas'] ?? null;
    return $p && is_file($p['dir'] . '/player/main.bundle.js') ? $p : null;
}

/** Datos de una actividad instalada: ['title', 'library', 'rev'] o ['error' => …]. */
function lms_h5p_info(string $rel): array
{
    static $cache = [];
    if (isset($cache[$rel])) return $cache[$rel];
    $f = CMS_ROOT . '/' . $rel . '/h5p.json';
    $j = $rel !== '' && is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    if (!is_array($j) || empty($j['mainLibrary'])) return $cache[$rel] = ['error' => 'No está la actividad /' . $rel . '/ o su h5p.json no se puede leer.'];
    return $cache[$rel] = ['title' => html_entity_decode((string) ($j['title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?: basename($rel),
                           'library' => (string) $j['mainLibrary'], 'rev' => (string) ($j['cms_rev'] ?? filemtime($f))];
}

function lms_h5p_packages(): array
{
    $out = [];
    foreach (glob(lms_h5p_root() . '/*/h5p.json') ?: [] as $f) { $rel = 'h5p/' . basename(dirname($f)); if (lms_h5p_rel($rel) !== '') $out[$rel] = lms_h5p_info($rel); }
    return $out;
}

function lms_h5p_protect(): void
{
    $ht = lms_h5p_root() . '/.htaccess';
    if (!is_dir(lms_h5p_root())) @mkdir(lms_h5p_root(), 0755, true);
    if (!is_file($ht)) @file_put_contents($ht, "# Aula (paquete lms): las actividades se sirven por /" . lms_settings()['route'] . "/h5p/ a quien puede ver la lección\n"
        . "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order deny,allow\n  Deny from all\n</IfModule>\n");
}

function lms_h5p_rmdir(string $dir): void
{
    $root = realpath(lms_h5p_root()); $real = realpath($dir);
    if (!$root || !$real || strpos($real, $root . DIRECTORY_SEPARATOR) !== 0) return;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($real, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) $f->isDir() && !$f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    @rmdir($real);
}

/**
 * Descomprime un .h5p en h5p/<nombre>/. Comprueba que traiga las bibliotecas que usa (las descargas de h5p.org pueden
 * venir sin ellas) y deja sus carpetas como <biblioteca>-<mayor>.<menor>, que es como las busca el reproductor.
 * Devuelve [ok, rel o mensaje de error, avisos].
 */
function lms_h5p_install(string $zipFile, string $name, bool $replace = false): array
{
    if (!class_exists('ZipArchive')) return [false, 'Este servidor no tiene la extensión Zip de PHP.', []];
    $slug = cms_slugify($name) ?: 'actividad';
    $rel = 'h5p/' . $slug;
    $dst = CMS_ROOT . '/' . $rel;
    if (is_dir($dst) && !$replace) return [false, 'Ya hay una actividad «' . $slug . '». Marca «Reemplazar» o ponle otro nombre.', []];
    $z = new ZipArchive();
    if ($z->open($zipFile) !== true) return [false, 'El archivo no es un .h5p válido.', []];
    $fail = function (string $m) use ($z): array { $z->close(); return [false, $m, []]; };
    $json = function (string $n) use ($z): ?array {
        $st = $z->statName($n);
        if (!$st || $st['size'] > 20 * 1024 * 1024) return null;
        $j = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', (string) $z->getFromName($n)) ?? '', true);
        return is_array($j) ? $j : null;
    };
    $h = $json('h5p.json');
    if (!$h) return $fail('El archivo no trae h5p.json: no es una actividad H5P. (Si lo exportaste como SCORM, súbelo en la pestaña SCORM.)');
    $content = $json('content/content.json');
    if ($content === null) return $fail('El archivo no trae content/content.json (o no se puede leer).');

    // bibliotecas del archivo: "H5P.Nombre-1.2" => ['dir', 'deps']
    $key = fn(array $d): string => preg_match('/^[A-Za-z0-9._-]+$/', (string) ($d['machineName'] ?? '')) ? $d['machineName'] . '-' . (int) ($d['majorVersion'] ?? 0) . '.' . (int) ($d['minorVersion'] ?? 0) : '';
    $libs = [];
    for ($i = 0; $i < $z->numFiles; $i++) {
        if (!preg_match('#^([A-Za-z0-9._-]+)/library\.json$#', (string) $z->getNameIndex($i), $m)) continue;
        $l = $json($m[0]);
        if ($l && ($k = $key($l)) !== '' && !isset($libs[$k])) $libs[$k] = ['dir' => $m[1], 'deps' => array_map($key, array_filter((array) ($l['preloadedDependencies'] ?? []), 'is_array'))];
    }
    $deps = array_values(array_filter((array) ($h['preloadedDependencies'] ?? []), 'is_array'));
    $have = array_map($key, $deps);
    // actividades dentro de la actividad ("library": "H5P.MultiChoice 1.16") que el archivo no declaró
    $walk = function ($v) use (&$walk, &$deps, &$have, $key): void {
        if (!is_array($v)) return;
        if (is_string($v['library'] ?? null) && preg_match('/^([A-Za-z0-9._-]+) (\d+)\.(\d+)$/', $v['library'], $m)) {
            $d = ['machineName' => $m[1], 'majorVersion' => (int) $m[2], 'minorVersion' => (int) $m[3]];
            if (!in_array($key($d), $have, true)) { $deps[] = $d; $have[] = $key($d); }
        }
        foreach ($v as $x) $walk($x);
    };
    $walk($content);
    $main = (string) ($h['mainLibrary'] ?? '');
    if ($main === '' || !in_array($main, array_column($deps, 'machineName'), true)) return $fail('El h5p.json no dice cuál es su biblioteca principal.');
    $need = []; $missing = []; $queue = $have;
    while ($queue) {
        $k = array_shift($queue);
        if ($k === '' || isset($need[$k]) || isset($missing[$k])) continue;
        if (!isset($libs[$k])) { $missing[$k] = true; continue; }
        $need[$k] = $libs[$k]['dir'];
        array_push($queue, ...$libs[$k]['deps']);
    }
    if ($missing) return $fail('Al archivo le faltan bibliotecas que necesita (' . implode(', ', array_slice(array_keys($missing), 0, 6)) . (count($missing) > 6 ? '…' : '') . '). Pasa con algunas descargas de h5p.org: ábrelo en Lumi (gratis) y guárdalo de nuevo como .h5p.');

    $byDir = array_flip($need);
    lms_h5p_protect();
    $tmp = $dst . '-tmp' . bin2hex(random_bytes(3));
    if (!@mkdir($tmp, 0755, true)) return $fail('No se pudo escribir en h5p/ (permisos).');
    $skipped = []; $bytes = 0; $bad = '';
    for ($i = 0; $i < $z->numFiles && $bad === ''; $i++) {
        $n = (string) $z->getNameIndex($i);
        if ($n === '' || substr($n, -1) === '/' || strpos($n, '/') === false) continue;
        [$top, $rest] = explode('/', $n, 2);
        if ($top !== 'content' && !isset($byDir[$top])) continue;   // bibliotecas del editor o que no se usan
        if (strpos($n, '\\') !== false || strpos($n, "\0") !== false || preg_match('#(^|/)\.#', $n) || !preg_match(LMS_H5P_EXT, $n) || ($top === 'content' && preg_match('/\.(js|css)$/i', $n))) {
            if (!preg_match('#(^|/)(\.[^/]*|LICENSE|[^/]*\.(map|scss|lock|yml|html?|patch|diff))$#i', $n)) $skipped[] = $n;
            continue;
        }
        $bytes += (int) ($z->statIndex($i)['size'] ?? 0);
        if ($bytes > 2 * 1024 * 1024 * 1024) { $bad = 'La actividad descomprimida pasa de 2 GB.'; break; }
        $out = $tmp . '/' . ($top === 'content' ? 'content' : $byDir[$top]) . '/' . $rest;
        if (!is_dir(dirname($out))) @mkdir(dirname($out), 0755, true);
        $in = $z->getStream($n); $fh = @fopen($out, 'wb');
        if (!$in || !$fh || stream_copy_to_stream($in, $fh) === false) $bad = 'No se pudo extraer ' . $n . ' (¿espacio en el servidor?).';
        if ($fh) fclose($fh);
        if ($in) fclose($in);
    }
    $z->close();
    $h['preloadedDependencies'] = $deps;
    $h['cms_rev'] = date('ymdHis') . random_int(10, 99);   // cambia la dirección de los archivos y descarta estados viejos
    if ($bad === '' && !cms_json_write($tmp . '/h5p.json', $h)) $bad = 'No se pudo escribir en ' . $rel . '/.';
    if ($bad !== '') { lms_h5p_rmdir($tmp); return [false, $bad, []]; }
    if (is_dir($dst)) lms_h5p_rmdir($dst);
    if (!@rename($tmp, $dst)) { lms_h5p_rmdir($tmp); return [false, 'No se pudo escribir en ' . $rel . '/.', []]; }
    $warn = $skipped ? ['Se omitieron ' . count($skipped) . ' archivo(s) de un tipo no admitido: ' . implode(', ', array_slice($skipped, 0, 5)) . (count($skipped) > 5 ? '…' : '') . '.'] : [];
    return [true, $rel, $warn];
}

/* ================================================================== avance del alumno */

/** Calificación mínima (%) que pide la lección a su actividad; 0 = basta con terminarla. */
function lms_h5p_min(array $lesson): int
{
    return lms_h5p_rel((string) ($lesson['h5p'] ?? '')) === '' ? 0 : max(0, min(100, (int) ($lesson['h5p_min'] ?? 0)));
}

/** ¿El registro del curso ($c) deja marcar la lección? No, si su actividad pide un mínimo que aún no se alcanza. */
function lms_h5p_ok(array $c, array $lesson): bool
{
    $min = lms_h5p_min($lesson);
    return $min === 0 || (int) ($c['h5p'][(string) $lesson['slug']]['best'] ?? -1) >= $min;
}

/** ¿Lo demás de la lección (video exigido, paquete SCORM) ya está, para marcarla al terminar la actividad? */
function lms_h5p_rest_ok(array $c, array $lesson): bool
{
    $slug = (string) $lesson['slug'];
    if (($pkg = lms_scorm_rel((string) ($lesson['scorm'] ?? ''))) !== '') {
        foreach ((array) (lms_scorm_manifest($pkg)['scos'] ?? []) as $s) if (!in_array((string) ($c['scorm'][$slug][$s['id']]['cmi.core.lesson_status'] ?? ''), ['completed', 'passed'], true)) return false;
        return true;
    }
    $S = lms_settings();
    return $S['video_mode'] !== 'exigir' || !lms_has_video($lesson) || (int) ($c['watch'][$slug] ?? 0) >= $S['video_pct'];
}

/** Guarda un intento terminado. $max 0 = actividad sin calificación. Devuelve ['saved', 'done', 'pct', 'best', 'passed']. */
function lms_h5p_result(string $uid, string $course, array $lesson, float $score, float $max): array
{
    $slug = (string) $lesson['slug'];
    $min = lms_h5p_min($lesson);
    $p = lms_progress($uid);
    $c = array_replace(['lessons' => []], (array) ($p['courses'][$course] ?? []));
    if (empty($c['enrolled'])) { $c['enrolled'] = date('Y-m-d H:i'); $c['by'] = 'alumno'; }
    $r = (array) ($c['h5p'][$slug] ?? []);
    $pct = $max > 0 ? (int) floor(max(0, min($max, $score)) * 100 / $max + 1e-9) : null;
    $was = !empty($r['passed']);
    $r['tries'] = (int) ($r['tries'] ?? 0) + 1;
    $r['pct'] = $pct;
    $r['best'] = $pct === null ? ($r['best'] ?? null) : max($pct, (int) ($r['best'] ?? 0));
    $r['updated'] = date('Y-m-d H:i');
    $r['first'] = $r['first'] ?? $r['updated'];
    $r['passed'] = $min === 0 || (int) ($r['best'] ?? -1) >= $min;
    $c['h5p'][$slug] = $r;
    $c['last'] = $slug;
    if (empty($c['lessons'][$slug]) && lms_h5p_ok($c, $lesson) && lms_h5p_rest_ok($c, $lesson)) $c['lessons'][$slug] = $r['updated'];
    $p['courses'][$course] = $c;
    lms_course_recheck($p, $course, $uid);
    if (!lms_progress_save($uid, $p)) return ['saved' => false];
    if ($pct !== null) cms_do('lms.h5p.result', $uid, $course, $lesson, ['n' => $r['tries'], 'pct' => $pct, 'pass' => $min, 'passed' => $pct >= $min, 'was_passed' => $was, 'end' => $r['updated']]);
    return ['saved' => true, 'done' => !empty($c['lessons'][$slug]), 'pct' => $pct, 'best' => $r['best'], 'passed' => lms_h5p_ok($c, $lesson)];
}

function lms_h5p_state_dir(string $uid): string { return lms_dir() . '/h5p/' . preg_replace('/[^a-f0-9]/', '', $uid); }
function lms_h5p_state_file(string $uid, string $course, string $lesson): string { return lms_h5p_state_dir($uid) . '/' . cms_slugify($course) . '__' . cms_slugify($lesson) . '.json'; }

/** Dónde se quedó el alumno (JSON de la actividad), o '' si no hay o la actividad se reemplazó. */
function lms_h5p_state(string $uid, string $course, string $lesson, string $rev): string
{
    $s = cms_json_read(lms_h5p_state_file($uid, $course, $lesson), []);
    return ($s['rev'] ?? '') === $rev ? (string) ($s['state'] ?? '') : '';
}

function lms_h5p_state_save(string $uid, string $course, string $lesson, string $rev, string $state): bool
{
    if (strlen($state) > LMS_H5P_STATE_MAX || json_decode($state) === null) return false;
    return cms_json_write(lms_h5p_state_file($uid, $course, $lesson), ['rev' => $rev, 'state' => $state], false);
}

/** Borra los estados de un alumno: los de un curso, o todos. */
function lms_h5p_state_wipe(string $uid, string $course = ''): void
{
    $dir = lms_h5p_state_dir($uid);
    if (basename($dir) === 'h5p') return;   // id vacío
    foreach (glob($dir . '/' . ($course === '' ? '' : cms_slugify($course) . '__') . '*.json') ?: [] as $f) @unlink($f);
    if ($course === '') @rmdir($dir);
}

/** Resumen para el panel: "82 % (mejor 90 %) · 3 intentos". */
function lms_h5p_text(array $r): string
{
    $n = (int) ($r['tries'] ?? 0);
    return (isset($r['best']) ? 'mejor ' . (int) $r['best'] . ' %' . (isset($r['pct']) && $r['pct'] !== $r['best'] ? ', último ' . (int) $r['pct'] . ' %' : '') : 'terminada') . ' · ' . $n . ' intento' . ($n === 1 ? '' : 's');
}

/* ================================================================== la actividad en la lección */

/** Textos del marco del reproductor (pantalla completa, derechos de uso…) o null para dejar los de serie, en inglés. */
function lms_h5p_l10n(string $lang): ?array
{
    return $lang !== 'es' ? null : ['H5P' => ['fullscreen' => 'Pantalla completa', 'disableFullscreen' => 'Salir de pantalla completa', 'copyrights' => 'Derechos de uso', 'copyrightInformation' => 'Derechos de uso',
        'copyrightsDescription' => 'Ver los derechos de uso de este contenido.', 'close' => 'Cerrar', 'title' => 'Título', 'author' => 'Autor', 'year' => 'Año', 'source' => 'Fuente', 'license' => 'Licencia', 'by' => 'por',
        'showMore' => 'Ver más', 'showLess' => 'Ver menos', 'confirmDialogHeader' => 'Confirmar', 'confirmDialogBody' => '¿Quieres continuar? No se puede deshacer.', 'cancelLabel' => 'Cancelar', 'confirmLabel' => 'Confirmar']];
}

/** HTML de la actividad de una lección (el reproductor lo monta assets/lms-h5p.js). */
function lms_h5p_html(array $lesson, string $course, ?array $user, bool $staff, string $lang): string
{
    $rel = lms_h5p_rel((string) ($lesson['h5p'] ?? ''));
    if ($rel === '') return '';
    $info = lms_h5p_info($rel); $player = lms_h5p_player();
    if (isset($info['error']) || !$player)
        return '<p class="form-msg err lms-msg">' . cms_e(lms_tx('h5p_missing')) . ($staff ? ' (' . cms_e($info['error'] ?? 'Falta el paquete «Aula: actividades interactivas»: instálalo o actívalo en Catálogo.') . ')' : '') . '</p>';
    $slug = (string) $lesson['slug'];
    $c = $user ? (array) (lms_progress((string) $user['id'])['courses'][$course] ?? []) : [];
    $r = (array) ($c['h5p'][$slug] ?? []);
    $min = lms_h5p_min($lesson);
    $cfg = ['url' => lms_url('h5p'), 'csrf' => lms_csrf(), 'lesson' => $slug, 'save' => (bool) $user, 'rev' => $info['rev'], 'title' => $info['title'],
            'path' => lms_url('h5p') . '/' . rawurlencode($slug) . '/v' . $info['rev'],
            'main' => cms_pack_asset($player, 'player/main.bundle.js'), 'frame' => cms_pack_asset($player, 'player/frame.bundle.js'), 'css' => cms_pack_asset($player, 'player/styles/h5p.css'), 'fix' => cms_pack_asset(lms_pack(), 'assets/lms-h5p-frame.css'),
            'state' => $user ? lms_h5p_state((string) $user['id'], $course, $slug, $info['rev']) : '',
            't' => ['score' => lms_tx('scorm_score', '%s'), 'best' => lms_tx('h5p_best', '%s'), 'finished' => lms_tx('h5p_finished'), 'done' => lms_tx('done'), 'not_saved' => lms_tx('scorm_not_saved'),
                    'error' => lms_tx('h5p_missing'), 'save_error' => lms_tx('h5p_save_error')]];
    if ($l10n = lms_h5p_l10n($lang)) $cfg['l10n'] = $l10n;
    $status = $r ? (isset($r['best']) ? lms_tx('h5p_best', (string) (int) $r['best']) : lms_tx('h5p_finished')) : '';
    if (!$user) $status = lms_tx('scorm_not_saved');
    return '<div class="lms-h5p' . ($r && lms_h5p_ok($c, $lesson) ? ' is-done' : '') . '" data-lms-h5p>'
        . '<script type="application/json">' . json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>'
        . '<div class="lms-h5p-stage" data-h5p-stage></div>'
        . '<p class="lms-scorm-bar"><span data-h5p-status role="status">' . cms_e($status) . '</span>' . ($min ? '<span>' . cms_e(lms_tx('h5p_min', $min)) . '</span>' : '') . '</p></div>'
        . '<script src="' . cms_e(cms_pack_asset(lms_pack(), 'assets/lms-h5p.js')) . '" defer></script>';
}
