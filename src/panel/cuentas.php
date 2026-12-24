<?php
// Las cuentas del panel. No hay identificadores: que alguien vuelve se sabe por las fechas que trae cada fila.
declare(strict_types=1);
require_once __DIR__ . '/nucleo.php';

const PERIODOS = ['hoy' => ['Hoy', 1], '7' => ['7 días', 7], '30' => ['30 días', 30], '90' => ['90 días', 90], '365' => ['12 meses', 365]];

/** [desde, hasta] del periodo o del anterior, del mismo largo. $fin: su último día, si no es hoy. */
function tramo(string $p, bool $anterior = false, ?string $fin = null): array
{
    $n = PERIODOS[$p][1];
    $hasta = $anterior ? dia_mas($fin ?? hoy(), "-$n days") : $fin ?? hoy();
    return [dia_mas($hasta, '-' . ($n - 1) . ' days'), $hasta];
}

function de_sitio(?string $sitio): array
{
    return $sitio === null ? ['', []] : [' AND sitio = ?', [$sitio]];
}

/**
 * Personas entre dos días: cada una cuenta una vez (en su primer día del periodo). «vuelven»: las que ya habían venido
 * antes del periodo y las nuevas que han vuelto otro día dentro de él; «primera»: las demás. Entre webs no se puede
 * saber si es la misma.
 */
function personas_entre(?string $sitio, string $a, string $b): array
{
    [$y, $p] = de_sitio($sitio);
    $r = ['personas' => 0, 'vuelven' => 0, 'movil' => 0];
    foreach (filas("SELECT COALESCE(SUM(CASE WHEN anterior IS NULL OR anterior < ? THEN n END), 0) personas,
            COALESCE(SUM(CASE WHEN (anterior IS NOT NULL AND anterior < ?) OR (primera >= ? AND dias = 2) THEN n END), 0) vuelven,
            COALESCE(SUM(CASE WHEN (anterior IS NULL OR anterior < ?) AND movil = 1 THEN n END), 0) movil
        FROM personas WHERE dia BETWEEN ? AND ?$y GROUP BY sitio", [$a, $a, $a, $a, $a, $b, ...$p]) as $x) {
        // de quien vuelve puede faltar su primera visita (la web o el panel no respondían): es una persona igual
        $x['personas'] = max((int)$x['personas'], (int)$x['vuelven']);
        foreach ($x as $k => $n) {
            $r[$k] += (int)$n;
        }
    }
    $r['primera'] = $r['personas'] - $r['vuelven'];
    $r['vistas'] = (int)valor("SELECT COALESCE(SUM(vistas), 0) FROM paginas WHERE dia BETWEEN ? AND ?$y", [$a, $b, ...$p]);
    return array_map('intval', $r);
}

/** Desde qué día cuentan todas (sin él no se compara con el periodo anterior: subiría solo por contar una web más). */
function primer_dia(?string $sitio): ?string
{
    [$y, $p] = de_sitio($sitio);
    return valor("SELECT MAX(d) FROM (SELECT MIN(dia) d FROM personas WHERE 1$y GROUP BY sitio)", $p);
}

/** El periodo en trozos para el gráfico: [desde, hasta, nombre corto, nombre largo]. En 90 días, por semanas; en 12 meses, por meses. */
function trozos(string $p, ?string $fin = null): array
{
    [$a, $b] = tramo($p, false, $fin);
    $trozos = [];
    if ($p === '365') {
        for ($m = date('Y-m-01', strtotime($b)), $i = 0; $i < 12; $i++, $m = dia_mas($m, '-1 month')) {
            array_unshift($trozos, [$m, min($b, date('Y-m-t', strtotime($m))), MESES_CORTOS[(int)substr($m, 5, 2) - 1], mes_largo($m)]);
        }
    } elseif ($p === '90') {
        for ($d = $a; $d <= $b; $d = dia_mas($d, '+7 days')) {
            $f = min($b, dia_mas($d, '+6 days'));
            $trozos[] = [$d, $f, dia_corto($d), 'Del ' . dia_corto($d) . ' al ' . dia_corto($f)];
        }
    } else {
        for ($d = $a; $d <= $b; $d = dia_mas($d, '+1 day')) {
            $trozos[] = [$d, $d, $p === '7' ? DIAS_CORTOS[(int)date('w', strtotime($d))] : dia_corto($d), DIAS_LARGOS[(int)date('w', strtotime($d))] . ' ' . dia_corto($d)];
        }
    }
    return $trozos;
}

/** La serie de un gráfico: lo que dé $cuentas($desde, $hasta) en cada trozo. */
function serie(string $p, callable $cuentas, ?string $fin = null): array
{
    return array_map(fn($t) => ['corto' => $t[2], 'largo' => $t[3]] + $cuentas($t[0], $t[1]), trozos($p, $fin));
}

/** «Personas por día», «por semana» o «por mes». */
function por(string $que, string $p): string
{
    return $que . ' por ' . (['90' => 'semana', '365' => 'mes'][$p] ?? 'día');
}

/** [nombre => cuántas personas], de más a menos. $col: origen o entrada. */
function repartir(string $col, ?string $sitio, string $a, string $b): array
{
    [$y, $p] = de_sitio($sitio);
    return filas("SELECT $col nombre, SUM(n) n FROM personas WHERE dia BETWEEN ? AND ? AND (anterior IS NULL OR anterior < ?)$y GROUP BY $col ORDER BY 2 DESC, 1 LIMIT 60", [$a, $b, $a, ...$p]);
}

function paginas_vistas(string $sitio, string $a, string $b): array
{
    return filas('SELECT ruta nombre, SUM(vistas) n FROM paginas WHERE sitio = ? AND dia BETWEEN ? AND ? AND ruta <> \'\' GROUP BY ruta ORDER BY 2 DESC, 1 LIMIT 60', [$sitio, $a, $b]);
}

function salidas(?string $sitio, string $a, string $b): array
{
    [$y, $p] = de_sitio($sitio);
    return filas("SELECT destino nombre, SUM(n) n FROM salidas WHERE dia BETWEEN ? AND ?$y GROUP BY destino ORDER BY 2 DESC, 1 LIMIT 60", [$a, $b, ...$p]);
}

/** Las cifras de una web en el periodo (cuentas nuevas, pagos…), sin los ingresos por producto. */
function cifras(string $sitio, string $a, string $b): array
{
    return filas("SELECT clave, MAX(nombre) nombre, MAX(unidad) unidad, SUM(valor) n FROM cifras WHERE sitio = ? AND dia BETWEEN ? AND ? AND clave NOT LIKE 'ingresos:%' GROUP BY clave ORDER BY MIN(clave)", [$sitio, $a, $b]);
}

/** Lo cobrado por producto: lo apunta GR Gestor Plus, de todos los productos y todas las vías. */
function ingresos(string $a, string $b): array
{
    return filas("SELECT MAX(nombre) nombre, SUM(valor) n FROM cifras WHERE dia BETWEEN ? AND ? AND clave LIKE 'ingresos:%' GROUP BY clave HAVING SUM(valor) <> 0 ORDER BY 2 DESC", [$a, $b]);
}

/** Lo que hay ahora mismo (cuentas, de pago…): [['nombre', 'n', 'unidad']]. */
function ahora_de(string $sitio): array
{
    return json_decode(ajuste('ahora:' . $sitio, '[]'), true) ?: [];
}

function en_su_unidad(array $c): string
{
    return $c['unidad'] === 'cts' ? euros((int)$c['n']) : num((int)$c['n']);
}

/** «Cuentas nuevas» como va detrás de su número: «cuentas nuevas» o, si es una, «cuenta nueva». */
function detras(int $n, string $que): string
{
    $que = mb_strtolower(mb_substr($que, 0, 1)) . mb_substr($que, 1);
    if ($n !== 1) {
        return $que;
    }
    return $que === 'vuelven' ? 'vuelve' : (string)preg_replace(['/(?<=[cs])iones\b/u', '/(?<=\p{L}{3})s\b/u'], ['ión', ''], $que);
}

/** «51 cuentas nuevas», «1 cuenta nueva». */
function de(int $n, string $que): string
{
    return '<b>' . num($n) . '</b> ' . e(detras($n, $que));
}

const DIAS_CORTOS = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
const DIAS_LARGOS = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
const MESES_CORTOS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
const MESES_LARGOS = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

function dia_corto(string $d): string
{
    return (int)substr($d, 8, 2) . ' ' . MESES_CORTOS[(int)substr($d, 5, 2) - 1];
}

function mes_largo(string $d): string
{
    return MESES_LARGOS[(int)substr($d, 5, 2) - 1] . ' de ' . substr($d, 0, 4);
}

/** 1284 → 1.284 */
function num(int|float $n, int $dec = 0): string
{
    return number_format($n, $dec, ',', '.');
}

function euros(int $cts): string
{
    return num($cts / 100, 2) . ' €';
}

/** De millonésimas de euro, que es como dan los anuncios lo ganado: un día suelto se puede quedar en menos de un céntimo. */
function dinero(int $micros): string
{
    return $micros > 0 && $micros < 5000 ? '< 0,01 €' : num($micros / 1_000_000, 2) . ' €';
}

function parte(int $x, int $de): string
{
    return $de > 0 ? num(100 * $x / $de) . ' %' : '';
}

/** «hoy a las 13:17», «ayer a las 9:02», «el 3 ene a las 8:00». */
function cuando(int $t): string
{
    $d = date('Y-m-d', $t);
    return ($d === hoy() ? 'hoy' : ($d === dia_mas(hoy(), '-1 day') ? 'ayer' : 'el ' . dia_corto($d))) . ' a las ' . date('G:i', $t);
}

function duracion(int $s): string
{
    $m = max(1, (int)round($s / 60));
    return $m < 60 ? "$m min" : ($m < 2880 ? intdiv($m, 60) . ' h' . ($m % 60 ? ' ' . $m % 60 . ' min' : '') : num($m / 1440) . ' días');
}
