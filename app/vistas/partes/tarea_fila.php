<?php
/**
 * Fila de tarea. Variables: $t (tarea con tipo_icono, n_sub, n_sub_hechas), $volver (ruta tras actuar),
 * $conProyecto (muestra el proyecto), $mover (botones de orden: [primero, ultimo] o null),
 * $hija (subtarea pintada debajo de su madre: sangría y sin el nombre de la madre).
 */
$conProyecto ??= false;
$mover ??= null;
$hija ??= false;
$hoyIso = date('Y-m-d');
$atrasada = $t['estado'] !== 'hecha' && $t['fecha'] && $t['fecha'] < $hoyIso;
$accion = fn (string $estado, string $texto, string $ico, string $clase = 'boton-icono') =>
    boton_accion('/tareas/' . $t['id'] . '/estado', $texto . ' «' . $t['nombre'] . '»', $ico, '', $clase, ['estado' => $estado, 'volver' => $volver]);
?>
<li class="tarea-fila tarea-fila--<?= e($t['estado']) ?><?= $atrasada ? ' tarea-fila--atrasada' : '' ?><?= $hija ? ' tarea-fila--hija' : '' ?>" id="tarea-<?= (int) $t['id'] ?>">
  <div class="tarea-fila__estado">
    <?php if ($t['estado'] === 'hecha'): ?>
      <?= $accion('por_hacer', 'Reabrir', 'deshacer') ?>
    <?php elseif ($t['estado'] === 'en_curso'): ?>
      <?= $accion('por_hacer', 'Pausar', 'pausa', 'boton-icono boton-icono--activo') ?>
      <?= $accion('hecha', 'Marcar como hecha', 'check') ?>
    <?php else: ?>
      <?php if (empty($t['pausada'])): ?><?= $accion('en_curso', 'Empezar', 'play') ?><?php endif; ?>
      <?= $accion('hecha', 'Marcar como hecha', 'check') ?>
    <?php endif; ?>
  </div>
  <a class="tarea-fila__cuerpo" href="<?= e(url('/tareas/' . $t['id'])) ?>">
    <span class="lista__titulo"><?= e($t['nombre']) ?><?= !empty($t['pausada']) && $t['estado'] !== 'hecha' ? ' <span class="pausa-insignia pausa-insignia--mini">' . icono('pausa_circulo', 'icono icono--mini') . '<span>En pausa</span></span>' : '' ?><?php if ($etq = etiquetas_tarea_html($t)): ?> <span class="etiquetas-fila"><?= $etq ?></span><?php endif; ?></span>
    <span class="lista__meta">
      <?php if (!$hija && !empty($t['padre_nombre'])): ?><span class="tarea-madre"><?= icono('subtarea', 'icono icono--mini') ?><?= e($t['padre_nombre']) ?></span> · <?php endif; ?>
      <?php if ($conProyecto): ?><?= e(($t['cliente_nombre'] ?? '') ? $t['cliente_nombre'] . ' · ' : '') . e($t['proyecto_nombre'] ?? '') ?> · <?php endif; ?>
      <span class="tipo-mini"><?= icono($t['tipo_icono'] ?? 'tarea', 'icono icono--mini') ?><?= e($t['tipo_nombre'] ?? '') ?></span>
      <?php if (minutos_tarea_total($t) > 0): ?> · <?= e(formato_horas(minutos_tarea_total($t))) ?><?php endif; ?>
      <?php if ((int) ($t['n_hijas'] ?? 0) > 0): ?> · <span class="cuenta-hijas"><?= icono('subtarea', 'icono icono--mini') ?><?= (int) $t['n_hijas_hechas'] ?>/<?= (int) $t['n_hijas'] ?> subtareas</span><?php endif; ?>
      <?php if ((int) ($t['n_sub'] ?? 0) > 0): ?> · <?= (int) $t['n_sub_hechas'] ?>/<?= (int) $t['n_sub'] ?> checklist<?php endif; ?>
      <?php if ($t['fecha']): ?> · <span class="<?= $atrasada ? 'atrasada' : '' ?>"><?= $atrasada ? 'Atrasada: ' : '' ?><?= e(fecha($t['fecha'])) ?><?= $t['hora'] ? ' ' . e(hora($t['hora'])) : '' ?></span><?php endif; ?>
    </span>
  </a>
  <?php if ($mover): ?>
    <?= botones_mover('/tareas/' . $t['id'] . '/mover', $t['nombre'], $mover[0], $mover[1]) ?>
  <?php endif; ?>
</li>
