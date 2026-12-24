<?php
// Lo de cada día: poner el panel al día y mandar los informes que toquen. Lo llama el workflow «Panel · cada día». No pide
// permiso porque no enseña ni deja elegir nada; como mucho, trabaja una vez cada tres horas.
declare(strict_types=1);
require __DIR__ . '/conexion.php';
require __DIR__ . '/informes.php';

header('Cache-Control: no-store');
header('Content-Type: text/plain; charset=utf-8');
if (!es_post()) {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
set_time_limit(120);
ignore_user_abort(true);
const CADA = 3 * 3600;
if (!toca('tareas', CADA)) {
    exit('ya');
}
try {
    poner_al_dia();
    mandar_informes();
    echo 'ok';
} catch (Throwable $x) {
    error_log('Panel, tareas: ' . $x->getMessage());
    http_response_code(500);
    poner_ajuste('tareas', (string)(time() - CADA + 15)); // se puede volver a intentar en quince segundos
    echo 'mal';
}
