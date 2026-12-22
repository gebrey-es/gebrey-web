<?php
// Vuelve a poner desde el servidor la cookie «visto» que acaba de escribir visto.js, igual y con la misma caducidad: Safari
// borra a los 7 días las que pone un guion, y sin esto quien vuelve con un iPhone contaría como nuevo. No guarda nada.
// Es el mismo fichero en gebrey.es, grgestor.es, forma.gebrey.es y citras.es.
declare(strict_types=1);
header('Cache-Control: no-store');
$v = $_COOKIE['visto'] ?? '';
$desde = $v === 'no' ? date('Y-m-d') : (is_string($v) && preg_match('/^(\d{4}-\d\d-\d\d)\.\d{4}-\d\d-\d\d\.\d{1,3}$/D', $v, $m) ? $m[1] : '');
$hasta = $desde === '' ? false : strtotime($desde . ' 12:00 UTC +13 months');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $hasta !== false && $hasta > time() && $hasta < strtotime('+14 months')) {
    setcookie('visto', $v, ['expires' => $hasta, 'path' => '/', 'secure' => ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https', 'samesite' => 'Lax']);
}
http_response_code(204);
