<?php
// Las apps en Google Play: todas o una sola (?app=…), en el periodo elegido, que acaba el último día con datos.
declare(strict_types=1);
require __DIR__ . '/vista.php';
require __DIR__ . '/estadisticas.php';

exigir_sesion();
$p = isset(PERIODOS_APPS[$_GET['p'] ?? '']) ? (string)$_GET['p'] : '7';
$apps = objetos('play:');
$app = is_string($_GET['app'] ?? null) && isset($apps['play:' . $_GET['app']]) ? $_GET['app'] : null;
$fin = ultimo_dia_play();
cabecera($app ? $apps["play:$app"] : 'Apps');
abrir_panel();
arriba('apps.php', $app ? $apps["play:$app"] : 'Apps en Google Play', $fin ? '<span class="gris" data-al-dia>Datos hasta el ' . e(dia_corto($fin)) . '</span>' : '', $p, ['app' => $app], PERIODOS_APPS);

if (!$fin):
    echo '<p class="vacio">Todavía sin datos de Google Play.</p>';
else:
    [$a, $b] = tramo($p, false, $fin);
    [$aa, $ab] = tramo($p, true, $fin);
    $sitio = $app ? "play:$app" : 'play:%';
    $x = sumas($sitio, $a, $b);
    $y = (string)primer_dato($sitio) <= $aa ? sumas($sitio, $aa, $ab) : null;
    $n = fn(string $k) => $x[$k] ?? 0;
    $dif = fn(string $k) => $y === null ? null : $n($k) - ($y[$k] ?? 0);
    $tienen = nivel($sitio, 'activas', $b) ?? 0;
    $tenian = nivel($sitio, 'activas', dia_mas($a, '-1 day'));
    $ganado = 0;
    foreach ($app ? [$apps[$sitio]] : $apps as $nombre) {
        $ganado += anuncios_de($nombre, $a, $b);
    }
    echo '<dl class="cifras">',
        cifra('Instalaciones', num($n('instalaciones')), $dif('instalaciones')),
        cifra('Dispositivos activos', num($tienen), $tenian === null ? null : $tienen - $tenian),
        cifra('Visitas a la ficha', num($n('visitas')), $dif('visitas'), $n('visitas') ? parte($n('convencidas'), $n('visitas')) . ' la instala' : ''),
        cifra('Desinstalaciones', num($n('desinstalaciones')));
    if ($app && ($nota = nivel($sitio, 'nota', $b))) {
        $resenas = sumas($sitio, '2000-01-01', $b)['resenas'] ?? 0;
        echo cifra('Valoración', num($nota / 100, 1), null, $resenas ? num($resenas) . ' ' . detras($resenas, 'Reseñas') : 'de 5');
    }
    if ($app || $n('fallos') || $n('bloqueos')) {
        echo cifra('Fallos', num($n('fallos') + $n('bloqueos')));
    }
    echo cifra('Anuncios', dinero($ganado)), '</dl>';

    $serie = serie($p, fn($a, $b) => sumas($sitio, $a, $b) + ['instalaciones' => 0, 'desinstalaciones' => 0, 'visitas' => 0] + ['tienen' => nivel($sitio, 'activas', $b) ?? 0], $fin);
    echo '<div class="dos">';
    grafico($serie, por('Instalaciones', $p), ['instalaciones' => ['p', 'Instalaciones']], ['Instalaciones' => 'instalaciones', 'Desinstalaciones' => 'desinstalaciones', 'Visitas a la ficha' => 'visitas']);
    grafico($serie, 'Dispositivos activos', ['tienen' => ['p', 'Dispositivos activos']], ['Dispositivos activos' => 'tienen']);
    if ($app) {
        lista('Países', detalle($x, 'pais:', PAISES, $n('instalaciones')), $n('instalaciones'));
        lista('Cómo llegan a la ficha', detalle($x, 'origen:', ORIGENES, $n('visitas')), $n('visitas'));
    }
    echo '</div>';

    if ($app): ?>
<p class="fila izq"><a class="boton suave" href="https://play.google.com/store/apps/details?id=<?= e(rawurlencode($app)) ?>" target="_blank" rel="noopener">Ver en Google Play <?= icono('fuera') ?></a></p>
<?php else:
        $tarjetas = [];
        foreach ($apps as $s => $nombre) {
            $m = sumas($s, $a, $b);
            $tarjetas[] = [$s, $nombre, nivel($s, 'activas', $b) ?? 0, $m, nivel($s, 'nota', $b)];
        }
        usort($tarjetas, fn($u, $v) => $v[2] <=> $u[2]); ?>
<section class="webs" aria-label="Cada app">
<?php foreach ($tarjetas as [$s, $nombre, $la_tienen, $m, $nota]):
            $datos = [de($m['instalaciones'] ?? 0, 'Instalaciones'), de($la_tienen, 'Dispositivos'), de($m['visitas'] ?? 0, 'Visitas a la ficha')];
            if ($g = anuncios_de($nombre, $a, $b)) {
                $datos[] = '<b>' . e(dinero($g)) . '</b> en anuncios';
            } ?>
  <a class="web" href="<?= e(direccion('apps.php', ['app' => substr($s, 5), 'p' => $p])) ?>">
    <span class="fila"><b><?= e($nombre) ?></b><?= $nota ? '<span class="chapa">★ ' . num($nota / 100, 1) . '</span>' : '' ?></span>
    <span class="datos"><span><?= implode('</span><span>', $datos) ?></span></span>
  </a>
<?php endforeach; ?>
</section>
<?php endif;
endif;
echo '</div>';
pie();
