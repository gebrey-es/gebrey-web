<?php
// Los contadores del negocio: lo que va sumado hoy, esta semana (desde el lunes), este mes y este año, y su progreso por
// semanas y por meses. Se ponen a cero cada 1 de enero, menos las instalaciones, que se suman desde el principio.
declare(strict_types=1);
require_once __DIR__ . '/estadisticas.php';

const SON_ANUNCIOS = "clave = 'micros' AND (sitio LIKE 'admob:%' OR sitio LIKE 'adsense:%')";
/** Lo cobrado viene en céntimos y lo de los anuncios, en millonésimas de euro: se suma todo en millonésimas. */
const EN_MICROS = "valor * (CASE WHEN clave = 'micros' THEN 1 ELSE 10000 END)";
/** Las cifras sueltas que da cada web, sin las que tienen su propio sitio en el panel. */
const SON_CIFRAS = "clave NOT LIKE '%:%' AND clave NOT IN ('altas', 'bajas')";
const SON_INGRESOS = "(clave LIKE 'ingresos:%' OR (" . SON_ANUNCIOS . '))';

/** Lo que se cuenta: [nombre, tabla, lo que se suma, de qué filas, cómo se escribe]. Una visita es una persona en un día. */
const MEDIDAS = [
    'ingresos' => ['Ingresos', 'cifras', EN_MICROS, SON_INGRESOS, 'dinero'],
    'publicidad' => ['Publicidad', 'cifras', 'valor', SON_ANUNCIOS, 'dinero'],
    'impresiones' => ['Anuncios vistos', 'cifras', 'valor', "clave = 'impresiones'", 'num'],
    'clics' => ['Clics en anuncios', 'cifras', 'valor', "clave = 'clics'", 'num'],
    'visitas' => ['Visitas', 'personas', 'n', '1', 'num'],
    'nuevas' => ['Personas nuevas', 'personas', 'n', 'anterior IS NULL', 'num'],
    'vuelven' => ['Vuelven', 'personas', 'n', 'anterior IS NOT NULL', 'num'],
    'vistas' => ['Páginas vistas', 'paginas', 'vistas', '1', 'num'],
    'cuentas' => ['Cuentas nuevas', 'cifras', 'valor', "clave = 'cuentas_nuevas'", 'num'],
    'negocios' => ['Negocios nuevos', 'cifras', 'valor', "clave = 'negocios_nuevos'", 'num'],
    'registros' => ['Se registran', 'cifras', 'valor', "clave LIKE 'registro:%'", 'num'],
    'pagan' => ['Pagan', 'cifras', 'valor', "clave LIKE 'pago:%'", 'num'],
    'altas' => ['Suscripciones nuevas', 'cifras', 'valor', "clave = 'altas'", 'num'],
    'bajas' => ['Bajas', 'cifras', 'valor', "clave = 'bajas'", 'num'],
    'cifras' => ['', 'cifras', 'valor', SON_CIFRAS, 'num'],
    'clics_google' => ['Clics', 'cifras', 'valor', "clave = 'clics_busqueda'", 'num'],
    'veces' => ['Veces que sales', 'cifras', 'valor', "clave = 'veces'", 'num'],
    'posiciones' => ['Posición media', 'cifras', 'valor', "clave = 'posiciones'", 'num'],
    'instalaciones' => ['Instalaciones', 'cifras', 'valor', "clave = 'instalaciones'", 'num'],
    'desinstalaciones' => ['Desinstalaciones', 'cifras', 'valor', "clave = 'desinstalaciones'", 'num'],
    'fichas' => ['Visitas a la ficha', 'cifras', 'valor', "clave = 'visitas'", 'num'],
    'fallos' => ['Fallos', 'cifras', 'valor', "clave IN ('fallos', 'bloqueos')", 'num'],
];
const DE_PLAY = ['instalaciones', 'desinstalaciones', 'fichas', 'fallos'];
const DE_VISITAS = ['visitas', 'nuevas', 'vuelven', 'vistas'];
const DE_BUSQUEDAS = ['clics_google', 'veces', 'posiciones'];

/** El primer día en que se ingresó al menos un céntimo. */
function primer_ingreso(): ?string
{
    return valor('SELECT dia FROM cifras WHERE ' . SON_INGRESOS . ' GROUP BY dia HAVING SUM(' . EN_MICROS . ') >= 10000 ORDER BY dia LIMIT 1');
}

/** Desde qué día se cuenta un año: el 1 de enero o, el primero, el día del primer ingreso. */
function inicio(int $ano): string
{
    $primero = primer_ingreso() ?? '';
    return substr($primero, 0, 4) === (string)$ano ? $primero : "$ano-01-01";
}

/** Los cuatro contadores, [clave => [desde, hoy]]. Ninguno pasa del 1 de enero: ese día vuelven todos a cero. */
function contadores(): array
{
    $hoy = hoy();
    $ano = inicio((int)substr($hoy, 0, 4));
    return ['hoy' => [$hoy, $hoy], 'semana' => [max($ano, lunes($hoy)), $hoy], 'mes' => [max($ano, substr($hoy, 0, 8) . '01'), $hoy], 'ano' => [$ano, $hoy]];
}

function lunes(string $dia): string
{
    return dia_mas($dia, '-' . (date('N', strtotime($dia)) - 1) . ' days');
}

/** Las semanas, de lunes a domingo, que hay entre dos días: la primera y la última, solo con los suyos. */
function semanas(string $a, string $b): array
{
    $r = [];
    for ($d = $a; $d <= $b; $d = dia_mas(end($r)[1], '+1 day')) {
        $r[] = [$d, min($b, dia_mas(lunes($d), '+6 days'))];
    }
    return $r;
}

function meses(string $a, string $b): array
{
    $r = [];
    for ($d = $a; $d <= $b; $d = dia_mas(end($r)[1], '+1 day')) {
        $r[] = [$d, min($b, date('Y-m-t', strtotime($d)))];
    }
    return $r;
}

/** «7–13 dic», «28 nov–4 dic» o «31 dic». */
function dias_de(string $a, string $b): string
{
    return $a === $b ? dia_corto($a) : (substr($a, 0, 7) === substr($b, 0, 7) ? (int)substr($a, 8) : dia_corto($a)) . '–' . dia_corto($b);
}

/** Una condición más: solo los de esas webs o apps. */
function en_sitios(array $sitios): string
{
    return $sitios ? ' AND sitio IN (' . implode(', ', array_fill(0, count($sitios), '?')) . ')' : '';
}

/** El último día del que Google Play ha dado datos: de unas apps o, si no se dicen, de alguna. */
function ultimo_dia_play(array $sitios = []): ?string
{
    return valor("SELECT MAX(dia) FROM cifras WHERE sitio LIKE 'play:%' AND clave = 'activas'" . en_sitios($sitios), $sitios);
}

/** Cuándo leyó GR Gestor Plus cada fuente: [admob => cuándo…]. */
function lecturas(): array
{
    return array_map('intval', (array)json_decode(ajuste('leidas', '{}'), true));
}

/** Cuándo se leyeron por última vez los ingresos: Stripe, cada hora; Google Play y los anuncios, varias veces al día. */
function leido(): int
{
    return max([0, ...array_values(array_intersect_key(lecturas(), ['stripe' => 1, 'google_play' => 1, 'admob' => 1, 'adsense' => 1]))]);
}

/** Cuándo se leyeron los anuncios. Si una fuente deja de leerse, lo que falta no es un cero: vale la más atrasada. */
function anuncios_leidos(array $sitios = []): int
{
    $l = array_filter(array_intersect_key(lecturas(), ['admob' => 1, 'adsense' => 1]), fn($k) => !$sitios || preg_grep("/^$k:/", $sitios), ARRAY_FILTER_USE_KEY);
    return $l ? min($l) : 0;
}

/** Entre qué días hay datos de una medida: fuera de ellos no es un cero, es que no se sabe. */
function se_sabe(string $medida, array $sitios = []): array
{
    if (in_array($medida, DE_VISITAS, true)) {
        return [valor('SELECT MIN(dia) FROM personas WHERE 1' . en_sitios($sitios), $sitios) ?? '9999', hoy()];
    }
    if (in_array($medida, DE_PLAY, true)) {
        return [valor("SELECT MIN(dia) FROM cifras WHERE sitio LIKE 'play:%'" . en_sitios($sitios), $sitios) ?? '9999', ultimo_dia_play($sitios) ?? ''];
    }
    if (in_array($medida, ['publicidad', 'impresiones', 'clics'], true)) {
        // sus días son los de Los Ángeles
        return [valor('SELECT MIN(dia) FROM cifras WHERE ' . SON_ANUNCIOS . en_sitios($sitios), $sitios) ?? '9999', (new DateTimeImmutable('@' . anuncios_leidos($sitios)))->setTimezone(new DateTimeZone('America/Los_Angeles'))->format('Y-m-d')];
    }
    if (in_array($medida, DE_BUSQUEDAS, true)) {
        return array_values(filas("SELECT COALESCE(MIN(dia), '9999') a, COALESCE(MAX(dia), '') b FROM cifras WHERE sitio LIKE 'busca:%'" . en_sitios($sitios), $sitios)[0]);
    }
    return ['', $medida === 'ingresos' ? date('Y-m-d', leido()) : hoy()];
}

/**
 * Lo que suma una medida en cada tramo ([clave => [desde, hasta]]), repartido por una columna: [grupo => [tramo => suma]].
 * $sitios: solo los de esas webs o apps.
 */
function sumar(string $medida, array $tramos, string $grupo = "''", array $sitios = []): array
{
    [, $tabla, $que, $si] = MEDIDAS[$medida];
    $columnas = $p = [];
    foreach ($tramos as [$a, $b]) {
        $columnas[] = "SUM(CASE WHEN dia BETWEEN ? AND ? THEN $que ELSE 0 END)";
        array_push($p, $a, $b);
    }
    array_push($p, min(array_column($tramos, 0)), max(array_column($tramos, 1)), ...$sitios);
    $r = [];
    foreach (q("SELECT $grupo, " . implode(', ', $columnas) . " FROM $tabla WHERE $si AND dia BETWEEN ? AND ?" . en_sitios($sitios) . ' GROUP BY 1', $p)->fetchAll(PDO::FETCH_NUM) as $f) {
        $r[(string)$f[0]] = array_combine(array_keys($tramos), array_map('intval', array_slice($f, 1)));
    }
    return $r;
}

/** Quita (null) los ceros de los tramos de los que no se sabe nada de esa medida. */
function solo_sabido(string $medida, array $tramos, array $n, array $sitios = []): array
{
    [$de, $a] = se_sabe($medida, $sitios);
    foreach ($tramos as $k => [$x, $y]) {
        $n[$k] = empty($n[$k]) && ($y < $de || $x > $a) ? null : $n[$k] ?? 0;
    }
    return $n;
}

/** La suma de una medida en cada tramo, o null donde no se sabe. */
function contar(string $medida, array $tramos, array $sitios = []): array
{
    return solo_sabido($medida, $tramos, sumar($medida, $tramos, "''", $sitios)[''] ?? [], $sitios);
}

/**
 * El progreso de varias medidas, tramo a tramo: [tramo => [medida => [suma, acumulado]]]. $llevaban: lo que ya llevaba cada
 * una. Si no se dice, las instalaciones llevan las de siempre y lo demás empieza de cero.
 */
function progreso(array $medidas, array $tramos, array $sitios = [], array $llevaban = []): array
{
    $r = [];
    foreach ($medidas as $m) {
        $van = $llevaban[$m] ?? ($m === 'instalaciones' ? instaladas($sitios, dia_mas(reset($tramos)[0], '-1 day')) : 0);
        foreach (contar($m, $tramos, $sitios) as $k => $n) {
            $van += $n ?? 0;
            $r[$k][$m] = [$n, $n === null ? null : $van];
        }
    }
    return $r;
}

/** Una suma escrita como toca a su medida; sin datos, una raya. */
function escrita(string $medida, ?int $n): string
{
    return $n === null ? '–' : MEDIDAS[$medida][4]($n);
}

/**
 * Las filas de una medida repartida, [nombre, [tramo => suma]], de más a menos. $nombres: [grupo => nombre], que salen
 * todos aunque no tengan nada; los demás, con el nombre del grupo y solo si suman algo. Las ordena el tramo $orden: si no se dice, el último.
 */
function repartida(string $medida, array $tramos, string $grupo, ?array $nombres = null, array $sitios = [], ?string $orden = null): array
{
    $sumas = sumar($medida, $tramos, $grupo, $sitios);
    $r = [];
    $sin_nombre = array_keys(array_filter($nombres === null ? $sumas : array_diff_key($sumas, $nombres), 'array_filter'));
    foreach (($nombres ?? []) + array_combine($sin_nombre, $sin_nombre) as $k => $nombre) {
        $r[$k] = [(string)$nombre, solo_sabido($medida, $tramos, $sumas[$k] ?? [], $grupo === 'sitio' ? [(string)$k] : $sitios)];
    }
    $orden ??= (string)array_key_last($tramos);
    uasort($r, fn($x, $y) => [$y[1][$orden], array_sum($y[1])] <=> [$x[1][$orden], array_sum($x[1])]);
    return $r;
}

/** Los ingresos por producto, con los anuncios en su fila. */
function por_producto(array $tramos, ?string $orden = null): array
{
    return repartida('ingresos', $tramos, "CASE WHEN clave = 'micros' THEN 'Publicidad' ELSE nombre END", null, [], $orden);
}

/** Las webs que cuentan visitas (o las que no). */
function webs_con_visitas(bool $si = true): array
{
    return array_filter(webs(), fn($w) => (($w['visitas'] ?? true) !== false) === $si);
}

/** Cuántas instalaciones se han hecho desde el principio hasta un día (si no se dice, hoy), de unas apps o de todas. */
function instaladas(array $sitios = [], ?string $hasta = null): int
{
    return sumar('instalaciones', ['total' => ['', $hasta ?? hoy()]], "''", $sitios)['']['total'] ?? 0;
}
