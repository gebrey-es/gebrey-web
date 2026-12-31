<?php
// Lo que el panel pregunta a las webs: si responden y, a las que llevan sus cuentas, sus totales.
declare(strict_types=1);
require_once __DIR__ . '/nucleo.php';

const AGENTE = 'GebreyPanel-monitor/1.0 (+https://gebrey.es)';

/** ¿Toca ya hacer algo que se hace cada tanto? Solo lo consigue una petición a la vez. */
function toca(string $que, int $segundos): bool
{
    q("INSERT OR IGNORE INTO ajustes (clave, valor) VALUES (?, '0')", [$que]);
    return q('UPDATE ajustes SET valor = ? WHERE clave = ? AND CAST(valor AS INTEGER) <= ?', [(string)time(), $que, time() - $segundos])->rowCount() === 1;
}

function abrir_url(string $url, int $segundos, array $cabeceras = [])
{
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => $segundos,
        CURLOPT_USERAGENT => AGENTE, CURLOPT_HTTPHEADER => $cabeceras, CURLOPT_ENCODING => '', CURLOPT_PROTOCOLS => en_local() ? CURLPROTO_HTTP | CURLPROTO_HTTPS : CURLPROTO_HTTPS]);
    return $c;
}

/** Pide varias direcciones a la vez. Devuelve [clave => [código, texto, ms, error]]. */
function pedir_varias(array $urls, int $segundos): array
{
    $m = curl_multi_init();
    $cs = [];
    foreach ($urls as $k => $url) {
        curl_multi_add_handle($m, $cs[$k] = abrir_url($url, $segundos));
    }
    do {
        curl_multi_exec($m, $quedan);
        if ($quedan) {
            curl_multi_select($m, 1.0);
        }
    } while ($quedan);
    $r = [];
    while ($i = curl_multi_info_read($m)) {
        $k = array_search($i['handle'], $cs, true);
        $r[$k] = [(int)curl_getinfo($cs[$k], CURLINFO_RESPONSE_CODE), (string)curl_multi_getcontent($cs[$k]), (int)round(curl_getinfo($cs[$k], CURLINFO_TOTAL_TIME) * 1000), $i['result'] === CURLE_OK ? '' : curl_strerror($i['result'])];
    }
    return $r;
}

/** «bien», «mal» o «duda» (el hosting ha contestado con otra cosa: un límite o su protección contra robots). */
function juzgar(array $r): array
{
    [$codigo, $texto, , $error] = $r;
    if ($error !== '') {
        return ['mal', $codigo === 0 ? 'No responde' : 'Se corta a medias'];
    }
    if ($codigo >= 500 || $codigo === 404 || $codigo === 410) {
        return ['mal', 'Error ' . $codigo];
    }
    if ($codigo !== 200) {
        return ['duda', 'Respuesta ' . $codigo];
    }
    return str_contains($texto, '</html>') || str_starts_with(ltrim($texto), '{') ? ['bien', ''] : ['mal', 'Página a medias o vacía'];
}

function revisar_webs(): void
{
    $urls = array_map(fn($w) => $w['salud'] ?? $w['url'], webs());
    $r = array_map(fn($x) => [...juzgar($x), $x[2]], pedir_varias($urls, 12));
    // un fallo suelto no es una caída: se vuelve a mirar
    $malas = array_filter($urls, fn($k) => ($r[$k][0] ?? 'mal') === 'mal', ARRAY_FILTER_USE_KEY);
    if ($malas) {
        sleep(en_local() ? 0 : 3);
        foreach (pedir_varias($malas, 12) as $k => $x) {
            $r[$k] = [...juzgar($x), $x[2]];
        }
    }
    $ahora = time();
    bd()->beginTransaction();
    foreach ($r as $k => [$estado, $detalle, $ms]) {
        q('INSERT INTO estado (sitio, estado, detalle, ms, visto) VALUES (?, ?, ?, ?, ?) ON CONFLICT(sitio) DO UPDATE SET estado = excluded.estado, detalle = excluded.detalle, ms = excluded.ms, visto = excluded.visto', [$k, $estado, $detalle, $ms, $ahora]);
        $abierta = valor('SELECT id FROM caidas WHERE sitio = ? AND hasta IS NULL', [$k]);
        if ($estado === 'mal' && $abierta === null) {
            q('INSERT INTO caidas (sitio, desde, detalle) VALUES (?, ?, ?)', [$k, $ahora, $detalle]);
        } elseif ($estado === 'bien' && $abierta !== null) {
            q('UPDATE caidas SET hasta = ? WHERE id = ?', [$ahora, $abierta]);
        }
    }
    bd()->commit();
}

/**
 * Desde qué día se piden las estadísticas: Google corrige hasta el mes anterior al último día que había dado. Una fuente que
 * se lee por primera vez trae su historia, así que esa vez se pide todo («historia» dice de cuáles ya se ha pedido).
 */
function estadisticas_desde(): string
{
    $todo = date('Y-m-d', strtotime('-' . MESES_GUARDADOS . ' months'));
    $ultimos = array_column(filas("SELECT MAX(dia) d FROM cifras WHERE sitio LIKE '%:%' GROUP BY substr(sitio, 1, instr(sitio, ':'))"), 'd');
    $falta = array_diff(array_keys((array)json_decode(ajuste('leidas', '{}'), true)), json_decode(ajuste('historia', '[]'), true));
    return !$ultimos || $falta || ajuste('historia') === '' ? $todo : max($todo, dia_mas(min($ultimos), '-75 days'));
}

/** Guarda las estadísticas de Google Play, los anuncios y los buscadores que trae GR Gestor Plus, desde ese día. */
function guardar_estadisticas(array $d, string $desde): void
{
    q("DELETE FROM cifras WHERE sitio LIKE '%:%' AND dia >= ?", [$desde]);
    $s = bd()->prepare("INSERT OR REPLACE INTO cifras (sitio, dia, clave, nombre, unidad, valor) VALUES (?, ?, ?, ?, '', ?)");
    foreach ($d['series'] as $x) {
        if (!isset(FUENTES[$x['fuente'] ?? '']) || !is_string($x['objeto'] ?? null) || !is_array($x['metricas'] ?? null)) {
            continue;
        }
        $sitio = FUENTES[$x['fuente']] . mb_substr($x['objeto'], 0, 120);
        $nombre = mb_substr((string)($x['nombre'] ?? $x['objeto']), 0, 60);
        foreach ($x['metricas'] as $clave => $dias) {
            foreach (is_array($dias) ? $dias : [] as $dia => $n) {
                if (es_dia($dia) && $dia >= $desde) {
                    $s->execute([$sitio, $dia, mb_substr((string)$clave, 0, 120), $nombre, (int)$n]);
                }
            }
        }
    }
    $leidas = array_filter(array_map(fn($t) => is_string($t) ? (int)strtotime($t) : 0, array_intersect_key(is_array($d['leidas'] ?? null) ? $d['leidas'] : [], FUENTES + ['stripe' => ''])));
    poner_ajuste('leidas', (string)json_encode($leidas));
    if ($desde <= date('Y-m-d', strtotime('-' . MESES_GUARDADOS . ' months'))) {
        poner_ajuste('historia', (string)json_encode(array_keys($leidas)));
    }
}

/** Las que hay, las que se van, lo fijo al mes y los cobros que fallan; y por día, altas, bajas y desde dónde llega quien se registra y quien paga. */
function guardar_cobro(string $sitio, array $d, string $desde): void
{
    $s = bd()->prepare("INSERT OR REPLACE INTO cifras (sitio, dia, clave, nombre, unidad, valor) VALUES (?, ?, ?, ?, '', ?)");
    $poner = function (mixed $dias, string $clave, string $nombre) use ($s, $sitio, $desde): void {
        foreach (is_array($dias) ? $dias : [] as $dia => $n) {
            if (es_dia($dia) && $dia >= $desde && (int)$n > 0) {
                $s->execute([$sitio, $dia, $clave, $nombre, (int)$n]);
            }
        }
    };
    $poner($d['suscripciones']['altas'] ?? null, 'altas', 'Altas');
    $poner($d['suscripciones']['bajas'] ?? null, 'bajas', 'Bajas');
    foreach (['registros' => 'registro:', 'pagan' => 'pago:'] as $que => $clave) {
        foreach (is_array($d['embudo'][$que] ?? null) ? $d['embudo'][$que] : [] as $dia => $origenes) {
            foreach (is_array($origenes) ? $origenes : [] as $origen => $n) {
                $origen = mb_substr((string)$origen, 0, 40);
                $poner([$dia => $n], $clave . $origen, $origen);
            }
        }
    }
    poner_ajuste('suscripciones:' . $sitio, (string)json_encode(array_map('intval', array_intersect_key($d['suscripciones'], ['activas' => 1, 'se_van' => 1, 'al_mes' => 1, 'fallan' => 1]))));
}

/** Lo más buscado en Google de cada web y lo que no se ha podido leer de ellas. */
function guardar_busquedas(array $d): void
{
    $r = [];
    foreach ($d['busquedas'] as $web => $lista) {
        foreach (is_array($lista) ? array_slice($lista, 0, 50) : [] as $x) {
            if (is_string($x['texto'] ?? null)) {
                $r[(string)$web][] = ['texto' => mb_substr($x['texto'], 0, 120), 'clics' => (int)($x['clics'] ?? 0), 'veces' => (int)($x['veces'] ?? 0), 'posicion' => (float)($x['posicion'] ?? 0)];
            }
        }
    }
    poner_ajuste('busquedas', (string)json_encode($r, JSON_UNESCAPED_UNICODE));
    poner_ajuste('buscadores', (string)json_encode(array_filter(is_array($d['buscadores'] ?? null) ? $d['buscadores'] : [], 'is_string')));
}

/**
 * Trae los totales de una web: sus visitas ya sumadas, sus cifras por día y sus ingresos. Va con un vale que la web
 * comprueba en vale.php, así que no hay claves que guardar en ninguna. Devuelve el error, o ''.
 */
function traer_totales(string $sitio): string
{
    $w = webs()[$sitio];
    $antes = ajuste('totales:' . $sitio);
    // los ingresos se pueden apuntar con meses de retraso: de la web que los lleva se lee siempre todo; de las demás, la primera
    // vez que se piden sus suscripciones
    $desde = $antes === '' || ajuste('suscripciones:' . $sitio) === '' || ($w['visitas'] ?? true) === false ? date('Y-m-d', strtotime('-' . MESES_GUARDADOS . ' months')) : dia_mas($antes, '-35 days');
    $vale = b64url(random_bytes(32));
    pase_nuevo('vale', $vale, 60);
    $est = empty($w['estadisticas']) ? null : estadisticas_desde();
    $c = abrir_url($w['totales'] . '?desde=' . $desde . ($est ? '&estadisticas=' . $est : ''), 20, ['X-Vale: ' . $vale, 'Accept: application/json']);
    $texto = curl_exec($c);
    $codigo = (int)curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    $d = is_string($texto) && $codigo === 200 ? json_decode($texto, true) : null;
    if (!is_array($d) || ($d['version'] ?? 0) !== 1) {
        return $codigo === 404 ? 'Aún no da sus cifras' : ($codigo === 0 ? 'No responde' : 'Respuesta ' . $codigo);
    }
    $lista = fn(string $k) => array_filter(is_array($d[$k] ?? null) ? $d[$k] : [], fn($x) => is_array($x) && es_dia($x['dia'] ?? null) && $x['dia'] >= $desde);
    if ($est && array_filter($lista('ingresos'), fn($x) => !isset($x['fuente']))) {
        return 'Sus ingresos no dicen de dónde vienen'; // sin saberlo, los anuncios se contarían dos veces
    }
    bd()->beginTransaction();
    foreach (['personas', 'paginas', 'cifras'] as $t) {
        q("DELETE FROM $t WHERE sitio = ? AND dia >= ?", [$sitio, $desde]);
    }
    foreach ($lista('personas') as $x) {
        $anterior = es_dia($x['anterior'] ?? null) && $x['anterior'] < $x['dia'] ? $x['anterior'] : null;
        q('INSERT INTO personas (sitio, dia, primera, anterior, dias, origen, entrada, movil, n) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$sitio, $x['dia'], es_dia($x['primera'] ?? null) ? $x['primera'] : $x['dia'], $anterior, (int)($x['dias'] ?? 1), mb_substr((string)($x['origen'] ?? ''), 0, 40), mb_substr((string)($x['entrada'] ?? '/'), 0, 190), empty($x['movil']) ? 0 : 1, max(1, (int)($x['n'] ?? 1))]);
    }
    foreach ($lista('paginas') as $x) {
        q('INSERT OR REPLACE INTO paginas (sitio, dia, ruta, vistas) VALUES (?, ?, ?, ?)', [$sitio, $x['dia'], mb_substr((string)($x['ruta'] ?? '/'), 0, 190), (int)($x['vistas'] ?? 0)]);
    }
    foreach (is_array($d['cifras'] ?? null) ? $d['cifras'] : [] as $clave => $x) {
        foreach (is_array($x['dias'] ?? null) ? $x['dias'] : [] as $dia => $n) {
            if (es_dia($dia) && $dia >= $desde && (int)$n !== 0) {
                q('INSERT OR REPLACE INTO cifras (sitio, dia, clave, nombre, unidad, valor) VALUES (?, ?, ?, ?, ?, ?)', [$sitio, $dia, mb_substr((string)$clave, 0, 40), mb_substr((string)($x['nombre'] ?? $clave), 0, 60), ($x['unidad'] ?? '') === 'cts' ? 'cts' : '', (int)$n]);
            }
        }
    }
    foreach ($lista('ingresos') as $x) {
        if (in_array($x['fuente'] ?? '', ['admob', 'adsense'], true)) {
            continue; // los anuncios se suman con las estadísticas, que traen lo ganado sin redondear
        }
        $producto = mb_substr((string)($x['producto'] ?? 'Otro'), 0, 60);
        q("INSERT INTO cifras (sitio, dia, clave, nombre, unidad, valor) VALUES (?, ?, ?, ?, 'cts', ?) ON CONFLICT(sitio, dia, clave) DO UPDATE SET valor = valor + excluded.valor", [$sitio, $x['dia'], 'ingresos:' . $producto, $producto, (int)($x['cts'] ?? 0)]);
    }
    if ($est && is_array($d['estadisticas']['series'] ?? null)) {
        guardar_estadisticas($d['estadisticas'], $est);
    }
    if ($est && is_array($d['busquedas'] ?? null)) {
        guardar_busquedas($d);
    }
    if (is_array($d['suscripciones'] ?? null)) {
        guardar_cobro($sitio, $d, $desde);
    }
    $ahora = [];
    foreach (is_array($d['ahora'] ?? null) ? array_slice($d['ahora'], 0, 8) : [] as $x) {
        if (is_string($x['nombre'] ?? null) && is_int($x['valor'] ?? null)) {
            $ahora[] = ['nombre' => mb_substr($x['nombre'], 0, 60), 'n' => $x['valor'], 'unidad' => ($x['unidad'] ?? '') === 'cts' ? 'cts' : ''];
        }
    }
    poner_ajuste('ahora:' . $sitio, (string)json_encode($ahora, JSON_UNESCAPED_UNICODE));
    poner_ajuste('totales:' . $sitio, hoy());
    bd()->commit();
    return '';
}

/** Pone el panel al día: las webs que llevan sus cuentas y si responden todas. */
function poner_al_dia(): void
{
    foreach (webs() as $k => $w) {
        if (isset($w['totales'])) {
            try {
                $error = traer_totales($k);
            } catch (Throwable $x) {
                if (bd()->inTransaction()) {
                    bd()->rollBack();
                }
                error_log('Panel, totales de ' . $k . ': ' . $x->getMessage());
                $error = 'No se han podido leer';
            }
            poner_ajuste('totales_error:' . $k, $error);
        }
    }
    if (toca('revisadas', 60)) {
        revisar_webs();
    }
    limpiar();
    poner_ajuste('al_dia', (string)time());
}

/**
 * Lo de cada día: poner el panel al día y mandar los informes que toquen, si han pasado $cada segundos desde la última vez.
 * Lo piden tareas.php, al que avisa GitHub, y visto.php con la primera visita. «ok», «ya» (no toca) o «mal».
 */
function lo_de_cada_dia(int $cada): string
{
    if (!toca('tareas', $cada)) {
        return 'ya';
    }
    set_time_limit(120);
    ignore_user_abort(true);
    poner_ajuste('tareas', (string)(time() - $cada + 3600)); // si se corta a medias o falla, se repite dentro de una hora
    try {
        require_once __DIR__ . '/informes.php';
        poner_al_dia();
        mandar_informes();
    } catch (Throwable $x) {
        error_log('Panel, lo de cada día: ' . $x->getMessage());
        return 'mal';
    }
    poner_ajuste('tareas', (string)time());
    return 'ok';
}
