<?php
// Un informe (?de=2026-T4 o ?de=2026), como llega al correo.
declare(strict_types=1);
require __DIR__ . '/informes.php';

exigir_sesion();
$x = is_string($_GET['de'] ?? null) ? informe($_GET['de']) : null;
if ($x === null || !in_array($x['id'], array_column(informes(), 'id'), true)) {
    ir('');
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
echo informe_html($x);
