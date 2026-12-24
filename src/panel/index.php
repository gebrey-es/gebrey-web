<?php
// El panel: todo el negocio en una página, con lo que va sumado hoy, esta semana, este mes y este año.
declare(strict_types=1);
require __DIR__ . '/vista.php';
require __DIR__ . '/informes.php';

exigir_sesion();
$t = contadores();
[$ano_desde, $hoy] = $t['ano'];
$este = (int)substr($hoy, 0, 4);
$primero = min($este, (int)substr(primer_ingreso() ?? $hoy, 0, 4));
$ano = min($este, max($primero, (int)($_GET['ano'] ?? $este)));
$estados = array_column(filas('SELECT * FROM estado'), null, 'sitio');
$al_dia = (int)ajuste('al_dia', '0');
$cols = columnas($t);
$a_web = fn(string $k, string $n) => !isset(webs()[$k]) ? e($n) : '<a href="' . e(direccion('web.php', ['web' => $k])) . '">' . e($n) . '</a> ' . chapa($estados[$k] ?? null);
$nombres = fn(array $webs) => array_map(fn($w) => $w['nombre'], $webs);

cabecera('Panel');
abrir_panel();
echo '<div class="fila"><h1>Todo el negocio</h1><span class="gris" data-al-dia>' . ($al_dia ? 'Al día ' . e(cuando($al_dia)) : 'Leyendo…') . '</span></div>';
avisos();

$filas = [];
foreach (['ingresos', 'publicidad', 'visitas', 'nuevas', 'vistas', 'cuentas', 'instalaciones'] as $m) {
    $n = array_map(fn($x) => escrita($m, $x), contar($m, $t));
    if ($m === 'instalaciones') {
        $n['ano'] = num(instaladas()) . '<small>en total</small>';
    }
    $filas[] = [$m === 'publicidad' ? 'De publicidad' : MEDIDAS[$m][0], $n, $m === 'ingresos' ? 'grande' : ''];
}
tabla('Resumen', $cols, $filas);
$play = ultimo_dia_play();
echo '<p class="gris fuentes">' . implode('<br>', array_filter([
    leido() ? 'Ingresos, leídos ' . e(cuando(leido())) : 'Ingresos, sin leer',
    anuncios_leidos() ? 'Publicidad, leída ' . e(cuando(anuncios_leidos())) : 'Publicidad, sin leer',
    $play ? 'Google Play, hasta el ' . e(dia_corto($play)) : 'Google Play, sin leer',
])) . '</p>';

$medidas = ['ingresos', 'visitas', 'cuentas', 'instalaciones'];
desglose(MESES_LARGOS[(int)substr($hoy, 5, 2) - 1] . ' por semanas', $medidas, $t['mes'], false);
$tramo = $ano === $este ? $t['ano'] : [inicio($ano), "$ano-12-31"];
echo '<div id="ano" class="grupo">';
if ($primero < $este) {
    echo elegir('Año', array_combine(range($este, $primero), range($este, $primero)), (string)$ano, fn($x) => "./?ano=$x#ano");
}
desglose("$ano por meses y semanas", $medidas, $tramo, true);
echo '<div class="dos">';
grafico_acumulado("Ingresos acumulados en $ano (€)", 'ingresos', $tramo);
grafico_acumulado("Visitas acumuladas en $ano", 'visitas', $tramo);
echo '</div></div><div class="dos">';

tabla('Ingresos por producto', $cols, filas_de('ingresos', por_producto($t)) ?: [['Sin ingresos', ['–', '–', '–', '–'], '']]);
tabla('Publicidad', $cols, [
    ...filas_de('publicidad', repartida('publicidad', $t, 'sitio', objetos('admob:') + objetos('adsense:')), fn($k, $n) => e($n) . ' <span class="chapa">' . (str_starts_with($k, 'admob:') ? 'AdMob' : 'AdSense') . '</span>'),
    ...array_map(fn($m) => [MEDIDAS[$m][0], array_map(fn($x) => escrita($m, $x), contar($m, $t)), 'aparte'], ['impresiones', 'clics']),
]);
tabla('Visitas por web', $cols, filas_de('visitas', repartida('visitas', $t, 'sitio', $nombres(webs_con_visitas())), $a_web));
$con_cuentas = array_filter(webs(), fn($w) => isset($w['totales']));
tabla('Cuentas nuevas', $cols, filas_de('cuentas', repartida('cuentas', $t, 'sitio', $nombres($con_cuentas)), $a_web));

$ta = ['semana' => $t['semana'], 'mes' => $t['mes'], 'total' => ['', $hoy]];
$filas = [];
$en_uso = 0;
foreach (repartida('instalaciones', $ta, 'sitio', objetos('play:')) as $k => [$nombre, $n]) {
    $en_uso += $usan = nivel($k, 'activas', $hoy) ?? 0;
    $filas[] = ['<a href="' . e(direccion('app.php', ['app' => substr($k, 5)])) . '">' . e($nombre) . '</a>', [...array_map(fn($x) => escrita('instalaciones', $x), $n), num($usan)], ''];
}
if ($filas) {
    $filas[] = ['Total', [...array_map(fn($x) => escrita('instalaciones', $x), contar('instalaciones', $ta)), num($en_uso)], 'total'];
    tabla('Instalaciones por app', columnas($ta) + ['uso' => ['En uso', 'ahora']], $filas);
}
foreach ($con_cuentas as $k => $w) {
    if ($ahora = ahora_de($k)) {
        echo '<section class="ficha"><h2>' . e($w['nombre']) . ' ahora</h2><ul class="aparatos">' . implode('', array_map(fn($c) => '<li><span>' . e($c['nombre']) . '</span><b>' . en_su_unidad($c) . '</b></li>', $ahora)) . '</ul></section>';
    }
}
lista("De dónde llegan en $este", repartir('origen', null, $ano_desde, $hoy), 0, fn($n) => $n === '' ? 'Directo' : $n);
echo '<section class="ficha"><h2>Informes</h2><ul class="aparatos">';
foreach (informes() as $i => $x) {
    echo '<li' . ($i >= 10 ? ' hidden' : '') . '><span><a href="' . e(direccion('informe.php', ['de' => $x['id']])) . '">' . e($x['nombre']) . '</a><small>' . e($x['estado']) . '</small></span></li>';
}
echo '</ul>' . (count(informes()) > 10 ? '<button type="button" class="boton suave" data-mas="10">Ver más</button>' : '') . '</section></div></div>';
pie();
