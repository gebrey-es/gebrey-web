<?php
// Lo que ganan los anuncios: AdMob en las apps y AdSense en las webs, en el periodo elegido.
declare(strict_types=1);
require __DIR__ . '/vista.php';
require __DIR__ . '/estadisticas.php';

exigir_sesion();
$p = isset(PERIODOS_APPS[$_GET['p'] ?? '']) ? (string)$_GET['p'] : '30';
$leido = leida('admob', 'adsense');
$fin = $leido ? date('Y-m-d', $leido) : hoy();
cabecera('Publicidad');
abrir_panel();
arriba('publicidad.php', 'Publicidad', $leido ? '<span class="gris" data-al-dia>Leído ' . e(cuando($leido)) . '</span>' : '', $p, [], PERIODOS_APPS);

/** Las sumas de AdMob y AdSense juntas y lo ganado con cada uno. */
function anuncios(string $a, string $b): array
{
    $r = ['ganado' => 0, 'impresiones' => 0, 'clics' => 0, 'peticiones' => 0];
    foreach (['admob', 'adsense'] as $f) {
        $x = sumas("$f:%", $a, $b);
        $r[$f] = $x['micros'] ?? 0;
        $r['ganado'] += $r[$f];
        foreach (['impresiones', 'clics', 'peticiones'] as $k) {
            $r[$k] += $x[$k] ?? 0;
        }
    }
    return $r;
}

if (!$leido):
    echo '<p class="vacio">Todavía sin datos de AdMob ni de AdSense.</p>';
else:
    [$a, $b] = tramo($p, false, $fin);
    [$aa, $ab] = tramo($p, true, $fin);
    $x = anuncios($a, $b);
    $primero = min(primer_dato('admob:%') ?? '9', primer_dato('adsense:%') ?? '9');
    $y = $primero <= $aa ? anuncios($aa, $ab) : null;
    $dif = fn(string $k) => $y === null ? null : $x[$k] - $y[$k];
    echo '<dl class="cifras">',
        cifra('Ganado', dinero($x['ganado']), $dif('ganado'), '', 'dinero'),
        cifra('AdMob', dinero($x['admob']), $dif('admob'), '', 'dinero'),
        cifra('AdSense', dinero($x['adsense']), $dif('adsense'), '', 'dinero'),
        cifra('Impresiones', num($x['impresiones']), $dif('impresiones')),
        cifra('Clics', num($x['clics']), $dif('clics')),
        cifra('Por mil impresiones', dinero($x['impresiones'] ? (int)round(1000 * $x['ganado'] / $x['impresiones']) : 0)),
        '</dl>';
    grafico(serie($p, 'anuncios', $fin), por('Euros', $p), ['adsense' => ['v', 'AdSense'], 'admob' => ['p', 'AdMob']], ['Ganado' => 'ganado', 'AdMob' => 'admob', 'AdSense' => 'adsense'], true);

    $tarjetas = [];
    foreach (['admob:' => 'AdMob', 'adsense:' => 'AdSense'] as $f => $red) {
        foreach (objetos($f) as $s => $nombre) {
            $m = sumas($s, $a, $b) + ['micros' => 0, 'impresiones' => 0, 'clics' => 0, 'peticiones' => 0];
            $tarjetas[] = [$nombre, $red, $m];
        }
    }
    usort($tarjetas, fn($u, $v) => [$v[2]['micros'], $v[2]['impresiones']] <=> [$u[2]['micros'], $u[2]['impresiones']]);
    ?>
<section class="webs" aria-label="Cada app y cada web">
<?php foreach ($tarjetas as [$nombre, $red, $m]): ?>
  <div class="web">
    <span class="fila"><b><?= e($nombre) ?></b><span class="chapa"><?= e($red) ?></span></span>
    <span class="datos"><span><b><?= e(dinero($m['micros'])) ?></b></span><span><?= implode('</span><span>', [de($m['impresiones'], 'Impresiones'), de($m['clics'], 'Clics'), de($m['peticiones'], 'Peticiones')]) ?></span></span>
  </div>
<?php endforeach; ?>
</section>
<?php endif;
echo '</div>';
pie();
