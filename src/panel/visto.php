<?php
// Aquí avisa visto.js, desde cada web, de que una persona está viendo una página o de que ha pulsado un enlace que sale.
declare(strict_types=1);
require __DIR__ . '/conexion.php';

/** Algo menos de un día, para que no se vaya retrasando. */
const CADA_DIA = 20 * 3600;
const ROBOT = '/(?<!cu)bot|crawl|spider|slurp|preview|fetch|curl|wget|python|java\/|go-http|headless|lighthouse|monitor|scan|http-client|axios|okhttp|claude|anthropic/i';

header('Cache-Control: no-store');
if (!es_post()) {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
$casa = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
$sitio = $casa === '' ? false : array_search($casa, array_map(fn($w) => $w['casa'] ?? null, webs()), true);
if ($sitio === false) {
    http_response_code(403);
    exit;
}
http_response_code(204);
$ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
$d = json_decode((string)file_get_contents('php://input', false, null, 0, 2000), true);
if (!is_array($d) || $ua === '' || preg_match(ROBOT, $ua)) {
    exit;
}
try {
    if (!es_de_casa() && !frenar('visto|' . ip(), 600, 3600)) {
        apuntar($sitio, $d, $ua);
    }
    // sin hacer esperar a nadie: lo de cada día y, cada cuarto de hora, mirar si las webs responden
    $acabar = current(array_filter(['litespeed_finish_request', 'fastcgi_finish_request'], 'function_exists'));
    if ($acabar) {
        $acabar();
    }
    lo_de_cada_dia(CADA_DIA);
    if ($acabar && toca('revisadas', 900)) {
        revisar_webs();
    }
} catch (Throwable $x) {
    error_log('Panel, visto: ' . $x->getMessage());
}

function apuntar(string $sitio, array $d, string $ua): void
{
    $hoy = hoy();
    // el día lo dice el navegador (el de Canarias), por si la página se abre a medianoche
    $dia = es_dia($d['d'] ?? null) && abs(strtotime($d['d']) - strtotime($hoy)) <= 90000 ? $d['d'] : $hoy;
    if (isset($d['s'])) {
        $destino = is_string($d['s']) ? limpio($d['s'], 120) : '';
        if ($destino !== '') {
            if (!sitio_para('salidas', 'destino', $sitio, $dia, $destino, 200)) {
                $destino = '(otras)';
            }
            q('INSERT INTO salidas (sitio, dia, destino, n) VALUES (?, ?, ?, 1) ON CONFLICT(sitio, dia, destino) DO UPDATE SET n = n + 1', [$sitio, $dia, $destino]);
        }
        return;
    }
    $ruta = is_string($d['r'] ?? null) && str_starts_with($d['r'], '/') ? limpio((string)preg_replace('~/index\.(html|php)$~', '/', rawurldecode($d['r'])), 150) : '/';
    if (!sitio_para('paginas', 'ruta', $sitio, $dia, $ruta, 500)) {
        $ruta = '(otras)';
    }
    q('INSERT INTO paginas (sitio, dia, ruta, vistas) VALUES (?, ?, ?, 1) ON CONFLICT(sitio, dia, ruta) DO UPDATE SET vistas = vistas + 1', [$sitio, $dia, $ruta]);
    $p = $d['p'] ?? null;
    if (!is_array($p) || count($p) !== 3 || frenar('persona|' . ip(), 60, 3600)) {
        return;
    }
    [$primera, $anterior, $dias] = array_values($p);
    if ($anterior === null || !es_dia($anterior) || !es_dia($primera) || $primera > $anterior || $anterior >= $dia || !is_int($dias) || $dias < 2) {
        [$primera, $anterior, $dias] = [$dia, null, 1];
    }
    q('INSERT INTO personas (sitio, dia, primera, anterior, dias, origen, entrada, movil) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$sitio, $dia, $primera, $anterior, min(999, $dias), origen_visita(is_string($d['o'] ?? null) ? $d['o'] : '', is_string($d['u'] ?? null) ? $d['u'] : '', $sitio), $ruta, preg_match('/mobile|android|iphone|ipad/i', $ua) ? 1 : 0]);
}

function limpio(string $s, int $max): string
{
    return mb_substr(trim((string)preg_replace('/[\p{C}<>"\s]+/u', '', mb_scrub($s))), 0, $max);
}

/** Como mucho $max nombres distintos al día en cada web, y 40 desde la misma conexión: lo demás son inventados. */
function sitio_para(string $tabla, string $col, string $sitio, string $dia, string $que, int $max): bool
{
    return valor("SELECT 1 FROM $tabla WHERE sitio = ? AND dia = ? AND $col = ?", [$sitio, $dia, $que]) !== null
        || (!frenar('nuevo|' . ip(), 40, 86400) && (int)valor("SELECT COUNT(*) FROM $tabla WHERE sitio = ? AND dia = ?", [$sitio, $dia]) < $max);
}

/** De dónde llega: los mismos nombres que en groposiciones.es (includes/estadisticas.php). Vacío: directo. */
function origen_visita(string $ref, string $utm, string $sitio): string
{
    $h = mb_strtolower(trim($utm));
    if ($h === '') {
        $h = mb_strtolower(trim($ref));
        if ($h === '' || $h === parse_url(webs()[$sitio]['url'], PHP_URL_HOST)) {
            return '';
        }
    }
    foreach ([
        'Asistentes de IA' => '/chatgpt|openai|perplexity|claude\.ai|gemini\.google|copilot|deepseek|mistral/', 'Correo' => '/^mail\.|\.mail\.|outlook|android\.gm$|^(correo|email|newsletter)$/',
        'Google Play' => '/^play\.google|com\.android\.vending/', 'Google' => '/(^|\.)google(\.|$)|googlequicksearchbox/', 'Bing' => '/(^|\.)bing(\.|$)/',
        'Otros buscadores' => '/duckduckgo|yahoo|ecosia|brave\.|qwant|yandex|startpage/', 'Telegram' => '/telegram|(^|\.)t\.me$/', 'WhatsApp' => '/whatsapp|(^|\.)wa\.me$/',
        'Redes sociales' => '/facebook|instagram|twitter|tiktok|youtube|youtu\.be|linkedin|lnkd|pinterest|reddit|threads\.|(^|\.)(t\.co|x\.com|fb\.com)$/',
    ] as $nombre => $re) {
        if (preg_match($re, $h)) {
            return $nombre;
        }
    }
    return mb_substr((string)preg_replace(['/^www\./', '/[^\p{L}\p{N}._ -]/u'], '', mb_scrub($h)), 0, 40);
}
