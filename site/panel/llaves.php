<?php
// Entrar con la huella (llaves de acceso, WebAuthn): el móvil guarda la clave privada y aquí solo está la pública.
declare(strict_types=1);
require_once __DIR__ . '/nucleo.php';

function llave_dominio(): string
{
    return strtolower((string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')));
}

/** Reto firmado, que vale diez minutos y una sola vez. */
function reto_nuevo(string $uso): string
{
    $r = pack('J', time() + 600) . random_bytes(16);
    return b64url($r . substr(hash_hmac('sha256', $uso . $r, secreto(), true), 0, 16));
}

function reto_vale(string $uso, string $reto): bool
{
    $b = b64url_leer($reto);
    if (strlen($b) !== 40 || !hash_equals(substr(hash_hmac('sha256', $uso . substr($b, 0, 24), secreto(), true), 0, 16), substr($b, 24)) || unpack('J', $b)[1] < time()) {
        return false;
    }
    return q('INSERT OR IGNORE INTO pases (huella, uso, dato, caduca) VALUES (?, ?, ?, ?)', [huella('reto', $reto), 'reto', '', time() + 700])->rowCount() === 1;
}

/** Lo que firma el navegador: que responde a un reto nuestro, para lo que toca y desde nuestra web. */
function cliente_vale(string $json, string $tipo, string $uso): bool
{
    $c = json_decode($json, true);
    $origen = (es_https() ? 'https://' : 'http://') . strtolower((string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return is_array($c) && ($c['type'] ?? '') === $tipo && ($c['origin'] ?? '') === $origen && empty($c['crossOrigin'])
        && is_string($c['challenge'] ?? null) && reto_vale($uso, $c['challenge']);
}

/** Los datos del autenticador: de nuestro dominio y con la persona presente y comprobada. Devuelve el contador, o null. */
function datos_valen(string $datos): ?int
{
    if (strlen($datos) < 37 || !hash_equals(hash('sha256', llave_dominio(), true), substr($datos, 0, 32)) || (ord($datos[32]) & 0x05) !== 0x05) {
        return null;
    }
    return (int)unpack('N', substr($datos, 33, 4))[1];
}

function campo(string $k): string
{
    return is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
}

/** Guarda la llave que acaba de crear el aparato. Devuelve el error, o null. */
function llave_guardar(): ?string
{
    $datos = b64url_leer(campo('datos'));
    $id = b64url_leer(campo('id'));
    $contador = datos_valen($datos);
    $vale = cliente_vale(b64url_leer(campo('cliente')), 'webauthn.create', 'alta') && $contador !== null && $id !== '' && strlen($id) <= 1023
        && (ord($datos[32]) & 0x40) && strlen($datos) > 55 + strlen($id) && unpack('n', substr($datos, 53, 2))[1] === strlen($id) && substr($datos, 55, strlen($id)) === $id;
    $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(b64url_leer(campo('publica'))), 64, "\n") . "-----END PUBLIC KEY-----\n";
    $clave = $vale ? @openssl_pkey_get_public($pem) : false;
    $d = $clave ? openssl_pkey_get_details($clave) : false;
    if (!$d || !(($d['type'] === OPENSSL_KEYTYPE_EC && ($d['ec']['curve_name'] ?? '') === 'prime256v1') || ($d['type'] === OPENSSL_KEYTYPE_RSA && $d['bits'] >= 2048))) {
        return 'No se ha podido activar la huella. Inténtalo otra vez.';
    }
    if (valor('SELECT 1 FROM llaves WHERE cred = ?', [b64url($id)]) !== null) {
        return 'La huella de este aparato ya estaba activada.';
    }
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    $nombre = 'Otro aparato';
    foreach (['Android' => 'Móvil Android', 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Windows' => 'Ordenador con Windows', 'Macintosh' => 'Mac', 'Linux' => 'Ordenador con Linux'] as $x => $n) {
        if (str_contains($ua, $x)) {
            $nombre = $n;
            break;
        }
    }
    q('INSERT INTO llaves (cred, publica, contador, nombre, creada) VALUES (?, ?, ?, ?, ?)', [b64url($id), $pem, $contador, $nombre, time()]);
    // la sesión que se abrió con el código en este aparato pasa a ser de su llave: «Quitar» la cierra también
    q('UPDATE sesiones SET llave = ? WHERE huella = ?', [(int)bd()->lastInsertId(), sesion()['huella']]);
    return null;
}

/** Entra con la huella. Devuelve el error, o null si ya está dentro. */
function llave_entrar(): ?string
{
    if (frenar('huella|' . ip(), 20, 3600)) {
        return 'Demasiados intentos. Espera un rato.';
    }
    $cliente = b64url_leer(campo('cliente'));
    $datos = b64url_leer(campo('datos'));
    $l = q('SELECT * FROM llaves WHERE cred = ?', [campo('id')])->fetch();
    $contador = datos_valen($datos);
    $firma = cliente_vale($cliente, 'webauthn.get', 'entrar') && $l && $contador !== null
        && openssl_verify($datos . hash('sha256', $cliente, true), b64url_leer(campo('firma')), $l['publica'], OPENSSL_ALGO_SHA256) === 1;
    // el contador, si el aparato lo lleva, solo puede subir: si no, la llave está copiada
    if (!$firma || (($contador > 0 || $l['contador'] > 0) && $contador <= $l['contador'])) {
        return $l ? 'No se ha podido comprobar la huella. Inténtalo otra vez o entra con el correo.' : 'La huella ya no está activada en este aparato. Entra con el correo.';
    }
    q('UPDATE llaves SET contador = ?, usada = ? WHERE id = ?', [$contador, time(), $l['id']]);
    abrir_sesion((int)$l['id']);
    return null;
}

function llave_quitar(int $id): void
{
    q('DELETE FROM llaves WHERE id = ?', [$id]);
    q('DELETE FROM sesiones WHERE llave = ? AND huella <> ?', [$id, sesion()['huella'] ?? '']);
}
