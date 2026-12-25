<?php
// Lo común de las páginas del panel: cabecera, tablas de contadores, listas y gráfico.
declare(strict_types=1);
require_once __DIR__ . '/negocio.php';
require_once __DIR__ . '/clientes.php';
require_once __DIR__ . '/buscadores.php';

const ICONOS = [
    'ajustes' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3.1 14H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 10 3.1V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.1a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
    'bien' => '<circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.7 2.7L16 9.8"/>',
    'mal' => '<path d="M12 3 2.5 20h19L12 3z"/><path d="M12 10v4.5M12 17.4v.1"/>',
    'duda' => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9.4a2.5 2.5 0 1 1 3.4 2.4c-.6.3-1 .8-1 1.5v.4M12 16.6v.1"/>',
    'huella' => '<path d="M4 13v-2a8 8 0 0 1 16 0v2M7 15v-4a5 5 0 0 1 10 0v3c0 1.9-.3 3.7-.8 5.4M10 20c.7-1.5 1-3.2 1-5v-4a1 1 0 0 1 2 0v4c0 2.3-.5 4.5-1.4 6.5M6.8 19c.2-.7.2-1.3.2-2"/>',
    'fuera' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
    'atras' => '<path d="M15 5l-7 7 7 7"/>',
    'abrir' => '<path d="m9 5 7 7-7 7"/>',
    'instalar' => '<path d="M12 4v11M7.5 10.5 12 15l4.5-4.5M5 19h14"/>',
];

function icono(string $n): string
{
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ICONOS[$n] . '</svg>';
}

function recurso(string $f): string
{
    return $f . '?v=' . substr((string)md5_file(__DIR__ . '/' . $f), 0, 8);
}

function cabecera(string $titulo, string $cuerpo = '', bool $dentro = true): void
{
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('Referrer-Policy: same-origin');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self'; connect-src 'self'; manifest-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    if (es_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    ?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($titulo) ?> · GEBREY</title>
<meta name="robots" content="noindex">
<meta name="theme-color" content="#14100e" media="(prefers-color-scheme: dark)"><meta name="theme-color" content="#efe3cf" media="(prefers-color-scheme: light)">
<link rel="icon" href="<?= recurso('img/panel.svg') ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= recurso('img/panel-192.png') ?>">
<link rel="manifest" href="<?= recurso('panel.webmanifest') ?>">
<link rel="stylesheet" href="<?= recurso('panel.css') ?>">
<script src="<?= recurso('panel.js') ?>" defer></script>
</head>
<body class="<?= e($cuerpo) ?>">
<header class="cab"><div class="caja">
  <a class="marca" href="./">GEB<b>R</b>EY</a>
  <?php if ($dentro): ?><span class="cab-der"><button type="button" class="boton suave" data-instalar hidden><?= icono('instalar') ?> Instalar</button><a class="redondo" href="ajustes.php" aria-label="Ajustes"><?= icono('ajustes') ?></a></span><?php endif; ?>
</div></header>
<main class="caja">
<?php
}

function pie(): void
{
    echo '</main><div id="pista" role="tooltip" hidden></div></body></html>';
}

/** Una lista con barras, de diez en diez. $de: el total del que son parte (pone el porcentaje). «largas»: los nombres, enteros. */
function lista(string $titulo, array $filas, int $de = 0, ?callable $nombre = null, ?callable $cifra = null, string $clase = ''): void
{
    if (!$filas) {
        return;
    }
    $max = max(1, ...array_map(fn($f) => abs((int)$f['n']), $filas));
    echo '<section class="ficha"><h2>' . e($titulo) . '</h2><ol class="barras ' . $clase . '">';
    foreach (array_values($filas) as $i => $f) {
        $t = $nombre ? $nombre($f['nombre']) : $f['nombre'];
        echo '<li' . ($i >= 10 ? ' hidden' : '') . '><span class="que" title="' . e($t) . '">' . e($t) . '</span><span class="cuanto">' . ($cifra ? $cifra((int)$f['n']) : num((int)$f['n']))
            . ($de > 0 ? ' <small>' . parte((int)$f['n'], $de) . '</small>' : '') . '</span><span class="barra" style="width:' . round(100 * abs((int)$f['n']) / $max, 1) . '%"></span></li>';
    }
    echo '</ol>' . (count($filas) > 10 ? '<button type="button" class="boton suave" data-mas="10">Ver más</button>' : '') . '</section>';
}

/**
 * Un gráfico de columnas. $partes: [clave => [clase, nombre]], de abajo arriba. $columnas: lo que dicen la etiqueta y la
 * tabla de cada columna, [nombre => clave o función]. $dinero: van en millonésimas de euro.
 */
function grafico(array $serie, string $titulo, array $partes, array $columnas, bool $dinero = false): void
{
    $suma = fn($x) => array_sum(array_map(fn($k) => max(0, $x[$k]), array_keys($partes)));
    $max = max(array_map($suma, $serie) ?: [0]);
    if ($max === 0) {
        return;
    }
    $paso = 10 ** floor(log10($max));
    $paso = $max / $paso > 5 ? $paso * 2 : ($max / $paso > 2 ? $paso : $paso / 2);
    $paso = max($dinero ? 10_000 : 1, $paso);
    $techo = (int)(ceil($max / $paso) * $paso);
    $cada = (int)ceil(count($serie) / 7);
    $ultimo = count($serie) - 1;
    $de = fn($x, $c) => (int)(is_string($c) ? $x[$c] : $c($x));
    echo '<section class="ficha"><div class="fila"><h2>' . e($titulo) . '</h2>';
    if (count($partes) > 1) {
        echo '<ul class="leyenda">' . implode('', array_map(fn($q) => '<li class="' . $q[0] . '">' . e($q[1]) . '</li>', $partes)) . '</ul>';
    }
    echo '</div><div class="grafico"><div class="rejilla" aria-hidden="true">';
    for ($y = 0; $y <= $techo; $y += $paso) {
        echo '<span style="bottom:' . round(100 * $y / $techo, 2) . '%"><i>' . ($dinero ? num($y / 1_000_000, $paso < 1_000_000 ? 2 : 0) : num($y)) . '</i></span>';
    }
    echo '</div><div class="columnas">';
    foreach ($serie as $i => $x) {
        $dice = [$x['largo']];
        foreach ($columnas as $nombre => $c) {
            $n = $de($x, $c);
            $dice[] = $dinero ? $nombre . ': ' . dinero($n) : num($n) . ' ' . detras($n, $nombre);
        }
        echo '<div class="columna" tabindex="0" data-pista="' . e(json_encode($dice, JSON_UNESCAPED_UNICODE)) . '" aria-label="' . e($dice[0] . ': ' . implode(', ', array_slice($dice, 1))) . '"><span class="pila">';
        foreach (array_reverse($partes) as $k => [$clase]) {
            echo $x[$k] > 0 ? '<i class="' . $clase . '" style="height:' . round(100 * $x[$k] / $techo, 2) . '%"></i>' : '';
        }
        echo '</span><span class="eje">' . (($ultimo - $i) % $cada === 0 ? e($x['corto']) : '') . '</span></div>';
    }
    echo '</div></div><details><summary>Ver en tabla</summary><div class="tabla"><table><thead><tr><th></th><th>' . implode('</th><th>', array_map('e', array_keys($columnas))) . '</th></tr></thead><tbody>';
    foreach (array_reverse($serie) as $i => $x) {
        echo '<tr' . ($i >= 10 ? ' hidden' : '') . '><th scope="row">' . e($x['largo']) . '</th>';
        foreach ($columnas as $c) {
            echo '<td>' . e($dinero ? dinero($de($x, $c)) : num($de($x, $c))) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>' . (count($serie) > 10 ? '<button type="button" class="boton suave" data-mas="10">Ver más</button>' : '') . '</details></section>';
}

function cifra(string $nombre, string $valor, string $junto = ''): string
{
    return '<div class="cifra"><dt>' . e($nombre) . '</dt><dd>' . e($valor) . ($junto !== '' ? ' <small>' . e($junto) . '</small>' : '') . '</dd></div>';
}

/** Lo que pone encima de cada contador: [clave => [nombre, desde cuándo]]. */
function columnas(array $tramos): array
{
    $r = [];
    foreach ($tramos as $k => [$a]) {
        $r[$k] = match ($k) {
            'hoy' => ['Hoy', dia_corto($a)],
            'semana' => ['Semana', 'desde ' . dia_corto($a)],
            'mes' => ['Mes', 'desde ' . dia_corto($a)],
            'ano' => ['Año', 'desde ' . dia_corto($a)],
            default => ['Total', 'desde el inicio'],
        };
    }
    return $r;
}

/**
 * Una tabla de contadores. En el móvil, el nombre de cada fila va encima de sus cifras. $filas: [[nombre, cifras, clase, mes]], ya
 * en HTML; las que llevan mes son sus semanas y salen al abrirlo (panel.js). Las que pasan de diez esperan a «Ver más».
 */
function tabla(string $titulo, array $columnas, array $filas, string $lado = ''): void
{
    $quedan = 10;
    echo '<section class="ficha"><div class="fila"><h2>' . e($titulo) . '</h2>' . $lado . '</div><table class="conta" style="--cuantas:' . count($columnas) . '"><thead><tr><th></th>';
    foreach ($columnas as [$n, $debajo]) {
        echo '<th scope="col">' . e($n) . ($debajo !== '' ? '<small>' . e($debajo) . '</small>' : '') . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($filas as $f) {
        [$nombre, $cifras, $clase] = $f;
        $esconde = isset($f[3]) || ($clase === '' && $quedan-- <= 0);
        echo '<tr class="' . $clase . '"' . (isset($f[3]) ? ' data-de="' . e($f[3]) . '"' : '') . ($esconde ? ' hidden' : '') . '><th scope="row">' . $nombre . '</th><td>' . implode('</td><td>', $cifras) . '</td></tr>';
    }
    echo '</tbody></table>' . ($quedan < 0 ? '<button type="button" class="boton suave" data-mas="10">Ver más</button>' : '') . '</section>';
}

/** Las filas de una tabla con una medida repartida (por web, por app…) y su total al final. $enlace: a dónde lleva cada una. */
function filas_de(string $medida, array $repartida, ?callable $enlace = null, string $total = 'Total'): array
{
    $r = [];
    $suma = [];
    foreach ($repartida as $k => [$nombre, $n]) {
        $r[] = [$enlace ? $enlace((string)$k, $nombre) : e($nombre), array_map(fn($x) => escrita($medida, $x), $n), ''];
        foreach ($n as $t => $x) {
            $suma[$t] = $x === null && ($suma[$t] ?? null) === null ? null : ($suma[$t] ?? 0) + (int)$x;
        }
    }
    if ($total !== '' && $r) {
        $r[] = [e($total), array_map(fn($x) => escrita($medida, $x), $suma), 'total'];
    }
    return $r;
}

/** Lo sumado y, debajo, lo que va acumulado. */
function con_acumulado(array $medidas): array
{
    return array_map(fn($m, $x) => escrita($m, $x[0]) . ($x[1] === null ? '' : '<small>' . escrita($m, $x[1]) . '</small>'), array_keys($medidas), $medidas);
}

/** El progreso de unas medidas en un tramo, por semanas o por meses que se abren en semanas, con lo que va acumulado. */
function desglose(string $titulo, array $medidas, array $tramo, bool $por_meses, array $sitios = []): void
{
    $filas = [];
    $tramos = $por_meses ? meses(...$tramo) : semanas(...$tramo);
    foreach (progreso($medidas, $tramos, $sitios) as $i => $x) {
        [$de, $al] = $tramos[$i];
        if (!$filas && !array_filter($x, fn($y) => $y[0] !== null)) {
            continue; // todavía no se medía nada de esto
        }
        if (!$por_meses) {
            $filas[] = [e(dias_de($de, $al)), con_acumulado($x), ''];
            continue;
        }
        $mes = substr($de, 0, 7);
        $filas[] = ['<button type="button" class="abre" data-abre="' . $mes . '" aria-expanded="false">' . icono('abrir') . ' ' . e(MESES_LARGOS[(int)substr($de, 5, 2) - 1]) . '</button>', con_acumulado($x), 'mes'];
        $semanas = semanas($de, $al);
        foreach (progreso($medidas, $semanas, $sitios, array_map(fn($y) => (int)$y[1] - (int)$y[0], $x)) as $j => $y) {
            $filas[] = [e(dias_de(...$semanas[$j])), con_acumulado($y), 'semana', $mes];
        }
    }
    // el total es lo último acumulado, menos en las instalaciones, que traen las de otros años
    $filas[] = ['Total', array_map(fn($m) => escrita($m, contar($m, [$tramo], $sitios)[0]) . ($m === 'instalaciones' ? '<small>' . num(instaladas($sitios, $tramo[1])) . '</small>' : ''), $medidas), 'total'];
    tabla($titulo, array_map(fn($m) => [MEDIDAS[$m][0], ''], $medidas), $filas, '<span class="gris clave"><b>' . ($por_meses ? 'Mes' : 'Semana') . '</b> · acumulado</span>');
}

/** El acumulado de una medida, semana a semana. */
function grafico_acumulado(string $titulo, string $medida, array $tramo): void
{
    $serie = [];
    $tramos = semanas(...$tramo);
    foreach (progreso([$medida], $tramos) as $i => [$medida => [$n, $van]]) {
        if ($n !== null) {
            $serie[] = ['corto' => dia_corto($tramos[$i][0]), 'largo' => dias_de(...$tramos[$i]), 'antes' => $van - $n, 'n' => $n, 'van' => $van];
        }
    }
    grafico($serie, $titulo, ['antes' => ['a', 'Hasta la semana anterior'], 'n' => ['p', 'De la semana']], ['Acumulado' => 'van', 'De la semana' => 'n'], MEDIDAS[$medida][4] === 'dinero');
}

/** Una dirección del panel, sin lo que va vacío. */
function direccion(string $pagina, array $datos): string
{
    return $pagina . '?' . http_build_query(array_filter($datos, fn($x) => $x !== null && $x !== ''));
}

/** El título de una web o de una app, con la vuelta al panel. */
function arriba(string $titulo, string $lado): void
{
    echo '<div class="fila"><h1><a class="redondo" href="./" aria-label="Volver">' . icono('atras') . '</a> ' . e($titulo) . '</h1>' . $lado . '</div>';
}

/** Botones para elegir una cosa entre varias: [valor => nombre]. */
function elegir(string $nombre, array $opciones, string $puesta, callable $enlace): string
{
    $r = '';
    foreach ($opciones as $k => $n) {
        $r .= '<a href="' . e($enlace((string)$k)) . '"' . ((string)$k === $puesta ? ' aria-current="true"' : '') . '>' . e($n) . '</a>';
    }
    return '<nav class="periodos" aria-label="' . e($nombre) . '">' . $r . '</nav>';
}

/** Lo que va debajo de una cifra. */
function debajo(string $x): string
{
    return $x === '' ? '' : '<small>' . e($x) . '</small>';
}

/** De la visita al pago, en un producto. */
function tabla_embudo(string $titulo, string $web, array $contadores): void
{
    $t = desde_que_hay_visitas($contadores, [entrada_de($web)]);
    $x = embudo($web, $t);
    $filas = [['Visitas', array_map(fn($n) => escrita('visitas', $n), $x['visitas']), '']];
    foreach (['registros', 'pagan'] as $m) {
        $filas[] = [MEDIDAS[$m][0], array_map(fn($k) => num($x[$m][$k]) . debajo(empty($x['visitas'][$k]) || !$x[$m][$k] ? '' : tasa($x[$m][$k], $x['visitas'][$k])), array_keys($t)), ''];
    }
    foreach (['registros', 'pagan'] as $m) {
        foreach (APARTE as $como => $_) {
            if (array_filter($x["$m $como"])) {
                $filas[] = [MEDIDAS[$m][0] . ' ' . $como, array_map('num', $x["$m $como"]), 'aparte'];
            }
        }
    }
    tabla($titulo, columnas($t), $filas, '<span class="gris">% de las visitas</span>');
}

/** Desde dónde llegan los que entran, los que se registran y los que pagan. */
function tabla_origenes(array $tramo, ?string $web = null): void
{
    [$t] = desde_que_hay_visitas([$tramo], $web === null ? [] : [entrada_de($web)]);
    $filas = [];
    foreach (origenes($t, $web) as $origen => $n) {
        $filas[] = [e(nombre_origen($origen)), array_map(fn($x) => $x ? num($x) : '–', $n), ''];
    }
    if ($filas) {
        tabla('De dónde llegan', [['Visitas', ''], [MEDIDAS['registros'][0], ''], [MEDIDAS['pagan'][0], '']], $filas, '<span class="gris">' . ($t[0] === $t[1] ? 'hoy' : 'desde el ' . e(dia_corto($t[0]))) . '</span>');
    }
}

/** Las suscripciones de los productos que las tienen: las que hay, las que entran y salen este mes y lo fijo al mes. */
function tabla_suscripciones(array $webs, array $mes, ?callable $enlace = null): void
{
    $filas = [];
    $total = ['activas' => 0, 'se_van' => 0, 'al_mes' => 0, 'altas' => 0, 'bajas' => 0];
    $cifras = fn(array $s) => [num($s['activas']) . debajo($s['se_van'] ? num($s['se_van']) . ($s['se_van'] === 1 ? ' se va' : ' se van') : ''), num($s['altas']), num($s['bajas']), euros($s['al_mes'])];
    foreach ($webs as $k => $w) {
        if ($s = suscripciones_de($k)) {
            foreach (['altas', 'bajas'] as $m) {
                $s[$m] = (int)contar($m, [$mes], [$k])[0];
            }
            $filas[] = [$enlace ? $enlace($k, $w['nombre']) : e($w['nombre']), $cifras($s), ''];
            foreach ($total as $x => $n) {
                $total[$x] = $n + $s[$x];
            }
        }
    }
    if (count($filas) > 1) {
        $filas[] = ['Total', $cifras($total), 'total'];
    }
    if ($filas) {
        $desde = 'desde ' . dia_corto($mes[0]);
        tabla('Suscripciones', [['Activas', 'ahora'], ['Altas', $desde], ['Bajas', $desde], ['Al mes', 'fijo']], $filas);
    }
}

/** Cuántas páginas de cada web tienen Google y Bing, y cuánto ha cambiado en una semana. */
function tabla_paginas(array $webs, ?callable $enlace = null): void
{
    $filas = [];
    $total = ['web' => null, 'google' => null, 'bing' => null];
    foreach ($webs as $k => $w) {
        $x = paginas_de($k, hoy());
        $antes = paginas_de($k, dia_mas(hoy(), '-7 days'));
        if ($x['web'] === null && $x['bing'] === null) {
            continue;
        }
        $cambio = fn(string $d) => $x[$d] === null || $antes[$d] === null || $x[$d] === $antes[$d] ? '' : ($x[$d] > $antes[$d] ? '+' : '−') . num(abs($x[$d] - $antes[$d])) . ' en 7 días';
        $google = match (true) {
            problema_en_google($k) === 'sin_propiedad' => 'sin conectar',
            problema_en_google($k) === 'error' => 'error al leer',
            $x['miradas'] !== null => 'miradas ' . num($x['miradas']),
            $antes['miradas'] !== null => '',
            default => $cambio('google'),
        };
        $n = fn(string $d) => $x[$d] === null ? '–' : num($x[$d]);
        $filas[] = [$enlace ? $enlace($k, $w['nombre']) : e($w['nombre']), [$n('web'), $n('google') . debajo($google), $n('bing') . debajo($cambio('bing'))], ''];
        foreach ($total as $d => $t) {
            $total[$d] = $x[$d] === null ? $t : $t + $x[$d];
        }
    }
    if (count($filas) > 1) {
        $filas[] = ['Total', array_map(fn($t) => $t === null ? '–' : num($t), $total), 'total'];
    }
    if ($filas) {
        tabla('Páginas en Google y Bing', [['En la web', 'sitemap'], ['En Google', ''], ['En Bing', '']], $filas);
    }
}

/** Lo que más buscan en Google los que llegan. $de_cual: con la web de cada búsqueda. */
function tabla_busquedas(array $busquedas, bool $de_cual): void
{
    if ($busquedas) {
        tabla('Lo que más buscan en Google', [['Clics', ''], ['Veces que sales', ''], ['Posición', '']], array_map(fn($x) => [
            e($x['texto']) . ($de_cual ? ' <span class="chapa">' . e(webs()[$x['web']]['nombre']) . '</span>' : ''), [num($x['clics']), num($x['veces']), num($x['posicion'], 1)], '',
        ], $busquedas), '<span class="gris">últimos 28 días</span>');
    }
}

/** El principio de lo que cambia al ponerse al día (panel.js). */
function abrir_panel(): void
{
    echo '<div id="panel" data-viejo="' . (time() - (int)ajuste('al_dia', '0') > 300 ? '1' : '0') . '" data-csrf="' . e(csrf()) . '">';
}

const ESTADOS = ['bien' => 'Funciona', 'mal' => 'No funciona', 'duda' => 'Sin comprobar'];

function chapa(?array $e): string
{
    $k = $e['estado'] ?? 'duda';
    return '<span class="chapa ' . $k . '">' . icono($k) . ' ' . ESTADOS[$k] . '</span>';
}
