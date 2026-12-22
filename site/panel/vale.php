<?php
// Las webs que dan sus totales preguntan aquí si el vale que les ha llegado lo ha hecho este panel. Vale una vez.
declare(strict_types=1);
require __DIR__ . '/nucleo.php';

header('Cache-Control: no-store');
header('Content-Type: text/plain; charset=utf-8');
$v = $_GET['v'] ?? '';
if (is_string($v) && preg_match('/^[A-Za-z0-9_-]{43}$/', $v) && pase_gastar('vale', $v)) {
    echo 'ok';
} else {
    http_response_code(403);
    echo 'no';
}
