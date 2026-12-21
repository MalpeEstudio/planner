<?php unset($clientes[""]); ?>
<p class="miga"><a href="<?= e(url('/presupuestos')) ?>"><?= icono('izquierda') ?>Presupuestos</a></p>
<header class="cabecera"><div><h1>Nuevo presupuesto</h1><p class="subtitulo">Se crea como borrador con el siguiente número del año. Luego añades los conceptos: escribe @ para elegir un servicio del catálogo o escribe uno libre.</p></div></header>
<?php if (!$clientes): ?>
  <section class="tarjeta tarjeta--aviso"><p>Antes hace falta un cliente. <a href="<?= e(url('/clientes/nuevo')) ?>">Crear cliente</a></p></section>
<?php else: ?>
<form method="post" action="<?= e(url('/presupuestos')) ?>" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <div class="rejilla">
    <div class="campo"><label for="pn-c">Cliente</label><select id="pn-c" name="cliente_id" required><option value="">Elige…</option><?= opciones($clientes, valor_anterior('cliente_id', $cliente)) ?></select>
      <?php if (!empty($errores['cliente_id'])): ?><small class="error"><?= e($errores['cliente_id']) ?></small><?php endif; ?></div>
    <div class="campo"><label for="pn-p">Plantilla</label><select id="pn-p" name="plantilla_id"><option value="">Sin plantilla (blanco y negro)</option><?= opciones($plantillas, array_key_first($plantillas) ?? '') ?></select>
      <small class="ayuda"><a href="<?= e(url('/plantillas')) ?>">Plantillas de documento</a></small></div>
  </div>
  <div class="acciones"><button class="boton boton--principal" type="submit">Crear borrador</button></div>
</form>
<?php endif; ?>
