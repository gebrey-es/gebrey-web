<?php
// Lo que hay que mirar ya: una web caída, un cobro que falla, una caída fuerte de visitas o algo que ha dejado de leerse.
declare(strict_types=1);
require_once __DIR__ . '/vista.php';

/** Stripe se lee cada hora; Google y las tiendas, cuatro veces al día: pasado este tiempo, algo falla. */
const SIN_LEER = 36 * 3600;
const LEIDO_DE = ['stripe' => 'Stripe', 'google_play' => 'Google Play', 'admob' => 'AdMob', 'adsense' => 'AdSense', 'google_paginas' => 'Páginas en Google', 'google_busquedas' => 'Búsquedas de Google', 'bing_paginas' => 'Bing'];

/** Las que no funcionan, con desde cuándo. */
function webs_caidas(): array
{
    return array_intersect_key(array_column(filas("SELECT e.sitio, e.detalle, c.desde FROM estado e LEFT JOIN caidas c ON c.sitio = e.sitio AND c.hasta IS NULL WHERE e.estado = 'mal'"), null, 'sitio'), webs());
}

/**
 * [las de ayer, las normales] si ayer entró menos de la mitad de gente de lo normal y no puede ser casualidad (tres
 * desviaciones); si no, null. Lo normal es lo menor entre la mediana de las dos semanas anteriores y el mismo día de la
 * semana pasada. Hace falta una semana de visitas.
 */
function caida_de_visitas(string $web): ?array
{
    $ayer = dia_mas(hoy(), '-1 day');
    [$primero] = se_sabe('visitas', [$web]);
    if ($primero > dia_mas($ayer, '-7 days') || (isset(webs()[$web]['totales']) && ajuste('totales:' . $web) !== hoy())) {
        return null;
    }
    $dias = [];
    for ($d = max($primero, dia_mas($ayer, '-14 days')); $d < $ayer; $d = dia_mas($d, '+1 day')) {
        $dias[$d] = 0;
    }
    $n = array_map('intval', array_column(filas('SELECT dia, SUM(n) n FROM personas WHERE sitio = ? AND dia BETWEEN ? AND ? GROUP BY dia', [$web, array_key_first($dias), $ayer]), 'n', 'dia'));
    $dias = array_replace($dias, array_intersect_key($n, $dias));
    $orden = array_values($dias);
    sort($orden);
    $normal = min($orden[intdiv(count($orden), 2)], $dias[dia_mas($ayer, '-7 days')]);
    $hubo = $n[$ayer] ?? 0;
    return $hubo < $normal / 2 && $hubo < $normal - 3 * sqrt($normal) ? [$hubo, $normal] : null;
}

/** Todos los avisos, o los de una web. */
function avisos(?string $web = null): void
{
    $r = [];
    $suya = fn(string $k) => $web === null || $web === $k;
    $nombre = fn(string $k) => '<b>' . e(webs()[$k]['nombre']) . '</b>';
    $caidas = webs_caidas();
    foreach ($caidas as $k => $x) {
        if ($suya($k)) {
            $r[] = $nombre($k) . ' no funciona' . ($x['desde'] ? ' desde ' . e(cuando((int)$x['desde'])) : '') . '. ' . e($x['detalle']) . '.';
        }
    }
    foreach (webs_con_cuentas() as $k => $w) {
        $n = suscripciones_de($k)['fallan'] ?? 0;
        if ($n && $suya($k)) {
            $r[] = $nombre($k) . ': ' . ($n === 1 ? 'una suscripción con el cobro fallido' : num($n) . ' suscripciones con el cobro fallido') . '.' . (isset($w['panel']) ? ' <a href="' . e($w['panel']) . '" target="_blank" rel="noopener">Abrir su panel</a>' : '');
        }
        $leida = ajuste('totales:' . $k);
        if (ajuste('totales_error:' . $k) !== '' && $leida < dia_mas(hoy(), '-1 day') && !isset($caidas[$k]) && $suya($k)) {
            $r[] = $nombre($k) . ': sus cifras no se leen' . ($leida !== '' ? ' desde el ' . e(dia_corto($leida)) : '') . '.';
        }
    }
    foreach (webs_con_visitas() as $k => $_) {
        if ($suya($k) && ($x = caida_de_visitas($k))) {
            $r[] = $nombre($k) . ': ' . num($x[0]) . ' ' . detras($x[0], 'Visitas') . ' ayer; lo normal son ' . num($x[1]) . '.';
        }
    }
    foreach ($web === null ? array_intersect_key(lecturas(), LEIDO_DE) : [] as $k => $cuando) {
        // si quien las lee no responde, ya se ha dicho
        if ((int)ajuste('al_dia', '0') - $cuando > SIN_LEER && !array_filter(webs(), fn($w, $s) => !empty($w['estadisticas']) && ajuste('totales_error:' . $s) !== '', ARRAY_FILTER_USE_BOTH)) {
            $r[] = '<b>' . LEIDO_DE[$k] . '</b>: sin leer desde ' . e(cuando($cuando)) . '.';
        }
    }
    foreach ($r as $x) {
        echo '<p class="error" role="alert">' . icono('mal') . ' <span>' . $x . '</span></p>';
    }
}
