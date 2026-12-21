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
  <?php if (!empty($t['padre_nombre'])): ?><span class="lista__meta tarea-madre"><?= icono('subtarea', 'icono icono--mini') ?><?= e($t['padre_nombre']) ?></span><?php endif; ?>
  <?php if ($conProyecto): ?><span class="lista__meta"><?= e(($t['cliente_nombre'] ? $t['cliente_nombre'] . ' · ' : '') . $t['proyecto_nombre']) ?></span><?php endif; ?>
  <?php if (!empty($t['pausada']) && $t['estado'] !== 'hecha'): ?><span class="pausa-insignia pausa-insignia--mini"><?= icono('pausa_circulo', 'icono icono--mini') ?><span>En pausa</span></span><?php endif; ?>
  <span class="kanban-tarjeta__etiquetas">
    <span class="tipo-mini"><?= icono($t['tipo_icono'] ?: 'tarea', 'icono icono--mini') ?><?= e($t['tipo_nombre']) ?></span>
    <?= etiquetas_tarea_html($t) ?>
  </span>
  <span class="lista__meta">
    <?php if ($t['estado'] === 'hecha'): ?>
      <?= e(formato_horas($t['minutos_reales'])) ?> reales · hecha el <?= e(fecha($t['hecha_en'])) ?>
    <?php else: ?>
      <?= $t['minutos_reales'] ? e(formato_horas($t['minutos_reales'])) . ' de ' : '' ?><?= e(formato_horas(minutos_tarea_total($t))) ?>
      <?php if ($t['fecha']): ?> · <span class="<?= $t['fecha'] < $hoyIso ? 'atrasada' : '' ?>"><?= $t['fecha'] < $hoyIso ? 'Atrasada: ' : '' ?><?= e(fecha($t['fecha'])) ?><?= $t['hora'] ? ' ' . e(hora($t['hora'])) : '' ?></span><?php elseif ($t['plan']): ?> · en el plan el <?= e(fecha($t['plan']['primero'])) ?><?php endif; ?>
    <?php endif; ?>
    <?php if ((int) ($t['n_hijas'] ?? 0)): ?> · <?= (int) $t['n_hijas_hechas'] ?>/<?= (int) $t['n_hijas'] ?> subtareas<?php endif; ?>
    <?php if ((int) $t['n_sub']): ?> · <?= (int) $t['n_sub_hechas'] ?>/<?= (int) $t['n_sub'] ?> checklist<?php endif; ?>
  </span>
  <?php if (!empty($selectorEstado)): $columnasEstado = $columnas; $idSelector = 'se-' . $t['id']; ?>
    <?php require __DIR__ . '/selector_estado.php'; ?>
  <?php endif; ?>
  <div class="kanban-tarjeta__acciones">
    <?php if ($t['estado'] === 'hecha'): ?>
      <span class="ayuda">Cerrada · no se puede modificar</span>
      <?= boton_accion('/tareas/' . $t['id'] . '/estado', 'Reabrir', 'deshacer', '', 'boton boton--texto boton--mini', ['estado' => 'por_hacer', 'volver' => $volver]) ?>
    <?php elseif ($t['estado'] === 'en_curso'): ?>
      <?= boton_accion('/tareas/' . $t['id'] . '/estado', 'Pausar', 'pausa', '', 'boton boton--borde boton--mini', ['estado' => 'por_hacer', 'volver' => $volver]) ?>
      <?= boton_accion('/tareas/' . $t['id'] . '/estado', 'Hecha', 'check', '', 'boton boton--principal boton--mini', ['estado' => 'hecha', 'volver' => $volver]) ?>
    <?php else: ?>
      <?php if (empty($t['pausada'])): ?><?= boton_accion('/tareas/' . $t['id'] . '/estado', 'Empezar', 'play', '', 'boton boton--borde boton--mini', ['estado' => 'en_curso', 'volver' => $volver]) ?><?php endif; ?>
      <?= boton_accion('/tareas/' . $t['id'] . '/estado', 'Hecha', 'check', '', 'boton boton--borde boton--mini', ['estado' => 'hecha', 'volver' => $volver]) ?>
    <?php endif; ?>
  </div>
</li>
