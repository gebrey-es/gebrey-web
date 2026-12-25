<?php
// Los informes de cada trimestre y de cada año, que llegan solos a hola@gebrey.es y se pueden abrir en el panel.
declare(strict_types=1);
require_once __DIR__ . '/negocio.php';
require_once __DIR__ . '/buscadores.php';

/** Los de antes de que hubiera informes no se mandan. */
const PRIMER_INFORME = '2026-12-31';
/** Google Play y las tiendas dan lo de los últimos días con retraso: el informe sale el día 8. */
const DIAS_INFORME = 8;
const TRIMESTRES = ['Primer', 'Segundo', 'Tercer', 'Cuarto'];

/** Un informe por su id: «2026-T4» o «2026». Empieza donde empiezan los contadores de ese año. */
function informe(string $id): ?array
{
    if (!preg_match('/^(20\d\d)(?:-T([1-4]))?$/D', $id, $m)) {
        return null;
    }
    [$ano, $n] = [(int)$m[1], (int)($m[2] ?? 0)];
    $desde = $n ? sprintf('%d-%02d-01', $ano, 3 * $n - 2) : "$ano-01-01";
    $hasta = $n ? date('Y-m-t', strtotime(dia_mas($desde, '+2 months'))) : "$ano-12-31";
    $antes = $n ? ($n > 1 ? $ano . '-T' . ($n - 1) : ($ano - 1) . '-T4') : (string)($ano - 1);
    return ['id' => $id, 'nombre' => $n ? TRIMESTRES[$n - 1] . " trimestre de $ano" : "Año $ano", 'corto' => $n ? "{$n}T $ano" : (string)$ano, 'empieza' => $desde, 'desde' => max($desde, inicio($ano)), 'hasta' => $hasta, 'antes' => $antes, 'sale' => dia_mas($hasta, '+' . DIAS_INFORME . ' days')];
}

/** Todos los que hay hasta hoy, del último al primero, y qué ha sido de cada uno. */
function informes(): array
{
    $hoy = hoy();
    $r = [];
    for ($ano = (int)substr($hoy, 0, 4); $ano >= (int)substr(primer_ingreso() ?? $hoy, 0, 4); $ano--) {
        foreach (["$ano", "$ano-T4", "$ano-T3", "$ano-T2", "$ano-T1"] as $id) {
            $x = informe($id);
            if ($x['desde'] > min($hoy, $x['hasta'])) {
                continue;
            }
            $enviado = (int)ajuste('informe:' . $id, '0');
            $x['estado'] = $enviado ? 'Enviado ' . cuando($enviado) : ($x['hasta'] >= PRIMER_INFORME ? 'Llega el ' . dia_corto($x['sale']) . (substr($x['sale'], 0, 4) === substr($hoy, 0, 4) ? '' : ' de ' . substr($x['sale'], 0, 4)) : '');
            $r[] = $x;
        }
    }
    return $r;
}

/**
 * Manda los que toquen, una vez cada uno: el del último trimestre y el del último año, desde el día 8, con las cuentas de
 * todas las webs leídas ese día. Si alguna no responde, espera una semana como mucho.
 */
function mandar_informes(): void
{
    $hoy = hoy();
    $ano = (int)substr($hoy, 0, 4);
    $n = intdiv((int)substr($hoy, 5, 2) - 1, 3);
    $leido = !array_filter(webs(), fn($w, $k) => isset($w['totales']) && (ajuste('totales:' . $k) !== $hoy || ajuste('totales_error:' . $k) !== ''), ARRAY_FILTER_USE_BOTH);
    $fallos = [];
    foreach ([(string)($ano - 1), $n ? "$ano-T$n" : ($ano - 1) . '-T4'] as $id) {
        $x = informe($id);
        if ($x['hasta'] < PRIMER_INFORME || $hoy < $x['sale'] || (!$leido && $hoy < dia_mas($x['sale'], '+7 days')) || ajuste('informe:' . $id) !== '') {
            continue;
        }
        $html = informe_html($x);
        // se apunta justo antes de mandarlo, para que dos peticiones a la vez no lo manden dos veces
        if (q('INSERT OR IGNORE INTO ajustes (clave, valor) VALUES (?, ?)', ['informe:' . $id, (string)time()])->rowCount() === 1 && !escribir('Informe de GEBREY: ' . mb_strtolower($x['nombre']), $html, true)) {
            q('DELETE FROM ajustes WHERE clave = ?', ['informe:' . $id]);
            $fallos[] = $id;
        }
    }
    if ($fallos) {
        throw new RuntimeException('No se ha podido mandar el informe ' . implode(' ni el ', $fallos));
    }
}

/** El informe, con los estilos en cada etiqueta, que es lo que entienden los correos. */
function informe_html(array $x): string
{
    $hasta = min($x['hasta'], hoy());
    $t = ['n' => [$x['desde'], $hasta]];
    $y = informe($x['antes']);
    $cab = ['n' => $x['corto']];
    if ($y['hasta'] >= (primer_ingreso() ?? '9999')) {
        $t['antes'] = [$y['desde'], $y['hasta']];
        $cab['antes'] = $y['corto'] . ($y['desde'] > $y['empieza'] ? ' desde ' . dia_corto($y['desde']) : '');
    }
    $filas = [];
    foreach (['ingresos', 'publicidad', 'visitas', 'nuevas', 'vistas', 'cuentas', 'instalaciones'] as $m) {
        $filas[] = [$m === 'publicidad' ? 'De publicidad' : MEDIDAS[$m][0], ...array_values(array_map(fn($n) => escrita($m, $n), contar($m, $t)))];
    }
    $r = informe_tabla('Resumen', $cab, $filas);

    $medidas = ['ingresos', 'visitas', 'cuentas', 'instalaciones'];
    $meses = meses($x['desde'], $hasta);
    $por_semanas = strlen($x['id']) > 4; // en el del año solo van los meses
    $filas = [];
    foreach (progreso($medidas, $meses) as $i => $p) {
        $filas[] = [MESES_LARGOS[(int)substr($meses[$i][0], 5, 2) - 1], ...array_map(fn($m, $c) => escrita($m, $c[0]) . ($c[1] !== $c[0] ? "\n" . escrita($m, $c[1]) : ''), array_keys($p), $p)];
        foreach ($por_semanas ? progreso($medidas, $semanas = semanas(...$meses[$i])) : [] as $j => $s) {
            $filas[] = ['· ' . dias_de(...$semanas[$j]), ...array_map(fn($m, $c) => escrita($m, $c[0]), array_keys($s), $s)];
        }
    }
    $r .= informe_tabla(($por_semanas ? 'Por meses y semanas' : 'Por meses') . ' (debajo de cada mes, el acumulado)', array_map(fn($m) => MEDIDAS[$m][0], $medidas), $filas);

    $con = fn(string $m, array $repartida) => array_map(fn($f) => [$f[0], ...array_values(array_map(fn($n) => escrita($m, $n), $f[1]))], array_values($repartida));
    $nombres = fn(array $webs) => array_map(fn($w) => $w['nombre'], $webs);
    $r .= informe_tabla('Ingresos por producto', $cab, $con('ingresos', por_producto($t, 'n')));
    $r .= informe_tabla('Publicidad', $cab, $con('publicidad', repartida('publicidad', $t, 'sitio', objetos('admob:') + objetos('adsense:'), [], 'n')));
    $r .= informe_tabla('Visitas por web', $cab, $con('visitas', repartida('visitas', $t, 'sitio', $nombres(webs_con_visitas()), [], 'n')));
    $r .= informe_tabla('Cuentas nuevas', $cab, $con('cuentas', repartida('cuentas', $t, 'sitio', $nombres(array_filter(webs(), fn($w) => isset($w['totales']))), [], 'n')));
    $r .= informe_tabla('Suscripciones', $cab, array_map(fn($m) => [MEDIDAS[$m][0], ...array_values(array_map(fn($n) => escrita($m, $n), contar($m, $t)))], ['altas', 'bajas']));
    if (objetos('busca:')) {
        $r .= informe_tabla('Búsquedas de Google', $cab, [...array_map(fn($m) => [MEDIDAS[$m][0], ...array_values(array_map(fn($n) => escrita($m, $n), contar($m, $t)))], ['clics_google', 'veces']), [MEDIDAS['posiciones'][0], ...array_values(posicion($t))]]);
    }
    foreach (['google' => 'Google', 'bing' => 'Bing'] as $k => $nombre) {
        $paginas = [];
        foreach (webs() as $web => $w) {
            $n = isset($w['buscador']) ? array_map(fn($x) => paginas_de($web, $x[1])[$k], $t) : [];
            if (array_filter($n, 'is_int')) {
                $paginas[] = [$w['nombre'], ...array_values(array_map(fn($x) => $x === null ? '–' : num($x), $n))];
            }
        }
        $r .= informe_tabla("Páginas en $nombre, al acabar", $cab, $paginas);
    }
    $t['total'] = ['', $hasta];
    $r .= informe_tabla('Instalaciones por app', $cab + ['total' => 'Desde el inicio'], [...$con('instalaciones', repartida('instalaciones', $t, 'sitio', objetos('play:'), [], 'n')), ['Total', ...array_values(array_map(fn($n) => escrita('instalaciones', $n), contar('instalaciones', $t)))]]);
    $dias = 'Del ' . dia_corto($x['desde']) . ' al ' . dia_corto($hasta) . ' de ' . substr($hasta, 0, 4);
    return '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . e($x['nombre']) . ' · GEBREY</title></head><body style="margin:0;background:#efe3cf;color:#1b1512;font:15px/1.45 system-ui,-apple-system,Segoe UI,Roboto,sans-serif">'
        . '<div style="max-width:640px;margin:0 auto;padding:24px 16px 40px"><p style="margin:0;font-weight:800;letter-spacing:.02em">GEB<span style="color:#d6301f">R</span>EY</p><h1 style="margin:12px 0 0;font-size:24px;line-height:1.2">' . e($x['nombre']) . '</h1><p style="margin:4px 0 0;color:#5e5146">' . e($dias) . '</p>'
        . $r . '<p style="margin:24px 0 0"><a href="https://gebrey.es/panel/" style="color:#1b1512">Abrir el panel</a></p></div></body></html>';
}

function informe_tabla(string $titulo, array $columnas, array $filas): string
{
    if (!$filas) {
        return '';
    }
    [$letra, $lado] = count($columnas) > 3 ? [12, 3] : [13, 6]; // para que quepa en un móvil estrecho
    $c = 'padding:7px 0 7px ' . $lado . 'px;border-bottom:1px solid #e0d2bb;vertical-align:top;';
    $r = '<h2 style="margin:28px 0 6px;font-size:16px">' . e($titulo) . '</h2><table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;font-size:' . $letra . 'px;background:#f7eedf"><tr><td style="' . $c . '"></td>';
    foreach ($columnas as $n) {
        $r .= '<td align="right" style="' . $c . 'color:#5e5146;padding-right:' . $lado . 'px">' . e($n) . '</td>';
    }
    foreach ($filas as $f) {
        $menor = str_starts_with($f[0], '· ');
        $r .= '</tr><tr><td style="' . $c . ($menor ? 'color:#5e5146' : 'font-weight:600') . '">' . e($f[0]) . '</td>';
        foreach (array_slice($f, 1) as $n) {
            [$suma, $van] = explode("\n", $n) + [1 => ''];
            $r .= '<td align="right" style="' . $c . 'padding-right:' . $lado . 'px;white-space:nowrap' . ($menor ? ';color:#5e5146' : '') . '">' . e($suma) . ($van !== '' ? '<br><span style="color:#5e5146;font-size:11px">' . e($van) . '</span>' : '') . '</td>';
        }
    }
    return $r . '</tr></table>';
}
