<?php
// Una web (?web=…): sus contadores, su progreso y, en el periodo elegido (?p=…), de dónde llegan y qué miran.
declare(strict_types=1);
require __DIR__ . '/avisos.php';

exigir_sesion();
$web = is_string($_GET['web'] ?? null) && isset(webs()[$_GET['web']]) ? $_GET['web'] : ir('');
$w = webs()[$web];
$t = contadores();
$p = isset($t[$_GET['p'] ?? '']) ? (string)$_GET['p'] : 'mes';
$visitas = isset(webs_con_visitas()[$web]);

cabecera($w['nombre']);
abrir_panel();
arriba($w['nombre'], chapa(filas('SELECT * FROM estado WHERE sitio = ?', [$web])[0] ?? null));
avisos($web);
if (($er = ajuste('totales_error:' . $web)) !== '') {
    echo '<p class="vacio">Cifras: ' . e($er) . '.</p>';
}

$filas = [];
foreach ($visitas ? DE_VISITAS : [] as $m) {
    $filas[] = [MEDIDAS[$m][0], array_map(fn($x) => escrita($m, $x), contar($m, $t, [$web])), ''];
}
$suyas = array_column(filas("SELECT clave, MAX(nombre) nombre, MAX(unidad) unidad FROM cifras WHERE sitio = ? AND " . SON_CIFRAS . " GROUP BY clave ORDER BY clave", [$web]), null, 'clave');
foreach (repartida('cifras', $t, 'clave', array_column($suyas, 'nombre', 'clave'), [$web]) as $k => [$nombre, $n]) {
    $filas[] = [e($nombre), array_map(fn($x) => en_su_unidad(['n' => $x, 'unidad' => $suyas[$k]['unidad']]), $n), ''];
}
tabla('Resumen', columnas($t), $filas);
if ($ahora = ahora_de($web)) {
    echo '<dl class="cifras">' . implode('', array_map(fn($c) => cifra($c['nombre'], en_su_unidad($c), 'ahora'), $ahora)) . '</dl>';
}
$cuentas = suscripciones_de($web) !== null;
if ($cuentas) {
    echo '<div class="dos">';
    tabla_embudo('De la visita al pago', $web, $t);
    tabla_suscripciones([$web => $w], $t['mes']);
    echo '</div>';
}
$medidas = $visitas ? DE_VISITAS : ['cuentas', 'negocios'];
desglose(MESES_LARGOS[(int)substr(hoy(), 5, 2) - 1] . ' por semanas', $medidas, $t['mes'], false, [$web]);
desglose(substr(hoy(), 0, 4) . ' por meses y semanas', $medidas, $t['ano'], true, [$web]);

if ($visitas):
    [$a, $b] = $t[$p];
    $de = fn(string $col) => repartir($col, $web, $a, $b);
    $portada = fn($n) => $n === '/' ? 'Portada' : $n;
    $son = array_sum(array_column($de('movil'), 'n'));
    echo '<div id="listas" class="grupo">' . elegir('Periodo', array_map(fn($c) => $c[0], columnas($t)), $p, fn($k) => direccion('web.php', ['web' => $web, 'p' => $k]) . '#listas') . '<div class="dos">';
    if ($cuentas) {
        tabla_origenes($t[$p], $web);
    } else {
        lista('De dónde llegan', $de('origen'), $son, 'nombre_origen');
    }
    lista('Por dónde entran', $de('entrada'), $son, $portada);
    lista('Páginas más vistas', paginas_vistas($web, $a, $b), 0, $portada);
    lista('Enlaces que pulsan', salidas($web, $a, $b));
    lista('Aparato', $de('movil'), $son, fn($n) => $n ? 'Móvil' : 'Ordenador');
    echo '</div>' . ($son ? '' : '<p class="vacio">Sin visitas en este periodo.</p>') . '</div>';
elseif ($cuentas):
    tabla_origenes($t['ano'], $web);
endif;

if (isset($w['buscador'])) {
    $busca = array_keys(sitios_de('busca:', $web));
    echo '<div class="dos">';
    tabla_paginas([$web => $w]);
    lista('Las que no están en Google', motivos($web), clase: 'largas');
    if (objetos($busca[0])) {
        tabla('Búsquedas de Google', columnas($t), [
            ...array_map(fn($m) => [MEDIDAS[$m][0], array_map(fn($x) => escrita($m, $x), contar($m, $t, $busca)), ''], ['clics_google', 'veces']),
            [MEDIDAS['posiciones'][0], posicion($t, $busca), ''],
        ]);
    }
    tabla_busquedas(mas_buscado($web), false);
    echo '</div>';
}

$caidas = filas('SELECT * FROM caidas WHERE sitio = ? ORDER BY id DESC LIMIT 60', [$web]);
if ($caidas): ?>
<section class="ficha"><h2>Caídas</h2><ul class="aparatos"><?php foreach ($caidas as $i => $c): ?><li<?= $i >= 10 ? ' hidden' : '' ?>><span><b><?= e(mb_strtoupper(mb_substr(cuando((int)$c['desde']), 0, 1)) . mb_substr(cuando((int)$c['desde']), 1)) ?></b><small><?= e($c['detalle']) ?></small></span><span><?= $c['hasta'] ? 'Unos ' . e(duracion($c['hasta'] - $c['desde'])) : 'Sigue' ?></span></li><?php endforeach; ?></ul><?= count($caidas) > 10 ? '<button type="button" class="boton suave" data-mas="10">Ver más</button>' : '' ?></section>
<?php endif; ?>
<p class="fila izq"><a class="boton suave" href="<?= e($w['url']) . (isset($w['casa']) ? '?visto=no' : '') ?>" target="_blank" rel="noopener">Abrir la web <?= icono('fuera') ?></a><?php if (isset($w['panel'])): ?> <a class="boton suave" href="<?= e($w['panel']) ?>" target="_blank" rel="noopener">Su panel <?= icono('fuera') ?></a><?php endif; ?><?php if (isset($w['consola'])): ?> <a class="boton suave" href="https://search.google.com/search-console?resource_id=<?= e(rawurlencode($w['consola'])) ?>" target="_blank" rel="noopener">Search Console <?= icono('fuera') ?></a><?php endif; ?></p>
</div>
<?php pie();
