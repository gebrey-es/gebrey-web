<?php
// Lo llama panel.js al abrir el panel si los datos tienen más de cinco minutos.
declare(strict_types=1);
require __DIR__ . '/conexion.php';
require __DIR__ . '/informes.php';

header('Cache-Control: no-store');
header('Content-Type: application/json');
if (!es_post() || !sesion() || !hash_equals(csrf(), (string)($_SERVER['HTTP_X_CSRF'] ?? ''))) {
    http_response_code(403);
    exit('{"ok":false}');
}
set_time_limit(90);
if (time() - (int)ajuste('al_dia', '0') > 60) {
    poner_al_dia();
    try {
        mandar_informes();
    } catch (Throwable $x) {
        error_log('Panel: ' . $x->getMessage()); // las cifras sí están al día; lo vuelve a intentar tareas.php
    }
}
echo '{"ok":true}';
