<?php
// Panel de las webs de GEBREY: configuración, base de datos (SQLite en datos/) y ayudas.
declare(strict_types=1);

date_default_timezone_set('Atlantic/Canary');
mb_internal_encoding('UTF-8');

const CORREO = 'hola@gebrey.es';
const MESES_GUARDADOS = 25;
const ESQUEMA = 1;

/**
 * Las webs que sigue el panel. «casa»: desde dónde llega su visto.js. «totales»: la dirección que da sus cifras
 * (ver conexion.php). «visitas» => false: es una aplicación con cuentas, no se cuentan sus visitas; «entrada», la web por la
 * que se llega a ella. «estadisticas»: da también las de Google Play, los anuncios y los buscadores de todas las apps y webs.
 * «buscador»: como se llama en ellas, y «consola», su propiedad en Search Console.
 */
const WEBS = [
    'groposiciones' => ['nombre' => 'GR Oposiciones', 'url' => 'https://www.groposiciones.es/', 'totales' => 'https://www.groposiciones.es/totales.php', 'panel' => 'https://www.groposiciones.es/admin/', 'buscador' => 'groposiciones.es', 'consola' => 'sc-domain:groposiciones.es'],
    'grgestor' => ['nombre' => 'GR Gestor', 'url' => 'https://grgestor.es/', 'casa' => 'https://grgestor.es', 'buscador' => 'grgestor.es', 'consola' => 'https://grgestor.es/'],
    'plus' => ['nombre' => 'GR Gestor Plus', 'url' => 'https://plus.grgestor.es/app/', 'salud' => 'https://plus.grgestor.es/api/salud', 'totales' => 'https://plus.grgestor.es/api/totales', 'visitas' => false, 'entrada' => 'grgestor', 'estadisticas' => true, 'panel' => 'https://plus.grgestor.es/app/'],
    'forma' => ['nombre' => 'GR Forma', 'url' => 'https://forma.gebrey.es/', 'casa' => 'https://forma.gebrey.es', 'panel' => 'https://forma.gebrey.es/plataforma/', 'buscador' => 'forma.gebrey.es', 'consola' => 'sc-domain:gebrey.es'],
    'citras' => ['nombre' => 'Citras', 'url' => 'https://citras.es/', 'casa' => 'https://citras.es', 'buscador' => 'citras.es'],
    'gebrey' => ['nombre' => 'GEBREY', 'url' => 'https://gebrey.es/', 'casa' => 'https://gebrey.es', 'buscador' => 'gebrey.es', 'consola' => 'sc-domain:gebrey.es'],
];

/** De dónde salen las estadísticas. En «cifras», cada app o web de una fuente es un sitio: play:es.grgestor.plus. */
const FUENTES = ['google_play' => 'play:', 'admob' => 'admob:', 'adsense' => 'adsense:', 'google_paginas' => 'google:', 'google_busquedas' => 'busca:', 'bing_paginas' => 'bing:'];

/** Las webs; en las pruebas locales, las de PANEL_WEBS. */
function webs(): array
{
    static $w = null;
    return $w ??= (en_local() && getenv('PANEL_WEBS') ? json_decode((string)getenv('PANEL_WEBS'), true) : WEBS);
}

function en_local(): bool
{
    return PHP_SAPI === 'cli' || PHP_SAPI === 'cli-server';
}

function carpeta_datos(): string
{
    return en_local() && getenv('PANEL_DATOS') ? (string)getenv('PANEL_DATOS') : __DIR__ . '/datos';
}

function bd(): PDO
{
    static $bd = null;
    if ($bd) {
        return $bd;
    }
    $dir = carpeta_datos();
    if (!is_dir($dir)) {
        mkdir($dir, 0700, true);
    }
    $fichero = glob($dir . '/panel-*.sqlite')[0] ?? null;
    if ($fichero === null) {
        $cerrojo = fopen($dir . '/.cerrojo', 'c');
        flock($cerrojo, LOCK_EX);
        $fichero = glob($dir . '/panel-*.sqlite')[0] ?? null;
        if ($fichero === null) {
            $fichero = $dir . '/panel-' . bin2hex(random_bytes(12)) . '.sqlite';
            touch($fichero);
            chmod($fichero, 0600);
        }
        flock($cerrojo, LOCK_UN);
    }
    $bd = new PDO('sqlite:' . $fichero, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 4]);
    $bd->exec('PRAGMA busy_timeout = 4000');
    $bd->exec('PRAGMA synchronous = NORMAL');
    if ((int)$bd->query('PRAGMA user_version')->fetchColumn() < ESQUEMA) {
        esquema($bd);
    }
    return $bd;
}

function esquema(PDO $bd): void
{
    $bd->exec('BEGIN IMMEDIATE');
    if ((int)$bd->query('PRAGMA user_version')->fetchColumn() < 1) {
        foreach ([
            // una fila por persona y día (n > 1: varias iguales); sin IP ni identificador
            'CREATE TABLE personas (sitio TEXT NOT NULL, dia TEXT NOT NULL, primera TEXT NOT NULL, anterior TEXT, dias INTEGER NOT NULL, origen TEXT NOT NULL, entrada TEXT NOT NULL, movil INTEGER NOT NULL, n INTEGER NOT NULL DEFAULT 1)',
            'CREATE INDEX personas_dia ON personas (dia, sitio)',
            'CREATE TABLE paginas (sitio TEXT NOT NULL, dia TEXT NOT NULL, ruta TEXT NOT NULL, vistas INTEGER NOT NULL, PRIMARY KEY (sitio, dia, ruta)) WITHOUT ROWID',
            'CREATE TABLE salidas (sitio TEXT NOT NULL, dia TEXT NOT NULL, destino TEXT NOT NULL, n INTEGER NOT NULL, PRIMARY KEY (sitio, dia, destino)) WITHOUT ROWID',
            'CREATE TABLE cifras (sitio TEXT NOT NULL, dia TEXT NOT NULL, clave TEXT NOT NULL, nombre TEXT NOT NULL, unidad TEXT NOT NULL, valor INTEGER NOT NULL, PRIMARY KEY (sitio, dia, clave)) WITHOUT ROWID',
            'CREATE TABLE estado (sitio TEXT PRIMARY KEY, estado TEXT NOT NULL, detalle TEXT NOT NULL, ms INTEGER NOT NULL, visto INTEGER NOT NULL) WITHOUT ROWID',
            'CREATE TABLE caidas (id INTEGER PRIMARY KEY, sitio TEXT NOT NULL, desde INTEGER NOT NULL, hasta INTEGER, detalle TEXT NOT NULL)',
            'CREATE TABLE ajustes (clave TEXT PRIMARY KEY, valor TEXT NOT NULL) WITHOUT ROWID',
            'CREATE TABLE sesiones (huella TEXT PRIMARY KEY, llave INTEGER, creada INTEGER NOT NULL, vista INTEGER NOT NULL) WITHOUT ROWID',
            'CREATE TABLE llaves (id INTEGER PRIMARY KEY, cred TEXT NOT NULL UNIQUE, publica TEXT NOT NULL, contador INTEGER NOT NULL, nombre TEXT NOT NULL, creada INTEGER NOT NULL, usada INTEGER)',
            // lo que dura poco: códigos del correo, retos y vales usados
            'CREATE TABLE pases (huella TEXT PRIMARY KEY, uso TEXT NOT NULL, dato TEXT NOT NULL, intentos INTEGER NOT NULL DEFAULT 0, caduca INTEGER NOT NULL) WITHOUT ROWID',
            'CREATE TABLE freno (clave TEXT NOT NULL, tramo INTEGER NOT NULL, n INTEGER NOT NULL, PRIMARY KEY (clave, tramo)) WITHOUT ROWID',
            'CREATE TABLE internas (huella TEXT PRIMARY KEY, hasta INTEGER NOT NULL) WITHOUT ROWID',
        ] as $sql) {
            $bd->exec($sql);
        }
    }
    $bd->exec('PRAGMA user_version = ' . ESQUEMA);
    $bd->exec('COMMIT');
}

function q(string $sql, array $p = []): PDOStatement
{
    $s = bd()->prepare($sql);
    $s->execute($p);
    return $s;
}

function filas(string $sql, array $p = []): array
{
    return q($sql, $p)->fetchAll();
}

function valor(string $sql, array $p = []): mixed
{
    $v = q($sql, $p)->fetchColumn();
    return $v === false ? null : $v;
}

function ajuste(string $clave, string $otro = ''): string
{
    return (string)(valor('SELECT valor FROM ajustes WHERE clave = ?', [$clave]) ?? $otro);
}

function poner_ajuste(string $clave, string $valor): void
{
    q('INSERT INTO ajustes (clave, valor) VALUES (?, ?) ON CONFLICT(clave) DO UPDATE SET valor = excluded.valor', [$clave, $valor]);
}

/** Secreto de esta instalación: se crea solo la primera vez. */
function secreto(): string
{
    $s = ajuste('secreto');
    if ($s === '') {
        q('INSERT OR IGNORE INTO ajustes (clave, valor) VALUES (?, ?)', ['secreto', bin2hex(random_bytes(32))]);
        $s = ajuste('secreto');
    }
    return $s;
}

function huella(string $de, string $que): string
{
    return hash_hmac('sha256', $de . '|' . $que, secreto());
}

/** El día de Canarias; en las pruebas locales, el de PANEL_HOY. */
function hoy(): string
{
    return en_local() && getenv('PANEL_HOY') ? (string)getenv('PANEL_HOY') : date('Y-m-d');
}

function dia_mas(string $dia, string $cuanto): string
{
    return date('Y-m-d', strtotime($dia . ' ' . $cuanto));
}

function es_dia(mixed $d): bool
{
    return is_string($d) && preg_match('/^\d{4}-\d\d-\d\d$/', $d) && date('Y-m-d', (int)strtotime($d)) === $d;
}

/** La conexión de quien pide: su IPv4 o, en IPv6, su red (/64), que es de una sola casa o de un solo móvil. */
function ip(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $b = @inet_pton($ip);
    return $b !== false && strlen($b) === 16 ? bin2hex(substr($b, 0, 8)) : $ip;
}

function e(mixed $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function b64url(string $s): string
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

function b64url_leer(string $s): string
{
    return (string)base64_decode(strtr($s, '-_', '+/'), true);
}

/** ¿Ha pasado de $max veces en el tramo de $segundos? Cuenta esta. */
function frenar(string $que, int $max, int $segundos): bool
{
    $tramo = intdiv(time(), $segundos);
    $clave = substr(huella('freno', $que . '|' . $segundos), 0, 24);
    limpiar_freno();
    q('INSERT INTO freno (clave, tramo, n) VALUES (?, ?, 1) ON CONFLICT(clave, tramo) DO UPDATE SET n = n + 1', [$clave, $tramo]);
    if (random_int(1, 200) === 1) {
        limpiar();
    }
    return (int)valor('SELECT n FROM freno WHERE clave = ? AND tramo = ?', [$clave, $tramo]) > $max;
}

/** Tramos de una hora o de un día: los de antes ya no cuentan, y en la privacidad se dice que se borran. */
function limpiar_freno(): void
{
    q('DELETE FROM freno WHERE (tramo > 100000 AND tramo < ?) OR (tramo <= 100000 AND tramo < ?)', [intdiv(time(), 3600) - 1, intdiv(time(), 86400) - 1]);
}

function limpiar(): void
{
    limpiar_freno();
    q('DELETE FROM pases WHERE caduca < ?', [time()]);
    q('DELETE FROM internas WHERE hasta < ?', [time()]);
    q('DELETE FROM sesiones WHERE vista < ?', [time() - SESION_DIAS * 86400]);
    $corte = date('Y-m-d', strtotime('-' . MESES_GUARDADOS . ' months'));
    foreach (['personas', 'paginas', 'salidas'] as $t) {
        q("DELETE FROM $t WHERE dia < ?", [$corte]);
    }
    // lo que gana y suma cada año se queda; de Google Play, los anuncios y los buscadores se va el detalle
    q("DELETE FROM cifras WHERE dia < ? AND sitio LIKE '%:%' AND clave NOT IN ('instalaciones', 'micros')", [$corte]);
    q('DELETE FROM caidas WHERE hasta IS NOT NULL AND hasta < ?', [strtotime('-' . MESES_GUARDADOS . ' months')]);
}

/** Pase de un solo uso (código, vale…): se guarda su huella y se gasta al usarlo. */
function pase_nuevo(string $uso, string $secreto, int $segundos, string $dato = ''): void
{
    q('INSERT OR REPLACE INTO pases (huella, uso, dato, caduca) VALUES (?, ?, ?, ?)', [huella($uso, $secreto), $uso, $dato, time() + $segundos]);
}

function pase_gastar(string $uso, string $secreto): bool
{
    return q('DELETE FROM pases WHERE huella = ? AND uso = ? AND caduca >= ?', [huella($uso, $secreto), $uso, time()])->rowCount() === 1;
}

/** Manda un correo a hola@gebrey.es, el único al que escribe el panel. En local queda en su carpeta de datos. */
function escribir(string $asunto, string $cuerpo, bool $html = false): bool
{
    if (en_local()) {
        return file_put_contents(carpeta_datos() . '/correo.' . ($html ? 'html' : 'txt'), $html ? "<!-- $asunto -->\n$cuerpo" : $cuerpo) !== false;
    }
    return @mail(CORREO, '=?UTF-8?B?' . base64_encode($asunto) . '?=', chunk_split(base64_encode($cuerpo)),
        "From: GEBREY <hola@gebrey.es>\r\nMIME-Version: 1.0\r\nContent-Type: text/" . ($html ? 'html' : 'plain') . "; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n");
}

// ---------- sesión ----------
const SESION = 'gebrey_panel';
const SESION_DIAS = 30;
const CONOCIDO = 'gebrey_conocido';

function es_https(): bool
{
    return ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || !en_local();
}

function ruta_panel(): string
{
    return rtrim(dirname((string)$_SERVER['SCRIPT_NAME']), '/') . '/';
}

function galleta(string $nombre, string $valor, int $hasta): void
{
    setcookie($nombre, $valor, ['expires' => $hasta, 'path' => ruta_panel(), 'secure' => es_https(), 'httponly' => true, 'samesite' => 'Lax']);
}

function sesion(): ?array
{
    static $s = false;
    if ($s === false) {
        $t = $_COOKIE[SESION] ?? '';
        $s = is_string($t) && $t !== '' ? (q('SELECT * FROM sesiones WHERE huella = ? AND vista >= ?', [huella('sesion', $t), time() - SESION_DIAS * 86400])->fetch() ?: null) : null;
        if ($s && time() - $s['vista'] > 3600) {
            q('UPDATE sesiones SET vista = ? WHERE huella = ?', [time(), $s['huella']]);
            galleta(SESION, $t, time() + SESION_DIAS * 86400);
        }
        if ($s) {
            no_contar_esta_ip();
        }
    }
    return $s;
}

function abrir_sesion(?int $llave = null): void
{
    $t = b64url(random_bytes(32));
    q('INSERT INTO sesiones (huella, llave, creada, vista) VALUES (?, ?, ?, ?)', [huella('sesion', $t), $llave, time(), time()]);
    galleta(SESION, $t, time() + SESION_DIAS * 86400);
    galleta(CONOCIDO, huella('conocido', CORREO), time() + 365 * 86400);
    no_contar_esta_ip();
}

/** ¿Se ha entrado ya desde este navegador? Los desconocidos no pueden gastarle los códigos del día. */
function conocido(): bool
{
    return is_string($_COOKIE[CONOCIDO] ?? null) && hash_equals(huella('conocido', CORREO), $_COOKIE[CONOCIDO]);
}

/** Quien entra en el panel no cuenta como visita: su conexión se salta un mes desde la última vez (se guarda la huella, no la IP). */
function no_contar_esta_ip(): void
{
    q('INSERT INTO internas (huella, hasta) VALUES (?, ?) ON CONFLICT(huella) DO UPDATE SET hasta = excluded.hasta', [huella('interna', ip()), time() + 30 * 86400]);
}

/** Las redes desde las que Claude abre las webs (platform.claude.com/docs/en/api/ip-addresses, mirado el 24-12-2026). */
const REDES_CLAUDE = ['160.79.104.0/21', '153.61.208.0/20', '2607:6bc0::/48'];

function en_red(string $ip, string $red): bool
{
    [$base, $bits] = explode('/', $red);
    $a = @inet_pton($ip);
    $b = inet_pton($base);
    if ($a === false || strlen($a) !== strlen($b)) {
        return false;
    }
    $enteros = intdiv((int)$bits, 8);
    $mascara = 0xff << (8 - (int)$bits % 8) & 0xff;
    return substr($a, 0, $enteros) === substr($b, 0, $enteros) && ($mascara === 0 || (ord($a[$enteros]) & $mascara) === (ord($b[$enteros]) & $mascara));
}

/** ¿Es una visita de quien lleva las webs (las conexiones que abren el panel) o de Claude? No cuentan. */
function es_de_casa(): bool
{
    foreach (REDES_CLAUDE as $red) {
        if (en_red((string)($_SERVER['REMOTE_ADDR'] ?? ''), $red)) {
            return true;
        }
    }
    return valor('SELECT 1 FROM internas WHERE huella = ? AND hasta >= ?', [huella('interna', ip()), time()]) !== null;
}

function exigir_sesion(): array
{
    $s = sesion();
    if (!$s) {
        ir('entrar.php');
    }
    return $s;
}

function ir(string $a): never
{
    header('Location: ' . ruta_panel() . $a, true, 303);
    exit;
}

function csrf(): string
{
    return substr(huella('csrf', (string)($_COOKIE[SESION] ?? '')), 0, 40);
}

function exigir_csrf(): void
{
    if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('La página ha caducado. Vuelve a abrirla.');
    }
}

function es_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}
