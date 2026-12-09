<?php
/**
 * Paquete "audio": texto a voz.
 *
 * Flujo: el texto del elemento (título opcional, cuerpo y, en páginas del constructor, los textos de sus secciones) se
 * limpia de HTML, se parte en trozos por oraciones según el límite del proveedor, cada trozo se convierte por HTTP y
 * los MP3 se concatenan en uploads/audio/<tipo>/<slug>-<idioma>.mp3. La ruta queda en el campo `audio` del elemento
 * (por idioma). El reproductor se inserta al dibujar (gancho 'content') al principio o al final del cuerpo, o lo pone
 * el tema con au_player() / el bloque "Reproductor". Proveedores por HTTP puro: OpenAI, ElevenLabs, Cartesia, Azure, Google;
 * y "prueba", que devuelve un MP3 en silencio sin clave para probar el flujo.
 */
declare(strict_types=1);
if (!function_exists('au_settings')) {

    /** Versión de la API de Cartesia (cabecera Cartesia-Version obligatoria). */
    define('AU_CARTESIA_VERSION', '2026-08-14');

    /** Ajustes del paquete con sus valores por defecto. */
    function au_settings(): array
    {
        static $o = null;
        if ($o !== null) return $o;
        $S = cms_settings();
        $g = fn(string $k, string $d = '') => trim((string) (($S[$k] ?? '') === '' ? $d : $S[$k]));
        // voces: la de cada idioma (campo i18n; un valor viejo sin idiomas vale para el predeterminado) y la lista de otras voces
        $raw = []; $lists = [];
        foreach (['openai', 'elevenlabs', 'cartesia', 'azure', 'google'] as $p) {
            $raw[$p] = $S['audio_' . $p . '_voice'] ?? '';
            $lists[$p] = [];
            foreach (cms_lines((string) ($S['audio_' . $p . '_voices'] ?? '')) as $line) {
                [$id, $name] = array_map('trim', explode('|', $line, 2)) + [1 => ''];
                if ($id !== '' && preg_match('/^[\w.:-]{1,120}$/u', $id)) $lists[$p][$id] = $name;
            }
        }
        return $o = [
            'voice_raw' => $raw, 'voice_list' => $lists,
            'provider' => $g('audio_provider', 'prueba'),
            'openai_key' => $g('audio_openai_key'), 'openai_model' => $g('audio_openai_model', 'gpt-4o-mini-tts'), 'openai_instructions' => $g('audio_openai_instructions'),
            'elevenlabs_key' => $g('audio_elevenlabs_key'), 'elevenlabs_model' => $g('audio_elevenlabs_model', 'eleven_multilingual_v2'),
            'cartesia_key' => $g('audio_cartesia_key'), 'cartesia_model' => $g('audio_cartesia_model', 'sonic-3.6'),
            'cartesia_speed' => max(0.6, min(1.5, (float) str_replace(',', '.', $g('audio_cartesia_speed', '1')) ?: 1.0)),
            'azure_key' => $g('audio_azure_key'), 'azure_region' => $g('audio_azure_region', 'eastus'),
            'google_key' => $g('audio_google_key'),
            'types' => array_values(array_filter(array_map('trim', explode(',', $g('audio_types'))))),
            'player' => in_array($g('audio_player', 'top'), ['top', 'bottom', 'none'], true) ? $g('audio_player', 'top') : 'top',
            'auto' => !empty($S['audio_auto']),
            'title' => !isset($S['audio_title']) || !empty($S['audio_title']),
            'max_chars' => max(500, min(100000, (int) $g('audio_max_chars', '15000'))),
            'numbers' => in_array($g('audio_numbers', 'point'), ['point', 'comma', 'off'], true) ? $g('audio_numbers', 'point') : 'point',
            'exclude' => array_values(array_filter(array_map(fn($t) => preg_replace('/[^#.a-z0-9_-]/i', '', trim($t)) ?? '', explode(',', $g('audio_exclude', '.cms-fuentes'))), fn($t) => ltrim($t, '.#') !== '')),
            'style' => in_array($g('audio_style', 'compacto'), ['compacto', 'nativo'], true) ? $g('audio_style', 'compacto') : 'compacto',
        ];
    }

    /** Voz de un idioma con el proveedor configurado (la de ese idioma, la del predeterminado o la de serie). */
    function au_voice(string $lang, ?string $provider = null): string
    {
        $o = au_settings();
        $p = $provider ?? $o['provider'];
        $v = trim((string) cms_localize($o['voice_raw'][$p] ?? '', $lang));
        return $v !== '' ? $v : (['openai' => 'nova', 'elevenlabs' => 'pNInz6obpgDQGcFmaJgB', 'cartesia' => '', 'azure' => 'es-MX-DaliaNeural', 'google' => 'es-US-Neural2-A'][$p] ?? '');
    }

    /**
     * Voces que se pueden elegir al generar en un idioma: ID => etiqueta. Primero la de ese idioma, luego las de los demás
     * idiomas y las de la lista de Ajustes (en OpenAI, todas las suyas). Vacío con el proveedor de prueba.
     */
    function au_voices(string $lang): array
    {
        $o = au_settings();
        $p = $o['provider'];
        if ($p === 'prueba') return [];
        $multi = count(cms_langs()) > 1;
        $out = [];
        $mine = au_voice($lang);
        if ($mine !== '') $out[$mine] = au_voice_name($mine) . ($multi ? ' (la de ' . strtoupper($lang) . ')' : ' (predeterminada)');
        foreach (cms_langs() as $l) { $v = au_voice($l); if ($v !== '' && !isset($out[$v])) $out[$v] = au_voice_name($v) . ' (la de ' . strtoupper($l) . ')'; }
        foreach ($o['voice_list'][$p] ?? [] as $id => $name) $out += [$id => $name !== '' ? $name : $id];
        if ($p === 'openai') foreach (['alloy', 'ash', 'ballad', 'coral', 'echo', 'fable', 'nova', 'onyx', 'sage', 'shimmer'] as $v) $out += [$v => ucfirst($v)];
        return $out;
    }

    /** Nombre corto de una voz: el de la lista de Ajustes si lo tiene; si no, el ID (abreviado si es muy largo). */
    function au_voice_name(string $id): string
    {
        $o = au_settings();
        $name = (string) ($o['voice_list'][$o['provider']][$id] ?? '');
        if ($name !== '') return $name;
        if ($o['provider'] === 'openai') return ucfirst($id);
        return mb_strlen($id) > 24 ? mb_substr($id, 0, 10) . '…' . mb_substr($id, -6) : $id;
    }

    function au_provider_label(string $p): string
    {
        return ['prueba' => 'Prueba (silencio)', 'openai' => 'OpenAI', 'elevenlabs' => 'ElevenLabs', 'cartesia' => 'Cartesia', 'azure' => 'Azure', 'google' => 'Google Cloud'][$p] ?? $p;
    }

    /** ¿El paquete atiende este tipo de contenido? */
    function au_type_ok(?string $type): bool
    {
        $o = au_settings();
        return $type !== null && $type !== '' && (!$o['types'] || in_array($type, $o['types'], true));
    }

    /** Ruta del MP3 de un elemento en un idioma ('' si no tiene; sin respaldo a otro idioma: un audio en español no va en la página en inglés). */
    function au_path(array $item, string $lang): string
    {
        $v = $item['audio'] ?? '';
        if (is_array($v)) $v = (string) ($v[$lang] ?? '');
        return trim((string) $v);
    }

    /**
     * El elemento con todos sus idiomas (sin localizar): al dibujar el sitio, cms_current()['item'] ya viene resuelto al
     * idioma de la petición y, si en ese idioma no hay audio, traería el del predeterminado por el respaldo bilingüe.
     */
    function au_raw_item(string $type, string $slug): ?array
    {
        $it = $GLOBALS['cms_item_override'][$type][$slug] ?? null;
        if ($it === null) $it = cms_json_read(cms_content_dir($type) . '/' . cms_slugify($slug) . '.json', null);
        return is_array($it) ? $it : null;
    }

    /**
     * Quita del HTML lo que no se debe leer: lo marcado con aria-hidden="true" y los elementos que casan con los selectores
     * de Ajustes (.clase o #id), como las fuentes de los resúmenes de noticias (.cms-fuentes). Con DOM si lo hay.
     */
    function au_exclude(string $html): string
    {
        if (strpos($html, '<') === false) return $html;
        $tokens = au_settings()['exclude'];
        if (class_exists('DOMDocument')) {
            $dom = new DOMDocument();
            $prev = libxml_use_internal_errors(true);
            $ok = $dom->loadHTML('<?xml encoding="UTF-8"><html><body>' . $html . '</body></html>', LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_NONET);
            libxml_clear_errors(); libxml_use_internal_errors($prev);
            if ($ok) {
                $xp = new DOMXPath($dom);
                $q = ['//*[@aria-hidden="true"]'];
                foreach ($tokens as $t) $q[] = $t[0] === '#' ? '//*[@id="' . substr($t, 1) . '"]' : '//*[contains(concat(" ", normalize-space(@class), " "), " ' . ltrim($t, '.') . ' ")]';
                foreach ($q as $query) foreach (iterator_to_array($xp->query($query) ?: []) as $n) if ($n->parentNode) $n->parentNode->removeChild($n);
                $body = $dom->getElementsByTagName('body')->item(0);
                if ($body) { $out = ''; foreach ($body->childNodes as $c) $out .= $dom->saveHTML($c); return $out; }
            }
        }
        // sin DOM: elementos sin anidar del mismo tipo
        $attrs = ['aria-hidden\s*=\s*["\']true["\']'];
        foreach ($tokens as $t) $attrs[] = $t[0] === '#' ? 'id\s*=\s*["\']' . preg_quote(substr($t, 1), '~') . '["\']' : 'class\s*=\s*["\'][^"\']*\b' . preg_quote(ltrim($t, '.'), '~') . '\b[^"\']*["\']';
        foreach ($attrs as $a) $html = preg_replace('~<([a-z][a-z0-9]*)\b[^>]*' . $a . '[^>]*>.*?</\1>~is', ' ', $html) ?? $html;
        return $html;
    }

    /**
     * Números escritos para que cualquier voz los lea bien (2.4 del plugin de WordPress). Las voces en español toman la
     * coma como decimal: con formato "point", "1,000" → "1000" y "4.7" → "4 punto 7"; con "comma", "1.000" → "1000" y
     * "4,7" → "4 coma 7". Fechas (4.7.2024), versiones (v2.3) e IP no se tocan; el texto en inglés tampoco.
     */
    function au_numbers(string $text, string $lang, ?string $format = null): string
    {
        $format = $format ?? au_settings()['numbers'];
        if ($lang === 'en' || !in_array($format, ['point', 'comma'], true) || !preg_match('/\d[.,]\d/', $text)) return $text;
        [$th, $dec, $word] = $format === 'point' ? [',', '.', 'punto'] : ['.', ',', 'coma'];
        $t = preg_quote($th, '/'); $d = preg_quote($dec, '/');
        $before = '(?<![\d.,\p{L}])'; $after = '(?!\d|[.,]\d)';
        $text = preg_replace_callback('/' . $before . '(\d{1,3}(?:' . $t . '\d{3})+)(?:' . $d . '(\d+))?' . $after . '/u',
            fn($m) => str_replace($th, '', $m[1]) . (isset($m[2]) && $m[2] !== '' ? ' ' . $word . ' ' . $m[2] : ''), $text) ?? $text;
        return preg_replace('/' . $before . '(\d+)' . $d . '(\d+)' . $after . '/u', '$1 ' . $word . ' $2', $text) ?? $text;
    }

    /** Texto plano a partir de HTML: párrafos y títulos como pausas, sin URL ni espacios repetidos. */
    function au_plain(string $html): string
    {
        $html = au_exclude($html);
        $s = preg_replace('~<(script|style|figure|figcaption|iframe|svg)\b[^>]*>.*?</\1>~is', ' ', $html) ?? $html;
        $s = preg_replace('~</(p|div|h[1-6]|li|blockquote|tr|section|article)>|<br\s*/?>~i', ". \n", $s) ?? $s;
        $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = preg_replace('~https?://\S+~i', '', $s) ?? $s;
        $s = preg_replace('~[ \t]+~', ' ', $s) ?? $s;
        $s = preg_replace('~\s*\.\s*\.(\s*\.)*~', '.', $s) ?? $s;       // ". ." → "."
        $s = preg_replace('~\n\s*\n+~', "\n", $s) ?? $s;
        return trim($s);
    }

    /** Texto que se leerá de un elemento (título opcional, cuerpo y textos de sus secciones), recortado al máximo. */
    function au_text(string $type, array $item, string $lang): string
    {
        $o = au_settings();
        $def = cms_type($type) ?? [];
        $parts = [];
        $title = trim((string) cms_f($item, $def['title_field'] ?? 'title', $lang));
        if ($o['title'] && $title !== '') $parts[] = rtrim($title, '.!?') . '.';
        foreach ((array) ($def['fields'] ?? []) as $k => $fd) {
            $t = $fd['type'] ?? 'text';
            if ($t === 'html') $parts[] = au_plain(au_content_raw((string) cms_f($item, $k, $lang)));
            elseif ($t === 'sections') foreach ((array) cms_f($item, $k, $lang, []) as $sec) $parts[] = au_section_text((array) $sec, $lang);
        }
        $text = trim(implode("\n", array_filter($parts, fn($p) => trim((string) $p) !== '')));
        if (mb_strlen($text) > $o['max_chars']) {
            $text = mb_substr($text, 0, $o['max_chars']);
            $cut = max(mb_strrpos($text, '. ') ?: 0, mb_strrpos($text, "\n") ?: 0);
            if ($cut > $o['max_chars'] * 0.6) $text = mb_substr($text, 0, $cut + 1);
        }
        return au_numbers($text, $lang);
    }

    /** HTML del editor o Markdown heredado, sin pasar por los ganchos (para no leer los enlaces automáticos, etc.). */
    function au_content_raw(string $text): string
    {
        if (trim($text) === '') return '';
        return preg_match('/^\s*</', $text) ? $text : cms_md($text);
    }

    /** Textos legibles de una sección del constructor, en el orden de los campos del bloque. */
    function au_section_text(array $sec, string $lang): string
    {
        if (!empty($sec['hidden'])) return '';
        $def = cms_block((string) ($sec['type'] ?? ''));
        if (!$def) return '';
        $out = [];
        foreach ((array) ($def['fields'] ?? []) as $k => $fd) {
            $t = $fd['type'] ?? 'text';
            if (!in_array($t, ['text', 'textarea', 'html', 'lines'], true)) continue;
            $v = cms_f((array) ($sec['data'] ?? []), $k, $lang, '');
            if (is_array($v)) $v = implode(". \n", array_map('strval', $v));
            $v = trim((string) $v);
            if ($v === '' || preg_match('~^(https?:)?//|^[a-z0-9_/.-]+\.(png|jpe?g|webp|svg|gif|mp4|pdf)$~i', $v)) continue;
            $out[] = $t === 'html' ? au_plain(au_content_raw($v)) : rtrim($v, '.!?') . '.';
        }
        return implode("\n", $out);
    }

    /** Parte el texto por oraciones en trozos de hasta $limit bytes (los proveedores limitan por petición). */
    function au_chunks(string $text, int $limit): array
    {
        if (strlen($text) <= $limit) return [$text];
        $sentences = preg_split('/(?<!\b(?:Sr|Sra|Dr|Dra|Lic|Ing|Prof|No|Núm|pág|etc|[A-ZÁÉÍÓÚÑ]))(?<=[.!?])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [$text];
        $chunks = []; $cur = '';
        foreach ($sentences as $s) {
            $s = trim($s);
            if ($s === '') continue;
            if (strlen($s) > $limit) {   // una oración larguísima: por palabras
                if ($cur !== '') { $chunks[] = $cur; $cur = ''; }
                $w = '';
                foreach (preg_split('/\s+/u', $s) ?: [] as $word) {
                    if (strlen($w . ' ' . $word) > $limit && $w !== '') { $chunks[] = trim($w); $w = ''; }
                    $w .= ($w === '' ? '' : ' ') . $word;
                }
                if ($w !== '') $chunks[] = trim($w);
                continue;
            }
            if (strlen($cur . ' ' . $s) > $limit && $cur !== '') { $chunks[] = $cur; $cur = $s; }
            else $cur .= ($cur === '' ? '' : ' ') . $s;
        }
        if ($cur !== '') $chunks[] = $cur;
        return $chunks;
    }

    /** Límite de bytes por petición de cada proveedor (con margen). */
    function au_limit(string $provider): int
    {
        return ['openai' => 4000, 'elevenlabs' => 2500, 'cartesia' => 3000, 'azure' => 8000, 'google' => 4500, 'prueba' => 100000][$provider] ?? 3000;
    }

    /** Convierte un trozo de texto en bytes MP3 con el proveedor configurado. Lanza RuntimeException si falla. */
    function au_synth(string $text, ?string $lang = null, string $voice = ''): string
    {
        $o = au_settings();
        $lang = $lang ?? cms_default_lang();
        if ($voice === '') $voice = au_voice($lang);
        switch ($o['provider']) {
            case 'prueba':
                return (string) file_get_contents(__DIR__ . '/assets/silencio.mp3');
            case 'openai':
                if ($o['openai_key'] === '') throw new RuntimeException('Falta la clave de OpenAI en Ajustes → Audio.');
                $body = ['model' => $o['openai_model'], 'input' => $text, 'voice' => $voice, 'response_format' => 'mp3'];
                if ($o['openai_instructions'] !== '' && strpos($o['openai_model'], 'gpt-4o') === 0) $body['instructions'] = $o['openai_instructions'];
                return cms_http_post('https://api.openai.com/v1/audio/speech', $body, ['Authorization: Bearer ' . $o['openai_key']], 180);
            case 'elevenlabs':
                if ($o['elevenlabs_key'] === '') throw new RuntimeException('Falta la clave de ElevenLabs en Ajustes → Audio.');
                return cms_http_post('https://api.elevenlabs.io/v1/text-to-speech/' . rawurlencode($voice) . '?output_format=mp3_44100_128',
                    ['text' => $text, 'model_id' => $o['elevenlabs_model']], ['xi-api-key: ' . $o['elevenlabs_key'], 'Accept: audio/mpeg'], 180);
            case 'cartesia':
                if ($o['cartesia_key'] === '') throw new RuntimeException('Falta la clave de Cartesia en Ajustes → Audio.');
                if ($voice === '') throw new RuntimeException('Falta el ID de la voz de Cartesia en Ajustes → Audio.');
                $body = ['model_id' => $o['cartesia_model'], 'transcript' => $text, 'voice' => ['id' => $voice], 'language' => substr(preg_replace('/[^a-z]/', '', strtolower($lang)) ?: 'es', 0, 2),
                         'output_format' => ['container' => 'mp3', 'sample_rate' => 44100, 'bit_rate' => 128000]];
                if (abs($o['cartesia_speed'] - 1.0) > 0.001) $body['generation_config'] = ['speed' => round($o['cartesia_speed'], 2)];
                $mp3 = cms_http_post('https://api.cartesia.ai/tts/bytes', $body, ['Authorization: Bearer ' . $o['cartesia_key'], 'Cartesia-Version: ' . AU_CARTESIA_VERSION], 180);
                if (($j = json_decode($mp3, true)) !== null) throw new RuntimeException('no devolvió audio: ' . (string) ($j['message'] ?? $j['error'] ?? substr($mp3, 0, 200)));   // un error en JSON no se guarda como .mp3
                return $mp3;
            case 'azure':
                if ($o['azure_key'] === '') throw new RuntimeException('Falta la clave de Azure en Ajustes → Audio.');
                $xmlLang = preg_match('/^([a-z]{2}-[A-Z]{2})/', $voice, $m) ? $m[1] : ($lang === 'en' ? 'en-US' : 'es-MX');
                $ssml = '<speak version="1.0" xmlns="http://www.w3.org/2001/10/synthesis" xml:lang="' . $xmlLang . '"><voice name="' . htmlspecialchars($voice, ENT_QUOTES) . '">' . htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</voice></speak>';
                $region = preg_replace('/[^a-z0-9]/', '', strtolower($o['azure_region'])) ?: 'eastus';
                return cms_http_post('https://' . $region . '.tts.speech.microsoft.com/cognitiveservices/v1', $ssml,
                    ['Ocp-Apim-Subscription-Key: ' . $o['azure_key'], 'Content-Type: application/ssml+xml', 'X-Microsoft-OutputFormat: audio-24khz-96kbitrate-mono-mp3', 'User-Agent: cms_simple'], 180);
            case 'google':
                if ($o['google_key'] === '') throw new RuntimeException('Falta la clave de Google Cloud en Ajustes → Audio.');
                $code = preg_match('/^([a-z]{2}-[A-Z]{2})/', $voice, $m) ? $m[1] : ($lang === 'en' ? 'en-US' : 'es-US');
                $raw = cms_http_post('https://texttospeech.googleapis.com/v1/text:synthesize?key=' . rawurlencode($o['google_key']),
                    ['input' => ['text' => $text], 'voice' => ['languageCode' => $code, 'name' => $voice], 'audioConfig' => ['audioEncoding' => 'MP3']], [], 180);
                $j = json_decode($raw, true);
                if (empty($j['audioContent'])) throw new RuntimeException('Google no devolvió audio.');
                return (string) base64_decode((string) $j['audioContent'], true);
        }
        throw new RuntimeException('Proveedor de voz desconocido: ' . $o['provider']);
    }

    /**
     * Prueba de conexión: una petición autenticada ligera con la clave guardada (listar modelos o voces, o emitir un
     * token), sin sintetizar ni gastar créditos. Devuelve [ok, mensaje, milisegundos].
     */
    function au_test_connection(): array
    {
        $o = au_settings();
        $p = $o['provider'];
        $voice = au_voice(cms_default_lang());   // la del idioma principal
        $t0 = microtime(true);
        try {
            switch ($p) {
                case 'prueba': $msg = 'El proveedor de prueba no se conecta a nada.'; break;
                case 'openai':
                    if ($o['openai_key'] === '') throw new RuntimeException('falta la clave.');
                    $j = json_decode(cms_http_post('https://api.openai.com/v1/models', null, ['Authorization: Bearer ' . $o['openai_key']], 20), true);
                    $msg = 'clave válida (' . count((array) ($j['data'] ?? [])) . ' modelos disponibles).'; break;
                case 'elevenlabs':
                    if ($o['elevenlabs_key'] === '') throw new RuntimeException('falta la clave.');
                    $j = json_decode(cms_http_post('https://api.elevenlabs.io/v1/voices/' . rawurlencode($voice), null, ['xi-api-key: ' . $o['elevenlabs_key']], 20), true);
                    $msg = 'clave válida; voz "' . (string) ($j['name'] ?? $voice) . '".'; break;
                case 'cartesia':
                    if ($o['cartesia_key'] === '') throw new RuntimeException('falta la clave.');
                    $h = ['Authorization: Bearer ' . $o['cartesia_key'], 'Cartesia-Version: ' . AU_CARTESIA_VERSION];
                    if ($voice === '') { cms_http_post('https://api.cartesia.ai/voices?limit=1', null, $h, 20); $msg = 'clave válida, pero falta el ID de la voz.'; break; }
                    $j = json_decode(cms_http_post('https://api.cartesia.ai/voices/' . rawurlencode($voice), null, $h, 20), true);
                    $msg = 'clave válida; voz "' . (string) ($j['name'] ?? $voice) . '"' . (!empty($j['language']) ? ' (' . $j['language'] . ')' : '') . '.'; break;
                case 'azure':
                    if ($o['azure_key'] === '') throw new RuntimeException('falta la clave.');
                    $region = preg_replace('/[^a-z0-9]/', '', strtolower($o['azure_region'])) ?: 'eastus';
                    cms_http_post('https://' . $region . '.api.cognitive.microsoft.com/sts/v1.0/issueToken', '', ['Ocp-Apim-Subscription-Key: ' . $o['azure_key']], 20);
                    $msg = 'clave válida en la región ' . $region . '.'; break;
                case 'google':
                    if ($o['google_key'] === '') throw new RuntimeException('falta la clave.');
                    $j = json_decode(cms_http_post('https://texttospeech.googleapis.com/v1/voices?languageCode=' . (preg_match('/^([a-z]{2}-[A-Z]{2})/', $voice, $m) ? $m[1] : 'es-US') . '&key=' . rawurlencode($o['google_key']), null, [], 20), true);
                    $names = array_column((array) ($j['voices'] ?? []), 'name');
                    $msg = 'clave válida' . ($names && !in_array($voice, $names, true) ? ', pero la voz "' . $voice . '" no está en la lista de ese idioma.' : '.'); break;
                default: throw new RuntimeException('proveedor desconocido.');
            }
            return [true, au_provider_label($p) . ': ' . $msg, (int) round((microtime(true) - $t0) * 1000)];
        } catch (\Throwable $e) {
            return [false, au_provider_label($p) . ': ' . $e->getMessage(), (int) round((microtime(true) - $t0) * 1000)];
        }
    }

    /** Carpeta y ruta relativa del MP3 de un elemento. */
    function au_file(string $type, string $slug, string $lang): string
    {
        return 'uploads/audio/' . preg_replace('/[^a-z0-9_-]/i', '', $type) . '/' . cms_slugify($slug) . '-' . preg_replace('/[^a-z]/', '', $lang) . '.mp3';
    }

    /**
     * Genera el audio de un elemento en un idioma y guarda la ruta en su campo `audio`.
     * $voice: una de au_voices($lang); vacío = la que se usó la última vez en ese elemento e idioma, o la del idioma.
     * La voz usada queda en `audio_voice` (por idioma) para que Regenerar y el automático la repitan.
     * Devuelve [ok, mensaje, ruta]. Lee el elemento sin localizar (con todos los idiomas) para no tocar los demás.
     */
    function au_generate(string $type, string $slug, string $lang, string $voice = ''): array
    {
        $o = au_settings();
        if (!au_type_ok($type)) return [false, 'La colección "' . $type . '" no está entre las que llevan audio (Ajustes → Audio).', ''];
        $prevLang = $GLOBALS['cms_render_lang'] ?? null;
        unset($GLOBALS['cms_render_lang']);
        cms_items_flush();
        $item = cms_item($type, $slug, false);
        if ($prevLang !== null) $GLOBALS['cms_render_lang'] = $prevLang;
        if (!$item) return [false, 'El elemento no existe.', ''];
        $voices = au_voices($lang);
        if ($voice !== '' && $voices && !isset($voices[$voice])) return [false, 'Esa voz no está entre las de Ajustes → Audio.', ''];
        if ($voice === '') $voice = au_item_voice($item, $lang);
        $text = au_text($type, $item, $lang);
        if (mb_strlen($text) < 20) return [false, 'El elemento no tiene texto suficiente para leer' . (count(cms_langs()) > 1 ? ' en ' . strtoupper($lang) : '') . '.', ''];
        @set_time_limit(600);
        @ignore_user_abort(true);   // si se cierra la pestaña a medias, se termina igual: nada queda a medio escribir
        $mp3 = '';
        $chunks = au_chunks($text, au_limit($o['provider']));
        try {
            foreach ($chunks as $c) $mp3 .= au_synth($c, $lang, $voice);
        } catch (\Throwable $e) {
            return [false, au_provider_label($o['provider']) . ': ' . $e->getMessage(), ''];
        }
        if (strlen($mp3) < 100) return [false, 'El proveedor devolvió un archivo vacío.', ''];
        $rel = au_file($type, $slug, $lang);
        $abs = CMS_ROOT . '/' . $rel;
        if (!is_dir(dirname($abs)) && !@mkdir(dirname($abs), 0755, true)) return [false, 'No se pudo crear uploads/audio/. Revisa permisos.', ''];
        // a un temporal y luego rename: el reproductor nunca ve un MP3 a medias
        $tmp = $abs . '.tmp-' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $mp3) === false || !@rename($tmp, $abs)) { @unlink($tmp); return [false, 'No se pudo escribir el MP3 en uploads/audio/.', '']; }
        @chmod($abs, 0644);
        $audio = is_array($item['audio'] ?? null) ? $item['audio'] : [];
        if (!is_array($item['audio'] ?? null) && trim((string) ($item['audio'] ?? '')) !== '') $audio[cms_default_lang()] = (string) $item['audio'];
        $audio[$lang] = $rel;
        $item['audio'] = $audio;
        if ($o['provider'] !== 'prueba') $item['audio_voice'] = [$lang => $voice] + (is_array($item['audio_voice'] ?? null) ? $item['audio_voice'] : []);
        $GLOBALS['au_saving'] = true;
        $ok = cms_item_save($type, $item);
        $GLOBALS['au_saving'] = false;
        if (!$ok) return [false, 'Se generó el MP3 pero no se pudo guardar el elemento.', $rel];
        $kb = (int) round(strlen($mp3) / 1024);
        return [true, 'Audio generado con ' . au_provider_label($o['provider']) . ($o['provider'] !== 'prueba' && $voice !== '' ? ', voz ' . au_voice_name($voice) : '') . ' (' . count($chunks) . ' ' . (count($chunks) === 1 ? 'petición' : 'peticiones') . ', ' . $kb . ' KB, ' . mb_strlen($text) . ' caracteres).', $rel];
    }

    /** Voz con la que se generó (o se generaría) el audio de un elemento en un idioma: la última usada si sigue en la lista, si no la del idioma. */
    function au_item_voice(array $item, string $lang): string
    {
        $last = (string) ($item['audio_voice'][$lang] ?? '');
        return $last !== '' && isset(au_voices($lang)[$last]) ? $last : au_voice($lang);
    }

    /** Quita el audio de un idioma (borra el archivo si está en uploads/audio/). */
    function au_remove(string $type, string $slug, string $lang): bool
    {
        $prevLang = $GLOBALS['cms_render_lang'] ?? null;
        unset($GLOBALS['cms_render_lang']);
        cms_items_flush();
        $item = cms_item($type, $slug, false);
        if ($prevLang !== null) $GLOBALS['cms_render_lang'] = $prevLang;
        if (!$item) return false;
        $path = au_path($item, $lang);
        if ($path !== '' && strpos($path, 'uploads/audio/') === 0 && is_file(CMS_ROOT . '/' . $path)) @unlink(CMS_ROOT . '/' . $path);
        if (is_array($item['audio'] ?? null)) $item['audio'][$lang] = ''; else $item['audio'] = '';
        $GLOBALS['au_saving'] = true;
        $ok = cms_item_save($type, $item);
        $GLOBALS['au_saving'] = false;
        return $ok;
    }

    /**
     * HTML del reproductor. $path relativa (uploads/…) o URL. Siempre lleva el <audio controls> nativo (se ve si no hay
     * JS); con el estilo compacto, el script del paquete (una vez por página) lo convierte en la píldora con onda.
     */
    function au_player(string $path, string $lang, string $label = ''): string
    {
        if (trim($path) === '') return '';
        $S = cms_settings();
        if ($label === '') $label = trim((string) cms_localize($S['audio_label'] ?? '', $lang)) ?: ($lang === 'en' ? 'Listen to this article' : 'Escucha este artículo');
        $url = cms_img($path);
        $compact = au_settings()['style'] === 'compacto';
        $html = '<figure class="cms-audio"' . ($compact ? ' data-au data-au-lang="' . cms_e($lang) . '"' : '') . '><figcaption class="cms-audio-label">' . cms_e($label) . '</figcaption>'
            . '<audio class="cms-audio-el" controls preload="metadata" src="' . cms_e($url) . '"></audio>'
            . '<a class="cms-audio-dl" href="' . cms_e($url) . '" download>MP3</a></figure>';
        if ($compact && empty($GLOBALS['au_js_done'])) $html .= au_js();   // bloque Reproductor con un archivo propio: el <head> no lo sabía
        return $html;
    }

    /** Script del reproductor compacto, una vez por página. */
    function au_js(): string
    {
        if (!empty($GLOBALS['au_js_done'])) return '';
        $GLOBALS['au_js_done'] = true;
        return '<script>' . trim((string) @file_get_contents(__DIR__ . '/assets/audio.js')) . '</script>' . "\n";
    }

    /** CSS del reproductor (el mismo archivo que carga el bloque; el tema puede sobrescribir .cms-audio). */
    function au_css(): string
    {
        return trim((string) @file_get_contents(__DIR__ . '/assets/audio.css'));
    }

    /* ------------------------------------------------------------------ ganchos */

    // reproductor dentro del cuerpo del elemento (antes que otros filtros, para comparar con el HTML original)
    cms_on('content', function (string $html, array $ctx): string {
        $o = au_settings();
        if ($o['player'] === 'none' || empty($ctx['item']) || !au_type_ok((string) ($ctx['type'] ?? ''))) return $html;
        if (function_exists('cms_is_demo') && cms_is_demo()) return $html;
        if (($ctx['page']['route'] ?? '') === 'feed') return $html;   // en el feed RSS el audio va como <enclosure>, no como reproductor dentro del texto
        static $done = false;
        if ($done) return $html;
        $lang = (string) ($ctx['lang'] ?? cms_default_lang());
        $raw = au_raw_item((string) $ctx['type'], (string) ($ctx['item']['slug'] ?? ''));
        $path = $raw ? au_path($raw, $lang) : '';
        if ($path === '') return $html;
        // solo el cuerpo principal: el primer campo html del tipo cuyo HTML coincide con lo que se está dibujando
        $def = cms_type((string) $ctx['type']) ?? [];
        $isBody = false;
        foreach ((array) ($def['fields'] ?? []) as $k => $fd) {
            if (($fd['type'] ?? '') !== 'html') continue;
            $raw = str_replace('{{base}}', CMS_BASE, au_content_raw((string) cms_f($ctx['item'], $k, $lang)));
            if (trim($raw) !== '' && trim($raw) === trim($html)) { $isBody = true; break; }
        }
        if (!$isBody) return $html;
        $done = true;
        $player = au_player($path, $lang);
        return $o['player'] === 'bottom' ? $html . $player : $player . $html;
    }, 5);

    // CSS del reproductor solo en páginas cuyo elemento tiene audio (el bloque carga assets/audio.css por su cuenta)
    cms_on('head', function (array $page): void {
        $cur = cms_current();
        $raw = !empty($cur['item']) ? au_raw_item((string) $cur['type'], (string) ($cur['item']['slug'] ?? '')) : null;
        if (!$raw || au_path($raw, (string) $cur['lang']) === '') return;
        echo '<style>' . au_css() . '</style>' . "\n";
        if (au_settings()['style'] === 'compacto') echo au_js();   // en el <head>: arranca solo con DOMContentLoaded y no pasa por los filtros del contenido
    });

    // feed RSS (1.39): el MP3 del idioma del feed como <enclosure>, para que los lectores y las apps de podcast lo reproduzcan
    cms_on('feed.item', function (array $fi, string $type, array $item, string $lang): array {
        if (!au_type_ok($type) || !empty($fi['enclosure'])) return $fi;
        $raw = au_raw_item($type, (string) ($item['slug'] ?? ''));
        $path = $raw ? au_path($raw, $lang) : '';
        if ($path === '') return $fi;
        $abs = cms_local_path($path);
        $len = $abs && is_file($abs) ? (int) filesize($abs) : 0;
        if ($abs !== null && $len === 0) return $fi;   // ruta local que no existe: nada que adjuntar
        $fi['enclosure'] = ['url' => cms_abs_url(cms_img($path)), 'length' => $len, 'type' => 'audio/mpeg'];
        return $fi;
    });

    // generación automática al publicar (opcional)
    cms_on('item.save', function (string $type, array $item): void {
        $o = au_settings();
        if (!$o['auto'] || !empty($GLOBALS['au_saving']) || ($item['status'] ?? '') !== 'published' || !au_type_ok($type)) return;
        foreach (cms_active_langs() as $l) if (au_path($item, $l) === '') au_generate($type, (string) $item['slug'], $l);
    });

    // botones en la barra lateral del editor. La barra está dentro del <form> del editor y los formularios anidados no
    // existen en HTML (el navegador ignora el interior y el botón enviaba el editor: "guardado" y nada más), así que
    // aquí solo van botones con form="…" y los formularios se imprimen después del editor (gancho admin.item.after).
    cms_on('admin.item.sidebar', function (string $type, array $item): void {
        if (!au_type_ok($type)) return;
        $o = au_settings();
        echo '<div class="ad-field au-box"><label>Audio · ' . cms_e(au_provider_label($o['provider'])) . '</label>';
        foreach (cms_active_langs() as $l) {
            $path = au_path($item, $l);
            $tag = count(cms_langs()) > 1 ? strtoupper($l) . ': ' : '';
            echo '<div class="au-row">';
            if ($path !== '') echo '<audio controls preload="none" src="' . cms_e(cms_img($path)) . '" style="width:100%;height:32px"></audio>';
            // con más de una voz posible: selector que pertenece al formulario de generar (form="…"), no al del editor
            $voices = au_voices($l);
            if (count($voices) > 1) {
                $cur = au_item_voice($item, $l);
                echo '<select name="voice" form="au-generate-' . cms_e($l) . '" class="au-voice" aria-label="Voz' . cms_e(count(cms_langs()) > 1 ? ' ' . strtoupper($l) : '') . '" title="Voz con la que se genera">';
                foreach ($voices as $id => $lab) echo '<option value="' . cms_e((string) $id) . '"' . ((string) $id === $cur ? ' selected' : '') . '>' . cms_e($lab) . '</option>';
                echo '</select> ';
            }
            echo '<button class="ad-btn ad-btn-sm' . ($path !== '' ? ' ad-btn-light' : '') . '" type="submit" form="au-generate-' . cms_e($l) . '" title="Convierte el texto guardado; guarda antes tus cambios">' . $tag . ($path !== '' ? 'Volver a generar' : 'Generar audio') . '</button> ';
            if ($path !== '') echo '<button class="ad-btn ad-btn-sm ad-btn-light" type="submit" form="au-remove-' . cms_e($l) . '">Quitar</button>';
            echo '</div>';
        }
        echo '<p class="ad-help">Convierte el texto tal como está guardado. Tarda unos segundos por cada 4,000 caracteres.</p></div>';
    });

    // formularios de esos botones, fuera del <form> del editor
    cms_on('admin.item.after', function (string $type, array $item): void {
        if (!au_type_ok($type)) return;
        $back = admin_url('edit', ['type' => $type, 'slug' => $item['slug']]);
        foreach (cms_active_langs() as $l) {
            $tag = count(cms_langs()) > 1 ? ' ' . strtoupper($l) : '';
            foreach (['generate' => ' data-busy="Generando el audio' . $tag . '…"' . ' data-busy-note="Tarda unos segundos por cada 4,000 caracteres. No cierres ni salgas de esta página hasta que termine."', 'remove' => ' data-confirm="¿Quitar el audio' . $tag . '?"'] as $action => $extra) {
                if ($action === 'remove' && au_path($item, $l) === '') continue;
                echo '<form method="post" id="au-' . $action . '-' . cms_e($l) . '" action="' . admin_url('pack:audio') . '" class="ad-inline"' . $extra . '>' . admin_csrf_field()
                    . '<input type="hidden" name="action" value="' . $action . '"><input type="hidden" name="type" value="' . cms_e($type) . '"><input type="hidden" name="slug" value="' . cms_e($item['slug']) . '"><input type="hidden" name="lang" value="' . cms_e($l) . '"><input type="hidden" name="back" value="' . cms_e($back) . '"></form>' . "\n";
            }
        }
    });
}
