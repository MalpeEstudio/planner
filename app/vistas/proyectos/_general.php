<?php
// Vista general (Overview de ClickUp): proyectos agrupados por tipo, con progreso por horas,
// inicio y entrega (en rojo si va tarde). Usa el mismo filtro de estado que la lista.
$porTipo = [];
foreach ($proyectos as $pr) {
    $porTipo[(int) $pr['tipo_proyecto_id']][] = $pr;
}
$hoyIso = date('Y-m-d');
?>
<nav class="pestanas pestanas--suaves pestanas--filtro" aria-label="Filtrar proyectos">
  <?php foreach (FILTROS_PROYECTOS as $clave => [$texto]): ?>
    <a class="pestana<?= $clave === $filtro ? ' activa' : '' ?>" href="<?= e(url('/proyectos?' . http_build_query(array_filter(['ver' => $clave, 'tipo' => $tipo['id'] ?? null, 'vista' => 'general'])))) ?>"<?= $clave === $filtro ? ' aria-current="page"' : '' ?>><?= e($texto) ?></a>
  <?php endforeach; ?>
</nav>

<?php if (!$proyectos): ?><section class="tarjeta"><p class="vacio">No hay proyectos aquí.</p></section><?php endif; ?>

<div class="general">
  <?php foreach ($tiposVisual as $tid => $t): if (empty($porTipo[$tid])) { continue; } $lista = $porTipo[$tid]; ?>
    <section class="tarjeta general__tipo">
      <h2 class="general__titulo">
        <?= icono_tipo_html($t) ?>
        <a href="<?= e(url('/proyectos?' . http_build_query(['ver' => $filtro, 'tipo' => $tid, 'vista' => 'general']))) ?>"><?= e($t['nombre']) ?></a>
        <span class="contador"><?= count($lista) ?></span>
      </h2>
      <ul class="general__lista">
        <?php foreach ($lista as $pr):
          $est = (int) $pr['minutos_estimados'];
          $trab = (int) $pr['minutos_trabajados'];
          $tarde = $pr['fecha_entrega'] && $pr['fecha_entrega'] < $hoyIso && $pr['estado'] !== 'terminado';
          $propio = $pr['tipo_clave'] === 'propio'; ?>
          <li class="general__fila">
            <a class="general__nombre" href="<?= e(url('/proyectos/' . $pr['id'])) ?>">
              <span class="lista__titulo"><?= e($pr['nombre']) ?></span>
              <span class="lista__meta"><?= e($pr['cliente_nombre'] ?: 'Sin cliente') ?> · <span class="estado estado--proyecto estado--<?= e($pr['estado']) ?>"><?= e(nombre_estado_proyecto($pr['estado'])) ?></span><?= !empty($pr['pausa_motivo']) ? ' ' . pausa_html(pausa_proyecto($pr), true) : '' ?></span>
            </a>
            <span class="general__progreso">
              <?php if ($propio): ?>
                <span class="ayuda">Tareas propias · <?= e($trab ? formato_horas($trab) : '0 h') ?> trabajadas</span>
              <?php elseif ($est): ?>
                <?= barra_progreso($trab, $est, ($trab ? formato_horas($trab) : '0 h') . ' de ' . formato_horas($est)) ?>
              <?php else: ?>
                <span class="ayuda">Sin horas estimadas</span>
              <?php endif; ?>
            </span>
            <span class="general__fechas">
              <span><span class="ayuda">Inicio</span> <?= $pr['fecha_inicio'] ? e(fecha($pr['fecha_inicio'])) : '—' ?></span>
              <span class="<?= $tarde ? 'atrasada' : '' ?>"><span class="ayuda">Entrega</span> <?= $pr['fecha_entrega'] ? e(fecha($pr['fecha_entrega'])) : '—' ?><?= $tarde ? ' · va tarde' : '' ?></span>
            </span>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endforeach; ?>
</div>
