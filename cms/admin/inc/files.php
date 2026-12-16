<?php
/**
 * Archivos y carpetas: constantes y funciones para gestionar las carpetas estáticas de la raíz del sitio (nombres
 * válidos, lista cerrada de extensiones, .htaccess sin PHP, descomprimir zips con filtro). Las usa la página
 * Archivos y carpetas y, desde 1.61, el aula para subir un curso desde Cursos.
 */
declare(strict_types=1);
if (defined('FM_RESERVED')) return;

const FM_RESERVED = ['cms', 'site', 'themes', 'packs', 'data', 'uploads', 'admin', 'tools', 'vendor', 'node_modules', 'cache', '_build'];
const FM_EXT = ['html', 'htm', 'css', 'js', 'mjs', 'json', 'txt', 'md', 'xml', 'svg', 'csv', 'pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'ico', 'avif', 'mp4', 'webm', 'mp3', 'ogg', 'wav', 'woff', 'woff2', 'ttf', 'otf', 'eot', 'webmanifest', 'map', 'vtt', 'srt', 'zip',
                'docx', 'xlsx', 'pptx', 'doc', 'xls', 'ppt', 'odt', 'ods', 'odp', 'rtf', 'epub', 'm4a', 'm4v', 'mov'];   // documentos y medios (1.46): materiales de cursos
const FM_TEXT = ['html', 'htm', 'css', 'js', 'mjs', 'json', 'txt', 'md', 'xml', 'svg', 'csv', 'webmanifest', 'vtt', 'srt'];
const FM_MAX_TEXT = 2 * 1024 * 1024;

/** Nombre de archivo o carpeta válido (sin rutas). */
function fm_name_ok(string $n): bool { return $n !== '' && $n[0] !== '.' && preg_match('/^[A-Za-z0-9_][A-Za-z0-9_. -]{0,120}$/', $n) === 1 && strpos($n, '..') === false; }

/** Ruta relativa segura de una carpeta gestionable ("presentacion", "presentacion/img") o null. "" = raíz (lista de carpetas). */
function fm_dir(string $rel): ?string
{
    $rel = trim(str_replace('\\', '/', $rel), '/');
    if ($rel === '') return '';
    $parts = explode('/', $rel);
    foreach ($parts as $p) if (!fm_name_ok($p)) return null;
    if (in_array(strtolower($parts[0]), FM_RESERVED, true)) return null;
    return implode('/', $parts);
}

function fm_ext_ok(string $name): bool { return in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), FM_EXT, true); }
function fm_is_text(string $name): bool { return in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), FM_TEXT, true); }

/** .htaccess que apaga PHP en una carpeta raíz gestionada (por si alguien cuela un .php por otra vía). */
function fm_protect(string $abs): void
{
    $f = $abs . '/.htaccess';
    if (is_file($f)) return;
    @file_put_contents($f, "# Generado por cms_simple (Archivos y carpetas): aquí no se ejecuta PHP y la portada es index.html.\nDirectoryIndex index.html index.htm index.php\n<FilesMatch \"\\.(php|phtml|phar|php[0-9])$\">\n  <IfModule mod_authz_core.c>\n    Require all denied\n  </IfModule>\n  <IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n  </IfModule>\n</FilesMatch>\n<IfModule mod_php.c>\n  php_flag engine off\n</IfModule>\n");
}

/** Carpetas gestionables de la raíz (las que no son del CMS). */
function fm_roots(): array
{
    $out = [];
    foreach (glob(CMS_ROOT . '/*', GLOB_ONLYDIR) ?: [] as $d) {
        $n = basename($d);
        if (!fm_name_ok($n) || in_array(strtolower($n), FM_RESERVED, true)) continue;
        $out[] = $n;
    }
    sort($out, SORT_NATURAL | SORT_FLAG_CASE);
    return $out;
}

function fm_rmdir(string $abs): bool
{
    foreach (scandir($abs) ?: [] as $f) {
        if ($f === '.' || $f === '..') continue;
        $p = $abs . '/' . $f;
        if (is_dir($p) && !is_link($p)) { if (!fm_rmdir($p)) return false; } elseif (!@unlink($p)) return false;
    }
    return @rmdir($abs);
}

/** Tamaño total y número de archivos de una carpeta. */
function fm_size(string $abs): array
{
    $n = 0; $b = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($abs, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) if ($f->isFile()) { $n++; $b += $f->getSize(); }
    return [$n, $b];
}

/**
 * Descomprime un zip dentro de $dst respetando subcarpetas, con el filtro de nombres y extensiones. Devuelve [copiados,
 * omitidos]. $root = true (1.46): $dst es la raíz del sitio; solo se extraen carpetas (no archivos sueltos) y nunca las
 * del sistema; las carpetas de arriba creadas quedan en $tops.
 */
function fm_unzip(string $zipFile, string $dst, bool $root = false, array &$tops = []): array
{
    if (!class_exists('ZipArchive')) return [0, 0];
    $z = new ZipArchive();
    if ($z->open($zipFile) !== true) return [0, 0];
    $n = 0; $skipped = 0;
    for ($i = 0; $i < $z->numFiles; $i++) {
        $entry = str_replace('\\', '/', (string) $z->getNameIndex($i));
        if ($entry === '' || strpos($entry, '..') !== false || $entry[0] === '/' || strpos($entry, "\0") !== false || strpos($entry, '__MACOSX/') === 0) { $skipped++; continue; }
        $parts = array_values(array_filter(explode('/', $entry), 'strlen'));
        $bad = false; foreach ($parts as $p) if (!fm_name_ok($p)) { $bad = true; break; }
        if ($bad) { $skipped++; continue; }
        if ($root && (count($parts) < 2 && substr($entry, -1) !== '/' || in_array(strtolower($parts[0]), FM_RESERVED, true))) { $skipped++; continue; }
        if ($root) $tops[$parts[0]] = true;
        $rel = implode('/', $parts);
        if (substr($entry, -1) === '/') { @mkdir($dst . '/' . $rel, 0755, true); continue; }
        if (!fm_ext_ok($rel)) { $skipped++; continue; }   // un .zip dentro del zip se guarda tal cual (no se descomprime)
        @mkdir(dirname($dst . '/' . $rel), 0755, true);
        $src = $z->getStream($entry);
        if (!$src) { $skipped++; continue; }
        $out = @fopen($dst . '/' . $rel, 'wb');
        if ($out) { stream_copy_to_stream($src, $out); fclose($out); @chmod($dst . '/' . $rel, 0644); $n++; } else $skipped++;
        fclose($src);
    }
    $z->close();
    return [$n, $skipped];
}
