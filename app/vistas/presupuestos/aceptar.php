<p class="miga"><a href="<?= e(url('/presupuestos/' . $p['id'])) ?>"><?= icono('izquierda') ?><?= e($p['numero']) ?></a></p>
<header class="cabecera"><div><h1>Aceptar <?= e($p['numero']) ?></h1><p class="subtitulo"><?= e($p['cliente_nombre']) ?>. Márcalo cuando el cliente lo haya aceptado por correo, WhatsApp o llamada.</p></div></header>
<form method="post" action="<?= e(url('/presupuestos/' . $p['id'] . '/aceptar')) ?>" class="formulario">
  <?= campo_csrf() ?>
  <?php if ($grupos): ?>
    <section class="tarjeta">
      <h2>¿Qué opción ha elegido?</h2>
      <?php if (!empty($errores['opciones'])): ?><p class="error"><?= e($errores['opciones']) ?></p><?php endif; ?>
      <p class="ayuda">Solo lo elegido se suma al total y pasa al proyecto. Si eligió más de una opción de un servicio, márcalas todas.</p>
      <?php foreach ($grupos as $clave => $grupo): $k = md5($clave); ?>
        <fieldset class="campo grupo-opciones">
          <legend><?= e($grupo[0]['servicio_nombre']) ?></legend>
          <?php foreach ($grupo as $l): ?>
            <label class="interruptor"><input type="checkbox" name="elegida[<?= $k ?>][]" value="<?= (int) $l['id'] ?>"><span><?= e($l['descripcion'] ?: $l['servicio_nombre']) ?> · <strong><?= e(euros(importe_linea($l))) ?></strong></span></label>
          <?php endforeach; ?>
          <label class="interruptor"><input type="checkbox" name="elegida[<?= $k ?>][]" value="ninguna"><span>Ninguna de estas</span></label>
        </fieldset>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
  <section class="tarjeta">
    <p>Al aceptar se guarda el PDF final en los documentos del cliente<?= $p['proyecto_id'] ? ' y el proyecto ligado pasa a «Por empezar».' : ' y pasas a crear el proyecto con sus servicios e importes.' ?></p>
    <div class="acciones">
      <button class="boton boton--principal" type="submit"><?= icono('check') ?><span>Aceptado</span></button>
      <a class="boton boton--texto" href="<?= e(url('/presupuestos/' . $p['id'])) ?>">Cancelar</a>
    </div>
  </section>
</form>
