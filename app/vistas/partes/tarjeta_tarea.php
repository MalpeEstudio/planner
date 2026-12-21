<?php
/**
 * Tarjeta de tarea del tablero (kanban general y pestaña Tablero del proyecto).
 * Variables: $t (con minutos_reales, plan, semaforo, n_sub...), $volver, $hoyIso, $conProyecto.
 */
$conProyecto ??= false;
$hoyIso ??= date('Y-m-d');
?>
<li class="kanban-tarjeta kanban-tarjeta--<?= e($t['estado']) ?>">
  <div class="kanban-tarjeta__cabeza">
    <a class="kanban-tarjeta__nombre" href="<?= e(url('/tareas/' . $t['id'])) ?>"><?= e($t['nombre']) ?></a>
    <?= semaforo_html($t['semaforo']) ?>
  </div>
  <?php if ($conProyecto): ?><span class="lista__meta"><?= e(($t['cliente_nombre'] ? $t['cliente_nombre'] . ' · ' : '') . $t['proyecto_nombre']) ?></span><?php endif; ?>
  <span class="kanban-tarjeta__etiquetas">
    <span class="tipo-mini"><?= icono($t['tipo_icono'] ?: 'tarea', 'icono icono--mini') ?><?= e($t['tipo_nombre']) ?></span>
    <?= etiquetas_tarea_html($t) ?>
  </span>
  <span class="lista__meta">
    <?php if ($t['estado'] === 'hecha'): ?>
      <?= e(formato_horas($t['minutos_reales'])) ?> reales · hecha el <?= e(fecha($t['hecha_en'])) ?>
    <?php else: ?>
      <?= $t['minutos_reales'] ? e(formato_horas($t['minutos_reales'])) . ' de ' : '' ?><?= e(formato_horas((int) $t['minutos_estimados'])) ?>
      <?php if ($t['fecha']): ?> · <span class="<?= $t['fecha'] < $hoyIso ? 'atrasada' : '' ?>"><?= $t['fecha'] < $hoyIso ? 'Atrasada: ' : '' ?><?= e(fecha($t['fecha'])) ?><?= $t['hora'] ? ' ' . e(hora($t['hora'])) : '' ?></span><?php elseif ($t['plan']): ?> · en el plan el <?= e(fecha($t['plan']['primero'])) ?><?php endif; ?>
    <?php endif; ?>
    <?php if ((int) $t['n_sub']): ?> · <?= (int) $t['n_sub_hechas'] ?>/<?= (int) $t['n_sub'] ?> subtareas<?php endif; ?>
  </span>
  <div class="kanban-tarjeta__acciones">
    <?php if ($t['estado'] === 'hecha'): ?>
      <span class="ayuda">Cerrada · no se puede modificar</span>
      <?= boton_accion('/tareas/' . $t['id'] . '/estado', 'Reabrir', 'deshacer', '', 'boton boton--texto boton--mini', ['estado' => 'por_hacer', 'volver' => $volver]) ?>
    <?php elseif ($t['estado'] === 'en_curso'): ?>
      <?= boton_accion('/tareas/' . $t['id'] . '/estado', 'Pausar', 'pausa', '', 'boton boton--borde boton--mini', ['estado' => 'por_hacer', 'volver' => $volver]) ?>
      <?= boton_accion('/tareas/' . $t['id'] . '/estado', 'Hecha', 'check', '', 'boton boton--principal boton--mini', ['estado' => 'hecha', 'volver' => $volver]) ?>
    <?php else: ?>
      <?= boton_accion('/tareas/' . $t['id'] . '/estado', 'Empezar', 'play', '', 'boton boton--borde boton--mini', ['estado' => 'en_curso', 'volver' => $volver]) ?>
      <?= boton_accion('/tareas/' . $t['id'] . '/estado', 'Hecha', 'check', '', 'boton boton--borde boton--mini', ['estado' => 'hecha', 'volver' => $volver]) ?>
    <?php endif; ?>
  </div>
</li>
