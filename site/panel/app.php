<?php
// Una app en Google Play (?app=…): sus contadores, su progreso y, desde el principio, de dónde llegan.
declare(strict_types=1);
require __DIR__ . '/vista.php';

exigir_sesion();
$apps = objetos('play:');
$app = is_string($_GET['app'] ?? null) && isset($apps['play:' . $_GET['app']]) ? $_GET['app'] : ir('');
$sitio = "play:$app";
$nombre = $apps[$sitio];
$hoy = hoy();
$t = contadores();
$ta = ['semana' => $t['semana'], 'mes' => $t['mes'], 'ano' => $t['ano'], 'total' => ['', $hoy]];
$admob = array_keys(objetos('admob:'), $nombre, true); // en AdMob se llama igual que en Google Play
$fin = valor("SELECT MAX(dia) FROM cifras WHERE sitio = ? AND clave = 'activas'", [$sitio]);

cabecera($nombre);
abrir_panel();
arriba($nombre, $fin ? '<span class="gris" data-al-dia>Datos hasta el ' . e(dia_corto($fin)) . '</span>' : '');
$todo = sumas($sitio, '', $hoy);
$nota = nivel($sitio, 'nota', $hoy);
$resenas = $todo['resenas'] ?? 0;
echo '<dl class="cifras">', cifra('Instalaciones', num(instaladas([$sitio])), 'desde el inicio'), cifra('En uso', num(nivel($sitio, 'activas', $hoy) ?? 0), 'ahora'),
    $nota ? cifra('Valoración', num($nota / 100, 1), $resenas ? num($resenas) . ' ' . detras($resenas, 'Reseñas') : 'de 5') : '', '</dl>';

$filas = [];
foreach ([...DE_PLAY, 'publicidad'] as $m) {
    if ($m !== 'publicidad' || $admob) {
        $filas[] = [MEDIDAS[$m][0], array_map(fn($x) => escrita($m, $x), contar($m, $ta, $m === 'publicidad' ? $admob : [$sitio])), ''];
    }
}
tabla('Resumen', columnas($ta), $filas);
desglose(substr($hoy, 0, 4) . ' por meses y semanas', ['instalaciones', 'desinstalaciones', 'fichas'], $t['ano'], true, [$sitio]);
echo '<div class="dos">';
lista('Países', detalle($todo, 'pais:', PAISES, $todo['instalaciones'] ?? 0), $todo['instalaciones'] ?? 0);
lista('Cómo llegan a la ficha', detalle($todo, 'origen:', ORIGENES, $todo['visitas'] ?? 0), $todo['visitas'] ?? 0);
echo '</div><p class="fila izq"><a class="boton suave" href="https://play.google.com/store/apps/details?id=' . e(rawurlencode($app)) . '" target="_blank" rel="noopener">Ver en Google Play ' . icono('fuera') . '</a></p></div>';
pie();
