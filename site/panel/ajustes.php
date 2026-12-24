<?php
// Ajustes del panel: la huella de cada aparato, no contar las visitas propias y salir.
declare(strict_types=1);
require __DIR__ . '/vista.php';
require __DIR__ . '/llaves.php';

$s = exigir_sesion();
$error = null;
$nueva = '';
if (es_post()) {
    exigir_csrf();
    if (campo('accion') === 'alta') {
        $error = llave_guardar();
        $nueva = $error === null ? campo('id') : '';
    } elseif (campo('accion') === 'quitar') {
        llave_quitar((int)campo('llave'));
        ir('ajustes.php');
    } elseif (campo('accion') === 'salir') {
        q('DELETE FROM sesiones WHERE huella = ?', [$s['huella']]);
        galleta(SESION, '', 1);
        ir('entrar.php');
    } elseif (campo('accion') === 'salir_todo') {
        q('DELETE FROM sesiones WHERE huella <> ?', [$s['huella']]);
        ir('ajustes.php');
    }
}
$llaves = filas('SELECT * FROM llaves ORDER BY id DESC');
$otras = (int)valor('SELECT COUNT(*) FROM sesiones WHERE huella <> ?', [$s['huella']]);
cabecera('Ajustes');
?>
<div class="fila"><h1><a class="redondo" href="./" aria-label="Volver"><?= icono('atras') ?></a> Ajustes</h1></div>
<?php if ($nueva !== ''): ?><p class="hecho" role="status" data-huella-guardada="<?= e($nueva) ?>">Huella activada en este aparato.</p><?php endif; ?>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<section class="ficha">
  <h2>Entrar con la huella</h2>
  <form method="post" action="ajustes.php" data-huella="alta" data-reto="<?= e(reto_nuevo('alta')) ?>" data-dominio="<?= e(llave_dominio()) ?>" data-usuario="<?= e(b64url(substr(hash_hmac('sha256', 'usuario', secreto(), true), 0, 32))) ?>" data-correo="<?= e(CORREO) ?>" data-puestas="<?= e(implode(' ', array_column($llaves, 'cred'))) ?>">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="accion" value="alta"><input type="hidden" name="id"><input type="hidden" name="cliente"><input type="hidden" name="datos"><input type="hidden" name="publica">
    <button class="boton" type="submit"><?= icono('huella') ?> Activar en este aparato</button>
    <p class="error" data-huella-error hidden></p>
  </form>
  <?php if ($llaves): ?><ul class="aparatos"><?php foreach ($llaves as $l): ?>
    <li><span><b><?= e($l['nombre']) ?></b><small><?= $l['usada'] ? 'Última entrada, ' . e(cuando((int)$l['usada'])) : 'Activada ' . e(cuando((int)$l['creada'])) ?></small></span>
      <form method="post"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="accion" value="quitar"><input type="hidden" name="llave" value="<?= (int)$l['id'] ?>"><button class="boton suave" type="submit">Quitar</button></form></li>
  <?php endforeach; ?></ul><?php endif; ?>
</section>
<section class="ficha">
  <h2>Visitas que no cuentan</h2>
  <ul class="aparatos">
    <li><span><b>Esta conexión</b><small>Hasta el <?= e(dia_corto(date('Y-m-d', (int)valor('SELECT hasta FROM internas WHERE huella = ?', [huella('interna', ip())])))) ?></small></span></li>
    <li><span><b>Claude</b><small>Siempre</small></span></li>
  </ul>
</section>
<section class="ficha">
  <h2>No contar nunca este aparato</h2>
  <ul class="aparatos"><?php foreach (webs_con_visitas() as $w): $casa = isset($w['casa']); ?>
    <li><b><?= e($w['nombre']) ?></b><a class="boton suave" href="<?= e($casa ? $w['url'] . '?visto=no' : $w['panel']) ?>" target="_blank" rel="noopener"><?= $casa ? 'No contar' : 'Entrar en su panel' ?> <?= icono('fuera') ?></a></li>
  <?php endforeach; ?></ul>
</section>
<section class="ficha">
  <h2>Sesión</h2>
  <div class="fila izq">
    <form method="post"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="accion" value="salir"><button class="boton suave" type="submit">Salir</button></form>
    <?php if ($otras): ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="accion" value="salir_todo"><button class="boton suave" type="submit">Cerrar en otros aparatos (<?= $otras ?>)</button></form><?php endif; ?>
  </div>
</section>
<?php pie();
