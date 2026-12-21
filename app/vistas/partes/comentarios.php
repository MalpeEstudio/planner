<?php
/**
 * Comentarios con fecha y hora. Variables: $comentarios, $rutaNuevo (POST para publicar),
 * $enProyecto (pestaña del proyecto: enseña de qué tarea es cada uno y vuelve al proyecto).
 */
$enProyecto ??= false;
?>
<form method="post" action="<?= e(url($rutaNuevo)) ?>" class="formulario comentario-nuevo">
  <?= campo_csrf() ?>
  <div class="campo"><label for="cm-nuevo"><?= $enProyecto ? 'Comentario sobre el proyecto' : 'Nuevo comentario' ?></label><textarea id="cm-nuevo" name="texto" rows="2" required placeholder="Escribe un comentario…"></textarea></div>
  <div class="acciones"><button class="boton boton--principal" type="submit"><?= icono('comentario') ?><span>Comentar</span></button></div>
</form>
<?php if (!$comentarios): ?><p class="vacio">Sin comentarios.</p><?php endif; ?>
<ol class="comentarios">
  <?php foreach ($comentarios as $c): ?>
    <li class="comentario" id="comentario-<?= (int) $c['id'] ?>">
      <span class="comentario__avatar" aria-hidden="true"><?= icono('comentario') ?></span>
      <div class="comentario__cuerpo">
        <p class="comentario__meta">
          <time datetime="<?= e(str_replace(' ', 'T', $c['creado'])) ?>"><?= e(fecha($c['creado'])) ?> · <?= e(hora($c['creado'])) ?></time>
          <?= $c['editado'] ? ' · editado' : '' ?>
          <?php if ($enProyecto): ?>
            · <?php if ($c['tarea_id']): ?><a href="<?= e(url('/tareas/' . $c['tarea_id'] . '#comentarios')) ?>">en «<?= e((string) $c['tarea_nombre']) ?>»</a><?php else: ?>en el proyecto<?php endif; ?>
          <?php endif; ?>
        </p>
        <details class="editable">
          <summary>
            <span class="comentario__texto"><?= nl2br(e($c['texto'])) ?></span>
            <span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span>
          </summary>
          <form method="post" action="<?= e(url('/comentarios/' . $c['id'])) ?>" class="formulario">
            <?= campo_csrf() ?>
            <?php if ($enProyecto): ?><input type="hidden" name="volver" value="proyecto"><?php endif; ?>
            <div class="campo"><label for="cm<?= (int) $c['id'] ?>">Comentario</label><textarea id="cm<?= (int) $c['id'] ?>" name="texto" rows="3" required><?= e($c['texto']) ?></textarea></div>
            <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
          </form>
          <div class="acciones"><?= boton_accion('/comentarios/' . $c['id'] . '/borrar', 'Borrar comentario', 'papelera', '¿Borrar este comentario?', 'boton boton--peligro', $enProyecto ? ['volver' => 'proyecto'] : []) ?></div>
        </details>
      </div>
    </li>
  <?php endforeach; ?>
</ol>
