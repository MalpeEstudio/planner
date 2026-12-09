<?php
/**
 * Fila de tarea. Variables: $t (tarea con tipo_icono, n_sub, n_sub_hechas), $volver (ruta tras actuar),
 * $conProyecto (muestra el proyecto), $mover (botones de orden: [primero, ultimo] o null).
 */
$conProyecto ??= false;
$mover ??= null;
$hoyIso = date('Y-m-d');
$atrasada = $t['estado'] !== 'hecha' && $t['fecha'] && $t['fecha'] < $hoyIso;
$accion = fn (string $estado, string $texto, string $ico, string $clase = 'boton-icono') =>
    boton_accion('/tareas/' . $t['id'] . '/estado', $texto . ' «' . $t['nombre'] . '»', $ico, '', $clase, ['estado' => $estado, 'volver' => $volver]);
?>
<li class="tarea-fila tarea-fila--<?= e($t['estado']) ?><?= $atrasada ? ' tarea-fila--atrasada' : '' ?>" id="tarea-<?= (int) $t['id'] ?>">
  <div class="tarea-fila__estado">
    <?php if ($t['estado'] === 'hecha'): ?>
      <?= $accion('por_hacer', 'Reabrir', 'deshacer') ?>
    <?php elseif ($t['estado'] === 'en_curso'): ?>
      <?= $accion('por_hacer', 'Pausar', 'pausa', 'boton-icono boton-icono--activo') ?>
      <?= $accion('hecha', 'Marcar como hecha', 'check') ?>
    <?php else: ?>
      <?= $accion('en_curso', 'Empezar', 'play') ?>
      <?= $accion('hecha', 'Marcar como hecha', 'check') ?>
    <?php endif; ?>
  </div>
  <a class="tarea-fila__cuerpo" href="<?= e(url('/tareas/' . $t['id'])) ?>">
    <span class="lista__titulo"><?= e($t['nombre']) ?><?php if (($t['prioridad'] ?? 'normal') !== 'normal'): ?> <span class="prioridad prioridad--<?= e($t['prioridad']) ?>"><?= e(PRIORIDADES[$t['prioridad']] ?? '') ?></span><?php endif; ?></span>
    <span class="lista__meta">
      <?php if ($conProyecto): ?><?= e(($t['cliente_nombre'] ?? '') ? $t['cliente_nombre'] . ' · ' : '') . e($t['proyecto_nombre'] ?? '') ?> · <?php endif; ?>
      <span class="tipo-mini"><?= icono($t['tipo_icono'] ?? 'tarea', 'icono icono--mini') ?><?= e($t['tipo_nombre'] ?? '') ?></span>
      <?php if ((int) $t['minutos_estimados'] > 0): ?> · <?= e(formato_horas((int) $t['minutos_estimados'])) ?><?php endif; ?>
      <?php if ((int) ($t['n_sub'] ?? 0) > 0): ?> · <?= (int) $t['n_sub_hechas'] ?>/<?= (int) $t['n_sub'] ?> subtareas<?php endif; ?>
      <?php if ($t['fecha']): ?> · <span class="<?= $atrasada ? 'atrasada' : '' ?>"><?= $atrasada ? 'Atrasada: ' : '' ?><?= e(fecha($t['fecha'])) ?><?= $t['hora'] ? ' ' . e(hora($t['hora'])) : '' ?></span><?php endif; ?>
    </span>
  </a>
  <?php if ($mover): ?>
    <?= botones_mover('/tareas/' . $t['id'] . '/mover', $t['nombre'], $mover[0], $mover[1]) ?>
  <?php endif; ?>
</li>
