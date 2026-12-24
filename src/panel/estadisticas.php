<?php
// Las cuentas de las apps en Google Play y de los anuncios (AdMob y AdSense). Las lee GR Gestor Plus cada día y llegan
// con sus totales (conexion.php); en «cifras», cada app o web de una fuente es un sitio.
declare(strict_types=1);
require_once __DIR__ . '/cuentas.php';

const PAISES = ['ES' => 'España', 'AD' => 'Andorra', 'AE' => 'Emiratos Árabes', 'AR' => 'Argentina', 'AU' => 'Australia', 'BD' => 'Bangladés', 'BE' => 'Bélgica', 'BO' => 'Bolivia', 'BR' => 'Brasil', 'CA' => 'Canadá', 'CH' => 'Suiza', 'CL' => 'Chile',
    'CN' => 'China', 'CO' => 'Colombia', 'CR' => 'Costa Rica', 'CU' => 'Cuba', 'DE' => 'Alemania', 'DO' => 'República Dominicana', 'DZ' => 'Argelia', 'EC' => 'Ecuador', 'EG' => 'Egipto', 'FR' => 'Francia', 'GB' => 'Reino Unido', 'GT' => 'Guatemala',
    'HN' => 'Honduras', 'ID' => 'Indonesia', 'IE' => 'Irlanda', 'IN' => 'India', 'IT' => 'Italia', 'JP' => 'Japón', 'LV' => 'Letonia', 'MA' => 'Marruecos', 'MX' => 'México', 'NG' => 'Nigeria', 'NI' => 'Nicaragua', 'NL' => 'Países Bajos', 'PA' => 'Panamá',
    'PE' => 'Perú', 'PH' => 'Filipinas', 'PK' => 'Pakistán', 'PL' => 'Polonia', 'PR' => 'Puerto Rico', 'PT' => 'Portugal', 'PY' => 'Paraguay', 'RO' => 'Rumanía', 'RU' => 'Rusia', 'SA' => 'Arabia Saudí', 'SE' => 'Suecia', 'SV' => 'El Salvador',
    'TR' => 'Turquía', 'UA' => 'Ucrania', 'US' => 'Estados Unidos', 'UY' => 'Uruguay', 'VE' => 'Venezuela', 'VN' => 'Vietnam'];

const ORIGENES = ['Google Play search' => 'Búsqueda en Google Play', 'Google Play explore' => 'Paseando por Google Play', 'Third-party referral' => 'Otras webs y apps', 'Third-party referrals' => 'Otras webs y apps'];

/** Un sitio, o todos los de una fuente con «play:%». */
function donde(string $sitio): string
{
    return str_ends_with($sitio, '%') ? 'sitio LIKE ?' : 'sitio = ?';
}

/** [sitio => nombre] de todo lo que ha dado datos de una fuente, con el último nombre que ha tenido. */
function objetos(string $fuente): array
{
    return array_column(filas('SELECT sitio, nombre, MAX(dia) FROM cifras WHERE sitio LIKE ? GROUP BY sitio ORDER BY 2', [$fuente . '%']), 'nombre', 'sitio');
}

/** La suma de cada métrica entre dos días. */
function sumas(string $sitio, string $a, string $b): array
{
    return array_map('intval', array_column(filas('SELECT clave, SUM(valor) n FROM cifras WHERE ' . donde($sitio) . ' AND dia BETWEEN ? AND ? GROUP BY clave', [$sitio, $a, $b]), 'n', 'clave'));
}

/** Lo último que se sabía ese día de algo que no se suma (dispositivos, valoración): de una app o de todas juntas. */
function nivel(string $sitio, string $clave, string $dia): ?int
{
    $n = valor('SELECT SUM(valor) FROM cifras c WHERE ' . donde($sitio) . ' AND clave = ? AND dia = (SELECT MAX(dia) FROM cifras WHERE sitio = c.sitio AND clave = c.clave AND dia <= ?)', [$sitio, $clave, $dia]);
    return $n === null ? null : (int)$n;
}

/** Las métricas «pais:ES» u «origen:Other» como lista, de más a menos; lo que Google no detalla, al final. */
function detalle(array $sumas, string $que, array $nombres, int $total = 0): array
{
    $r = [];
    $sin = 0;
    $dicho = 0;
    foreach ($sumas as $clave => $n) {
        if (!str_starts_with($clave, $que) || $n <= 0) {
            continue;
        }
        $k = substr($clave, strlen($que));
        $dicho += $n;
        if ($k === 'ZZ' || $k === 'Other') {
            $sin += $n;
        } else {
            $r[$nombres[$k] ?? $k] = ($r[$nombres[$k] ?? $k] ?? 0) + $n;
        }
    }
    if (!$r) {
        return [];
    }
    arsort($r);
    if ($sin += max(0, $total - $dicho)) {
        $r['Sin detallar'] = $sin;
    }
    return array_map(fn($k, $n) => ['nombre' => (string)$k, 'n' => $n], array_keys($r), $r);
}
