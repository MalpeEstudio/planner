<p class="miga"><a href="<?= e(url('/proyectos/' . $p['id'])) ?>"><?= icono('izquierda') ?><?= e($p['nombre']) ?></a></p>
<section class="tarjeta">
  <h1>¿Pasar «<?= e($p['nombre']) ?>» a Terminado?</h1>
  <?php if ($r['por_hacer'] + $r['en_curso'] > 0): ?>
    <p class="error">Quedan <?= $r['por_hacer'] + $r['en_curso'] ?> tareas sin hacer.</p>
  <?php else: ?>
    <p>Todas las tareas están hechas.</p>
  <?php endif; ?>
  <p class="ayuda">Un proyecto terminado deja de verse en los proyectos activos. Puedes volver a cambiar su estado después.</p>
  <div class="acciones">
    <form method="post" action="<?= e(url('/proyectos/' . $p['id'] . '/estado')) ?>">
      <?= campo_csrf() ?>
      <input type="hidden" name="estado" value="terminado">
      <input type="hidden" name="confirmado" value="1">
      <input type="hidden" name="volver" value="<?= e($volver) ?>">
      <button class="boton boton--principal" type="submit">Sí, terminar el proyecto</button>
    </form>
    <a class="boton boton--borde" href="<?= e(url($volver)) ?>">No, volver</a>
  </div>
</section>
