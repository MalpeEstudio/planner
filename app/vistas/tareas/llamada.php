<header class="cabecera">
  <div>
    <h1>Nueva llamada</h1>
    <p class="subtitulo">Las llamadas cortas (hasta 10 min) se apuntan dentro de la tarea «Llamadas» del proyecto. Las más largas se crean como tarea.</p>
  </div>
</header>
<?php if (!$proyectos): ?>
  <section class="tarjeta"><p>No hay proyectos abiertos. <a href="<?= e(url('/proyectos/nuevo')) ?>">Crea uno</a>.</p></section>
<?php else: ?>
<form method="post" action="<?= e(url('/llamadas')) ?>" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <div class="campo"><label for="l-p">Proyecto</label>
    <select id="l-p" name="proyecto_id" required><option value="">Elige el proyecto</option><?= opciones($proyectos, valor_anterior('proyecto_id', $proyecto ?: '')) ?></select>
    <?php if (!empty($errores['proyecto_id'])): ?><small class="error"><?= e($errores['proyecto_id']) ?></small><?php endif; ?>
  </div>
  <?= campo('texto', 'Con quién o para qué', '', $errores, 'text', 'required maxlength="255" autofocus') ?>
  <div class="campo"><span>Duración</span>
    <div class="segmentos">
      <?php foreach ([5, 10, 15, 30, 60] as $m): ?>
        <label><input type="radio" name="minutos" value="<?= $m ?>"<?= (string) valor_anterior('minutos', '5') === (string) $m ? ' checked' : '' ?>><span><?= $m < 60 ? $m . ' min' : '1 h' ?></span></label>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="rejilla">
    <?= campo('fecha', 'Fecha (solo llamadas largas)', '', $errores, 'date') ?>
    <?= campo('hora', 'Hora (solo llamadas largas)', '', $errores, 'time', 'step="300"') ?>
  </div>
  <label class="interruptor"><input type="checkbox" name="hecha" value="1"><span>Ya está hecha</span></label>
  <div class="acciones"><button class="boton boton--principal" type="submit">Apuntar llamada</button></div>
</form>
<?php endif; ?>
