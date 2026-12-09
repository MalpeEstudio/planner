<header class="cabecera"><div><h1>¿Mover la tarea?</h1></div></header>
<section class="tarjeta tarjeta--aviso">
  <p><?= e($texto) ?></p>
  <div class="acciones">
    <form method="post" action="<?= e(url('/tareas/' . $t['id'] . '/dia')) ?>">
      <?= campo_csrf() ?>
      <input type="hidden" name="fecha" value="<?= e($fecha) ?>">
      <input type="hidden" name="forzar" value="1">
      <input type="hidden" name="volver" value="<?= e($volver) ?>">
      <button class="boton boton--principal" type="submit">Moverla igualmente</button>
    </form>
    <a class="boton boton--borde" href="<?= e(url($volver)) ?>">Cancelar</a>
  </div>
</section>
