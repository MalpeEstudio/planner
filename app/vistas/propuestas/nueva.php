<?php unset($clientes['']); ?>
<p class="miga"><a href="<?= e(url('/propuestas')) ?>"><?= icono('izquierda') ?>Propuestas</a></p>
<header class="cabecera"><div><h1>Nueva propuesta</h1><p class="subtitulo">Se crea como borrador. Luego añades y ordenas sus páginas.</p></div></header>
<?php if (!$clientes): ?>
  <section class="tarjeta tarjeta--aviso"><p>Antes hace falta un cliente. <a href="<?= e(url('/clientes/nuevo')) ?>">Crear cliente</a></p></section>
<?php else: ?>
<form method="post" action="<?= e(url('/propuestas')) ?>" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <div class="rejilla">
    <div class="campo"><label for="pn-c">Cliente</label><select id="pn-c" name="cliente_id" required><option value="">Elige…</option><?= opciones($clientes, valor_anterior('cliente_id', $cliente)) ?></select>
      <?php if (!empty($errores['cliente_id'])): ?><small class="error"><?= e($errores['cliente_id']) ?></small><?php endif; ?></div>
    <div class="campo"><label for="pn-p">Plantilla</label><select id="pn-p" name="plantilla_id"><option value="">Sin plantilla (blanco y negro)</option><?= opciones($plantillas, array_key_first($plantillas) ?? '') ?></select>
      <small class="ayuda">Da el aspecto y los Términos y condiciones. <a href="<?= e(url('/plantillas')) ?>">Plantillas</a></small></div>
  </div>
  <fieldset class="campo">
    <legend>Empezar con</legend>
    <div class="campo"><label for="pn-b">Copia de una propuesta anterior <small class="ayuda">opcional</small></label>
      <select id="pn-b" name="base_id"><option value="">No, empezar de cero</option><?= opciones($anteriores, $base) ?></select>
      <small class="ayuda">Copia sus páginas, imágenes y condiciones. Si eliges otra plantilla arriba, se usa esa para el aspecto.</small></div>
    <label class="interruptor"><input type="checkbox" name="habituales" value="1" checked><span>Si empiezo de cero, añadir las páginas habituales (portada, servicios, precios, línea de tiempo, condiciones y cierre)</span></label>
  </fieldset>
  <div class="acciones"><button class="boton boton--principal" type="submit">Crear borrador</button></div>
</form>
<?php endif; ?>
