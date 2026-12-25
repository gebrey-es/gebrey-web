<?php
// De la visita al pago: cuántos entran, se registran y pagan, y desde dónde llegaron; y las suscripciones de cada producto.
declare(strict_types=1);
require_once __DIR__ . '/negocio.php';

/** Quien se registra en la app, o con el código que le ha dado su empresa, no ha llegado por la web: va aparte de las visitas. */
const APARTE = ['en la app' => 'App de Android', 'con invitación' => 'Con invitación'];

/** Las webs que llevan sus cuentas. */
function webs_con_cuentas(): array
{
    return array_filter(webs(), fn($w) => isset($w['totales']));
}

/** La web por la que se llega a un producto: la suya o, si es una aplicación, la que la presenta. */
function entrada_de(string $web): string
{
    return webs()[$web]['entrada'] ?? $web;
}

/** Los mismos tramos, pero desde que se cuentan las visitas de esas webs: antes no hay con qué comparar. */
function desde_que_hay_visitas(array $tramos, array $webs = []): array
{
    [$primero] = se_sabe('visitas', $webs);
    return array_map(fn($x) => [min($x[1], max($x[0], $primero)), $x[1]], $tramos);
}

/** Visitas, cuentas y primeros pagos de un producto: ['visitas', 'registros', 'pagan', y los que van aparte: 'registros en la app'…]. */
function embudo(string $web, array $tramos): array
{
    $r = ['visitas' => contar('visitas', $tramos, [entrada_de($web)])];
    foreach (['registros', 'pagan'] as $m) {
        $por_origen = sumar($m, $tramos, 'nombre', [$web]);
        foreach ($tramos as $k => $_) {
            $r[$m][$k] = array_sum(array_column($por_origen, $k));
            foreach (APARTE as $como => $origen) {
                $r["$m $como"][$k] = $por_origen[$origen][$k] ?? 0;
                $r[$m][$k] -= $r["$m $como"][$k];
            }
        }
    }
    return $r;
}

/** Desde dónde llegan los de un producto, o los de todo, en un tramo: [origen => [visitas, registros, pagan]], de más a menos. */
function origenes(array $tramo, ?string $web = null): array
{
    $t = ['n' => $tramo];
    $r = [];
    foreach ([sumar('visitas', $t, 'origen', $web === null ? [] : [entrada_de($web)]), sumar('registros', $t, 'nombre', $web === null ? [] : [$web]), sumar('pagan', $t, 'nombre', $web === null ? [] : [$web])] as $i => $de) {
        foreach ($de as $origen => ['n' => $n]) {
            $r[$origen] ??= [0, 0, 0];
            $r[$origen][$i] = $n;
        }
    }
    $r = array_filter($r, 'array_filter');
    uasort($r, fn($x, $y) => $y <=> $x);
    return $r;
}

function nombre_origen(int|string $origen): string
{
    return match ((string)$origen) {
        '' => 'Directo',
        '?' => 'Sin dato',
        default => (string)$origen,
    };
}

/** Lo que hay ahora de un producto: ['activas', 'se_van', 'al_mes' (céntimos), 'fallan'], o null si no lo ha dado. */
function suscripciones_de(string $web): ?array
{
    $s = json_decode(ajuste('suscripciones:' . $web, 'null'), true);
    return is_array($s) ? $s + ['activas' => 0, 'se_van' => 0, 'al_mes' => 0, 'fallan' => 0] : null;
}
