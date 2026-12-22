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

/** Personas por día (o semana, o mes): las que vuelven abajo y las de primera vez encima. */
function grafico(array $serie, string $titulo): void
{
    $max = max(array_map(fn($x) => $x['vuelven'] + $x['primera'], $serie) ?: [0]);
    if ($max === 0) {
        return;
    }
    $paso = 10 ** floor(log10($max));
    $paso = $max / $paso > 5 ? $paso * 2 : ($max / $paso > 2 ? $paso : $paso / 2);
    $paso = max(1, $paso);
    $techo = (int)(ceil($max / $paso) * $paso);
    $cada = (int)ceil(count($serie) / 7);
    $ultimo = count($serie) - 1;
    echo '<section class="ficha"><div class="fila"><h2>' . e($titulo) . '</h2><ul class="leyenda"><li class="v">Vuelven</li><li class="p">Primera vez</li></ul></div><div class="grafico"><div class="rejilla" aria-hidden="true">';
    for ($y = 0; $y <= $techo; $y += $paso) {
        echo '<span style="bottom:' . round(100 * $y / $techo, 2) . '%"><i>' . num($y) . '</i></span>';
    }
    echo '</div><div class="columnas">';
    foreach ($serie as $i => $x) {
        $n = $x['vuelven'] + $x['primera'];
        $pista = json_encode([$x['largo'], num($n) . ($n === 1 ? ' persona' : ' personas'), num($x['vuelven']) . ' vuelven', num($x['primera']) . ' por primera vez', num($x['vistas']) . ' páginas'], JSON_UNESCAPED_UNICODE);
        echo '<div class="columna" tabindex="0" data-pista="' . e($pista) . '" aria-label="' . e($x['largo'] . ': ' . num($n) . ' personas, ' . num($x['vuelven']) . ' vuelven') . '"><span class="pila">'
            . ($x['primera'] ? '<i class="p" style="height:' . round(100 * $x['primera'] / $techo, 2) . '%"></i>' : '') . ($x['vuelven'] ? '<i class="v" style="height:' . round(100 * $x['vuelven'] / $techo, 2) . '%"></i>' : '')
            . '</span><span class="eje">' . (($ultimo - $i) % $cada === 0 ? e($x['corto']) : '') . '</span></div>';
    }
    echo '</div></div><details><summary>Ver en tabla</summary><div class="tabla"><table><thead><tr><th></th><th>Personas</th><th>Vuelven</th><th>Primera vez</th><th>Páginas</th></tr></thead><tbody>';
    foreach (array_reverse($serie) as $i => $x) {
        echo '<tr' . ($i >= 10 ? ' hidden' : '') . '><th scope="row">' . e($x['largo']) . '</th><td>' . num($x['vuelven'] + $x['primera']) . '</td><td>' . num($x['vuelven']) . '</td><td>' . num($x['primera']) . '</td><td>' . num($x['vistas']) . '</td></tr>';
    }
    echo '</tbody></table></div>' . (count($serie) > 10 ? '<button type="button" class="boton suave" data-mas="10">Ver más</button>' : '') . '</details></section>';
}

/** Una cifra grande con lo que cambia frente al periodo anterior (si había datos). */
function cifra(string $nombre, string $valor, ?int $dif = null, string $junto = ''): string
{
    $d = $dif === null ? '' : '<span class="dif ' . ($dif > 0 ? 'sube' : ($dif < 0 ? 'baja' : '')) . '">' . ($dif > 0 ? '▲ ' . num($dif) : ($dif < 0 ? '▼ ' . num(-$dif) : 'Igual')) . '</span>';
    return '<div class="cifra"><dt>' . e($nombre) . '</dt><dd>' . $valor . ($junto !== '' ? ' <small>' . e($junto) . '</small>' : '') . '</dd>' . $d . '</div>';
}

const ESTADOS = ['bien' => 'Funciona', 'mal' => 'No funciona', 'duda' => 'Sin comprobar'];

function chapa(?array $e): string
{
    $k = $e['estado'] ?? 'duda';
    return '<span class="chapa ' . $k . '">' . icono($k) . ' ' . ESTADOS[$k] . '</span>';
}
