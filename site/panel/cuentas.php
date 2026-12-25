<?php
// Las cuentas del panel. No hay identificadores: que alguien vuelve se sabe por las fechas que trae cada fila.
declare(strict_types=1);
require_once __DIR__ . '/nucleo.php';

function de_sitio(?string $sitio): array
{
    return $sitio === null ? ['', []] : [' AND sitio = ?', [$sitio]];
}

/** Las visitas repartidas, de más a menos. $col: origen, entrada o movil. */
function repartir(string $col, ?string $sitio, string $a, string $b): array
{
    [$y, $p] = de_sitio($sitio);
    return filas("SELECT $col nombre, SUM(n) n FROM personas WHERE dia BETWEEN ? AND ?$y GROUP BY $col ORDER BY 2 DESC, 1 LIMIT 60", [$a, $b, ...$p]);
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
    return num($cts / 100, 2) . "\u{A0}€";
}

/** De millonésimas de euro, que es como dan los anuncios lo ganado: un día suelto se puede quedar en menos de un céntimo. Desde 10.000 €, sin céntimos. */
function dinero(int $micros): string
{
    return ($micros > 0 && $micros < 5000 ? '< 0,01' : num($micros / 1_000_000, abs($micros) < 10_000_000_000 ? 2 : 0)) . "\u{A0}€";
}

function parte(int $x, int $de): string
{
    return $de > 0 ? num(100 * $x / $de) . ' %' : '';
}

/** Como parte(), con un decimal si es poco: 0,8 %. */
function tasa(int $x, int $de): string
{
    return $x > 0 && 100 * $x < 10 * $de ? num(100 * $x / $de, 1) . ' %' : parte($x, $de);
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
