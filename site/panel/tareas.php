<?php
// Aquí avisa cada día el workflow «Panel · cada día», por si no ha habido ninguna visita que lo haga (visto.php). No pide
// permiso porque no enseña ni deja elegir nada; como mucho, trabaja una vez cada tres horas.
declare(strict_types=1);
require __DIR__ . '/conexion.php';

header('Cache-Control: no-store');
header('Content-Type: text/plain; charset=utf-8');
if (!es_post()) {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
const CADA = 3 * 3600;
$r = lo_de_cada_dia(CADA);
if ($r === 'mal') {
    http_response_code(500);
    poner_ajuste('tareas', (string)(time() - CADA + 15)); // se puede volver a intentar en quince segundos
}
echo $r;
