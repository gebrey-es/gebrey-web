<?php
// Las webs en los buscadores: cuántas de sus páginas tienen Google y Bing, y qué busca la gente que las encuentra. Lo lee
// GR Gestor Plus y llega con sus estadísticas (conexion.php): google:<web>, busca:<web> y bing:<web>.
declare(strict_types=1);
require_once __DIR__ . '/negocio.php';

/** Los sitios de una fuente de buscadores, con la web de cada uno: [busca:citras.es => citras]. */
function sitios_de(string $fuente, ?string $web = null): array
{
    $r = [];
    foreach (webs() as $k => $w) {
        if (isset($w['buscador']) && ($web === null || $web === $k)) {
            $r[$fuente . $w['buscador']] = $k;
        }
    }
    return $r;
}

/**
 * Las páginas de una web en su sitemap, en Google y en Bing ese día (null, lo que no se sabe). Google las dice de una en una:
 * «miradas» son las que ya se le han preguntado, si faltan, y null si están todas.
 */
function paginas_de(string $web, string $dia): array
{
    $host = webs()[$web]['buscador'];
    $n = fn(string $clave) => nivel('google:' . $host, $clave, $dia);
    [$hay, $miradas] = [$n('en_sitemap'), $n('miradas') ?? 0];
    return ['web' => $hay, 'google' => $miradas ? $n('indexadas') : null, 'bing' => nivel('bing:' . $host, 'indexadas', $dia), 'miradas' => $miradas < (int)$hay ? $miradas : null];
}

/** «sin_propiedad» o «error»: por qué no se sabe algo de esa web en Google. */
function problema_en_google(string $web): string
{
    return (string)(((array)json_decode(ajuste('buscadores', '{}'), true))[webs()[$web]['buscador']] ?? '');
}

/** Por qué no están en Google las páginas que faltan, según Google. */
function motivos(string $web): array
{
    $sitio = 'google:' . webs()[$web]['buscador'];
    return filas("SELECT substr(clave, 8) nombre, valor n FROM cifras WHERE sitio = ? AND clave LIKE 'motivo:%' AND dia = (SELECT MAX(dia) FROM cifras WHERE sitio = ? AND clave = 'en_sitemap') ORDER BY 2 DESC, 1", [$sitio, $sitio]);
}

/** Lo que más se busca en Google para llegar, de una web o de todas, de más a menos. */
function mas_buscado(?string $web = null): array
{
    $todo = (array)json_decode(ajuste('busquedas', '{}'), true);
    $r = [];
    foreach (webs() as $k => $w) {
        if ($web === null || $web === $k) {
            foreach ($todo[$w['buscador'] ?? ''] ?? [] as $x) {
                $r[] = $x + ['web' => $k];
            }
        }
    }
    usort($r, fn($x, $y) => [$y['clics'], $y['veces']] <=> [$x['clics'], $x['veces']]);
    return $r;
}

/** La posición media en Google en cada tramo: cada día cuenta según las veces que se ha salido. */
function posicion(array $tramos, array $sitios = []): array
{
    $veces = contar('veces', $tramos, $sitios);
    $suma = contar('posiciones', $tramos, $sitios);
    return array_combine(array_keys($tramos), array_map(fn($k) => empty($veces[$k]) ? '–' : num($suma[$k] / $veces[$k], 1), array_keys($tramos)));
}
