<?php
// Lo común de las páginas del panel: cabecera, listas y gráfico.
declare(strict_types=1);
require_once __DIR__ . '/cuentas.php';

const ICONOS = [
    'ajustes' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3.1 14H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 10 3.1V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.1a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
    'bien' => '<circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.7 2.7L16 9.8"/>',
    'mal' => '<path d="M12 3 2.5 20h19L12 3z"/><path d="M12 10v4.5M12 17.4v.1"/>',
    'duda' => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9.4a2.5 2.5 0 1 1 3.4 2.4c-.6.3-1 .8-1 1.5v.4M12 16.6v.1"/>',
    'huella' => '<path d="M4 13v-2a8 8 0 0 1 16 0v2M7 15v-4a5 5 0 0 1 10 0v3c0 1.9-.3 3.7-.8 5.4M10 20c.7-1.5 1-3.2 1-5v-4a1 1 0 0 1 2 0v4c0 2.3-.5 4.5-1.4 6.5M6.8 19c.2-.7.2-1.3.2-2"/>',
    'fuera' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
    'atras' => '<path d="M15 5l-7 7 7 7"/>',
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

/** Una lista con barras, de diez en diez. $de: el total del que son parte (pone el porcentaje). */
function lista(string $titulo, array $filas, int $de = 0, ?callable $nombre = null, ?callable $cifra = null): void
{
    if (!$filas) {
        return;
    }
    $max = max(1, ...array_map(fn($f) => abs((int)$f['n']), $filas));
    echo '<section class="ficha"><h2>' . e($titulo) . '</h2><ol class="barras">';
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

/** Una cifra grande con lo que cambia frente al periodo anterior (si había datos). */
function cifra(string $nombre, string $valor, ?int $dif = null, string $junto = '', string $como = 'num'): string
{
    $d = $dif === null ? '' : '<span class="dif ' . ($dif > 0 ? 'sube' : ($dif < 0 ? 'baja' : '')) . '">' . ($dif === 0 ? 'Igual' : ($dif > 0 ? '▲ ' : '▼ ') . e($como(abs($dif)))) . '</span>';
    return '<div class="cifra"><dt>' . e($nombre) . '</dt><dd>' . e($valor) . ($junto !== '' ? ' <small>' . e($junto) . '</small>' : '') . '</dd>' . $d . '</div>';
}

const PESTANAS = ['./' => 'Webs', 'apps.php' => 'Apps', 'publicidad.php' => 'Publicidad'];

/** Una dirección del panel, sin lo que va vacío. */
function direccion(string $pagina, array $datos): string
{
    return $pagina . '?' . http_build_query(array_filter($datos, fn($x) => $x !== null && $x !== ''));
}

/** Lo de arriba de cada pantalla: las pestañas, el título y los periodos. $de: la app o la web que se ve, si es una. */
function arriba(string $pestana, string $titulo, string $lado, string $p, array $de = [], array $periodos = PERIODOS): void
{
    echo '<nav class="pestanas" aria-label="Panel">';
    foreach (PESTANAS as $pagina => $n) {
        echo '<a href="' . e(direccion($pagina, ['p' => $p])) . '"' . ($pagina === $pestana ? ' aria-current="page"' : '') . '>' . e($n) . '</a>';
    }
    echo '</nav><div class="fila"><h1>' . (array_filter($de) ? '<a class="redondo" href="' . e(direccion($pestana, ['p' => $p])) . '" aria-label="Volver">' . icono('atras') . '</a> ' : '') . e($titulo) . '</h1>' . $lado . '</div>';
    echo '<nav class="periodos" aria-label="Periodo">';
    foreach ($periodos as $k => [$n]) {
        echo '<a href="' . e(direccion($pestana, $de + ['p' => $k])) . '"' . ((string)$k === $p ? ' aria-current="true"' : '') . '>' . e($n) . '</a>';
    }
    echo '</nav>';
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
