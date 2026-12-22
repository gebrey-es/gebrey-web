<?php
// Entrar en el panel: con la huella o con un código de un solo uso que llega a hola@gebrey.es.
declare(strict_types=1);
require __DIR__ . '/vista.php';
require __DIR__ . '/llaves.php';

const PASE = 'gebrey_entrada';

if (sesion()) {
    ir('');
}
$error = null;
$pidiendo = is_string($_COOKIE[PASE] ?? null) && $_COOKIE[PASE] !== '' ? $_COOKIE[PASE] : '';
if (es_post()) {
    $origen = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin';
    $accion = $origen === 'same-origin' ? campo('accion') : '';
    if ($accion === 'huella') {
        $error = llave_entrar();
        if ($error === null) {
            ir('');
        }
    } elseif ($accion === 'correo') {
        $es = hash_equals(CORREO, mb_strtolower(trim(campo('correo'))));
        if (frenar('pedir|' . ip(), 5, 3600) || ($es && !conocido() && frenar('pedir', 100, 86400))) {
            $error = 'Has pedido demasiados códigos. Prueba más tarde.';
        } else {
            // responde igual sea o no el correo del panel
            $pidiendo = b64url(random_bytes(24));
            if ($es) {
                $codigo = str_pad((string)random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
                pase_nuevo('codigo', $pidiendo, 900, huella('codigo8', $pidiendo . $codigo));
                mandar_codigo($codigo);
            }
            galleta(PASE, $pidiendo, time() + 900);
            ir('entrar.php');
        }
    } elseif ($accion === 'codigo' && $pidiendo !== '') {
        $clave = huella('codigo', $pidiendo);
        // el intento se apunta antes de mirar el código: cinco por código, aunque lleguen a la vez
        $queda = q("UPDATE pases SET intentos = intentos + 1 WHERE huella = ? AND uso = 'codigo' AND intentos < 5 AND caduca >= ?", [$clave, time()])->rowCount() === 1;
        $bueno = $queda ? (string)valor('SELECT dato FROM pases WHERE huella = ?', [$clave]) : '';
        if ($bueno !== '' && hash_equals($bueno, huella('codigo8', $pidiendo . preg_replace('/\D/', '', campo('codigo')))) && pase_gastar('codigo', $pidiendo)) {
            galleta(PASE, '', 1);
            abrir_sesion();
            ir('ajustes.php?huella');
        }
        $error = $queda ? 'El código no es ese.' : 'El código ya no vale. Pide otro.';
        if (!$queda) {
            $pidiendo = '';
            galleta(PASE, '', 1);
        }
    } elseif ($accion === 'otro') {
        galleta(PASE, '', 1);
        ir('entrar.php');
    }
}

function mandar_codigo(string $codigo): void
{
    $bonito = substr($codigo, 0, 4) . ' ' . substr($codigo, 4);
    if (en_local()) {
        file_put_contents(carpeta_datos() . '/correo.txt', $codigo);
        return;
    }
    $asunto = '=?UTF-8?B?' . base64_encode("$bonito es tu código del panel de GEBREY") . '?=';
    $cuerpo = "Tu código para entrar en el panel de las webs:\n\n$bonito\n\nVale 15 minutos y una sola vez. Si no lo has pedido tú, no hagas nada.\n";
    @mail(CORREO, $asunto, $cuerpo, "From: GEBREY <hola@gebrey.es>\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n");
}

cabecera('Entrar', 'puerta', false);
?>
<section class="ficha">
  <h1>Webs de GEBREY</h1>
  <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post" data-huella="entrar" data-reto="<?= e(reto_nuevo('entrar')) ?>" data-dominio="<?= e(llave_dominio()) ?>" data-solo="<?= es_post() || $pidiendo !== '' ? '0' : '1' ?>" hidden>
    <input type="hidden" name="accion" value="huella"><input type="hidden" name="id"><input type="hidden" name="cliente"><input type="hidden" name="datos"><input type="hidden" name="firma">
    <button class="boton" type="submit"><?= icono('huella') ?> Entrar con la huella</button>
    <p class="error" data-huella-error hidden></p>
  </form>
  <?php if ($pidiendo !== ''): ?>
  <form method="post">
    <input type="hidden" name="accion" value="codigo">
    <label>Código que ha llegado al correo<input name="codigo" inputmode="numeric" autocomplete="one-time-code" maxlength="9" required autofocus></label>
    <button class="boton" type="submit">Entrar</button>
  </form>
  <form method="post"><input type="hidden" name="accion" value="otro"><button class="boton suave" type="submit">Pedir otro código</button></form>
  <?php else: ?>
  <form method="post">
    <input type="hidden" name="accion" value="correo">
    <label>Correo<input type="email" name="correo" autocomplete="email" required></label>
    <button class="boton" type="submit">Recibir un código</button>
  </form>
  <?php endif; ?>
</section>
<?php pie();
