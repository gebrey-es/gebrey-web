<?php
// El panel: todas las webs juntas o una sola (?web=…), en el periodo elegido (?p=…).
declare(strict_types=1);
require __DIR__ . '/vista.php';

exigir_sesion();
$p = isset(PERIODOS[$_GET['p'] ?? '']) ? (string)$_GET['p'] : '7';
$web = is_string($_GET['web'] ?? null) && isset(webs()[$_GET['web']]) ? $_GET['web'] : null;
[$a, $b] = tramo($p);
[$aa, $ab] = tramo($p, true);
$enlace = fn(array $x) => './?' . http_build_query(array_filter([...['web' => $web, 'p' => $p], ...$x]));
$estados = array_column(filas('SELECT * FROM estado'), null, 'sitio');
$mide = fn(string $k) => (webs()[$k]['visitas'] ?? true) !== false;

/** Las cuentas del periodo con lo que cambian frente al anterior, si entonces ya se medía. Hoy, a medias, no se compara. */
function con_antes(?string $sitio, string $a, string $b, string $aa, string $ab): array
{
    $x = personas_entre($sitio, $a, $b);
    $primero = primer_dia($sitio);
    $y = $a !== $b && $primero !== null && $primero <= $aa ? personas_entre($sitio, $aa, $ab) : null;
    return [$x, fn(string $k) => $y === null ? null : $x[$k] - $y[$k]];
}

$al_dia = (int)ajuste('al_dia', '0');
cabecera($web ? webs()[$web]['nombre'] : 'Webs');
?>
<div id="panel" data-viejo="<?= time() - $al_dia > 300 ? '1' : '0' ?>" data-csrf="<?= e(csrf()) ?>">
<?php if ($web): $w = webs()[$web]; ?>
<div class="fila"><h1><a class="redondo" href="<?= e($enlace(['web' => null])) ?>" aria-label="Volver"><?= icono('atras') ?></a> <?= e($w['nombre']) ?></h1><?= chapa($estados[$web] ?? null) ?></div>
<?php else: ?>
<div class="fila"><h1>Todas las webs</h1><span class="gris" data-al-dia><?= $al_dia ? 'Al día ' . e(cuando($al_dia)) : 'Leyendo…' ?></span></div>
<?php endif; ?>
<nav class="periodos" aria-label="Periodo"><?php foreach (PERIODOS as $k => [$n]): ?><a href="<?= e($enlace(['p' => (string)$k])) ?>"<?= (string)$k === $p ? ' aria-current="true"' : '' ?>><?= e($n) ?></a><?php endforeach; ?></nav>
<?php
$malas = array_filter($estados, fn($x) => $x['estado'] === 'mal' && isset(webs()[$x['sitio']]) && ($web === null || $web === $x['sitio']));
foreach ($malas as $k => $x):
    $desde = (int)valor('SELECT desde FROM caidas WHERE sitio = ? AND hasta IS NULL', [$k]);
    ?><p class="error" role="alert"><?= icono('mal') ?> <span><b><?= e(webs()[$k]['nombre']) ?></b> no funciona<?= $desde ? ' desde ' . e(cuando($desde)) : '' ?>. <?= e($x['detalle']) ?>.</span></p><?php
endforeach;

if ($web === null || $mide($web)):
    [$x, $dif] = con_antes($web, $a, $b, $aa, $ab);
    ?><dl class="cifras">
    <?= cifra('Personas', num($x['personas']), $dif('personas')) ?>
    <?= cifra('Vuelven', num($x['vuelven']), $dif('vuelven'), parte($x['vuelven'], $x['personas'])) ?>
    <?= cifra('Primera vez', num($x['primera']), $dif('primera')) ?>
    <?= cifra('Páginas vistas', num($x['vistas']), $dif('vistas'), $x['personas'] ? num($x['vistas'] / $x['personas'], 1) . ' por persona' : '') ?>
    </dl><?php
    if ($p !== 'hoy') {
        grafico(serie($web, $p), $p === '365' ? 'Personas por mes' : ($p === '90' ? 'Personas por semana' : 'Personas por día'));
    }
    if (!$x['personas']) {
        echo '<p class="vacio">Sin visitas en este periodo.</p>';
    }
endif;

if ($web === null): ?>
<section class="webs" aria-label="Cada web">
<?php foreach (webs() as $k => $w):
    $mia = $mide($k) ? personas_entre($k, $a, $b) : null; ?>
  <a class="web" href="<?= e($enlace(['web' => $k])) ?>">
    <span class="fila"><b><?= e($w['nombre']) ?></b><?= chapa($estados[$k] ?? null) ?></span>
    <span class="datos"><?php
    $datos = $mia ? [de($mia['personas'], 'personas'), de($mia['vuelven'], 'vuelven'), de($mia['vistas'], 'páginas')] : [];
    foreach (cifras($k, $a, $b) as $c) {
        if ($c['unidad'] === '') {
            $datos[] = de((int)$c['n'], $c['nombre']);
        }
    }
    foreach ($datos ? [] : array_slice(ahora_de($k), 0, 3) as $c) {
        $datos[] = '<b>' . en_su_unidad($c) . '</b> ' . e($c['nombre']);
    }
    echo '<span>' . implode('</span><span>', $datos) . '</span>';
    ?></span>
  </a>
<?php endforeach; ?>
</section>
<div class="dos">
<?php
    lista('De dónde llegan', repartir('origen', null, $a, $b), $x['personas'], fn($n) => $n === '' ? 'Directo' : $n);
    lista('Ingresos por producto', ingresos($a, $b), 0, null, 'euros');
?>
</div>
<?php else: $w = webs()[$web];
    $cs = cifras($web, $a, $b);
    $ahora = ahora_de($web);
    if ($cs || $ahora) {
        echo '<dl class="cifras">';
        foreach ($cs as $c) {
            echo cifra($c['nombre'], en_su_unidad($c));
        }
        foreach ($ahora as $c) {
            echo cifra($c['nombre'], en_su_unidad($c), null, 'ahora');
        }
        echo '</dl>';
    }
    if (($er = ajuste('totales_error:' . $web)) !== '') {
        echo '<p class="vacio">Cifras: ' . e($er) . '.</p>';
    }
    if ($mide($web)): ?>
<div class="dos">
<?php
    lista('De dónde llegan', repartir('origen', $web, $a, $b), $x['personas'], fn($n) => $n === '' ? 'Directo' : $n);
    lista('Por dónde entran', repartir('entrada', $web, $a, $b), $x['personas'], fn($n) => $n === '/' ? 'Portada' : $n);
    lista('Páginas más vistas', paginas_vistas($web, $a, $b), 0, fn($n) => $n === '/' ? 'Portada' : $n);
    lista('Enlaces que pulsan', salidas($web, $a, $b));
    if ($x['personas']) {
        lista('Aparato', [['nombre' => 'Móvil', 'n' => $x['movil']], ['nombre' => 'Ordenador', 'n' => $x['personas'] - $x['movil']]], $x['personas']);
    }
?>
</div>
<?php endif;
    $caidas = filas('SELECT * FROM caidas WHERE sitio = ? ORDER BY id DESC LIMIT 60', [$web]);
    if ($caidas): ?>
<section class="ficha"><h2>Caídas</h2><ul class="aparatos"><?php foreach ($caidas as $i => $c): ?><li<?= $i >= 10 ? ' hidden' : '' ?>><span><b><?= e(mb_strtoupper(mb_substr(cuando((int)$c['desde']), 0, 1)) . mb_substr(cuando((int)$c['desde']), 1)) ?></b><small><?= e($c['detalle']) ?></small></span><span><?= $c['hasta'] ? 'Unos ' . e(duracion($c['hasta'] - $c['desde'])) : 'Sigue' ?></span></li><?php endforeach; ?></ul><?= count($caidas) > 10 ? '<button type="button" class="boton suave" data-mas="10">Ver más</button>' : '' ?></section>
<?php endif; ?>
<p class="fila izq"><a class="boton suave" href="<?= e($w['url']) . (isset($w['casa']) ? '?visto=no' : '') ?>" target="_blank" rel="noopener">Abrir la web <?= icono('fuera') ?></a><?php if (isset($w['panel'])): ?> <a class="boton suave" href="<?= e($w['panel']) ?>" target="_blank" rel="noopener">Su panel <?= icono('fuera') ?></a><?php endif; ?></p>
<?php endif; ?>
</div>
<?php pie();
