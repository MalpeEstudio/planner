<?php
$q = fn (array $cambios) => '/kanban?' . http_build_query(array_merge(['ver' => $ver, 'agrupar' => $agrupar], $cambios));
$volver = $q([]);
$total = array_sum(array_map(fn ($c) => count($c['items']), $columnas));
?>
<header class="cabecera">
  <div>
    <h1>Kanban</h1>
    <p class="subtitulo">Todo se mueve con botones. Las flechas ‹ › aparecen cuando hay columnas fuera de la pantalla.</p>
  </div>
</header>

<div class="kanban__opciones">
  <nav class="pestanas" aria-label="Qué ver">
    <a class="pestana<?= $ver === 'tareas' ? ' activa' : '' ?>" href="<?= e(url('/kanban?ver=tareas')) ?>"<?= $ver === 'tareas' ? ' aria-current="page"' : '' ?>>Tareas</a>
    <a class="pestana<?= $ver === 'proyectos' ? ' activa' : '' ?>" href="<?= e(url('/kanban?ver=proyectos')) ?>"<?= $ver === 'proyectos' ? ' aria-current="page"' : '' ?>>Proyectos</a>
  </nav>
  <?php if ($ver === 'tareas'): ?>
    <form method="get" action="<?= e(url('/kanban')) ?>" class="kanban__agrupar">
      <input type="hidden" name="ver" value="tareas">
      <label for="agrupar">Agrupar por</label>
      <select id="agrupar" name="agrupar" data-enviar-al-cambiar><?= opciones(['estado' => 'Estado', 'prioridad' => 'Prioridad', 'proyecto' => 'Proyecto'], $agrupar) ?></select>
      <noscript><button class="boton boton--borde boton--mini" type="submit">Ver</button></noscript>
    </form>
  <?php endif; ?>
</div>

<?php if (!$total): ?><section class="tarjeta"><p class="vacio">No hay <?= $ver ?> que mostrar.</p></section><?php endif; ?>

<div class="desliza" data-desliza>
  <div class="kanban">
    <?php foreach ($columnas as $clave => $col): ?>
      <section class="kanban__columna kanban__columna--<?= e((string) $clave) ?>" aria-labelledby="col-<?= e((string) $clave) ?>">
        <h2 class="kanban__titulo" id="col-<?= e((string) $clave) ?>"><?= e($col['nombre']) ?> <span class="contador"><?= count($col['items']) ?></span></h2>
        <?php if (!empty($col['nota'])): ?><p class="ayuda"><?= e($col['nota']) ?></p><?php endif; ?>
        <?php if (!$col['items']): ?><p class="kanban__vacio">Nada aquí.</p><?php endif; ?>
        <ul class="kanban__tarjetas">
          <?php foreach ($col['items'] as $x): ?>
            <?php if ($ver === 'tareas'): $t = $x; ?>
              <li class="kanban-tarjeta kanban-tarjeta--<?= e($t['estado']) ?>">
                <div class="kanban-tarjeta__cabeza">
                  <a class="kanban-tarjeta__nombre" href="<?= e(url('/tareas/' . $t['id'])) ?>"><?= e($t['nombre']) ?></a>
                  <?= semaforo_html($t['semaforo']) ?>
                </div>
                <span class="lista__meta"><?= e(($t['cliente_nombre'] ? $t['cliente_nombre'] . ' · ' : '') . $t['proyecto_nombre']) ?></span>
                <span class="kanban-tarjeta__etiquetas">
                  <span class="tipo-mini"><?= icono($t['tipo_icono'] ?: 'tarea', 'icono icono--mini') ?><?= e($t['tipo_nombre']) ?></span>
                  <?php if ($t['prioridad'] !== 'normal'): ?><span class="prioridad prioridad--<?= e($t['prioridad']) ?>"><?= e(PRIORIDADES[$t['prioridad']]) ?></span><?php endif; ?>
                  <?php if ($t['hora'] || $t['tipo_clave'] === 'fecha_fija'): ?><span class="etiqueta etiqueta--a-su-hora">Fecha fija</span><?php endif; ?>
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
            <?php else: $p = $x; $r = $p['recuento']; ?>
              <li class="kanban-tarjeta">
                <div class="kanban-tarjeta__cabeza">
                  <a class="kanban-tarjeta__nombre" href="<?= e(url('/proyectos/' . $p['id'])) ?>"><?= e($p['nombre']) ?></a>
                  <?= semaforo_html($p['semaforo']) ?>
                </div>
                <span class="lista__meta"><?= e($p['cliente_nombre'] ?: 'Sin cliente') ?> · <?= e($p['tipo_nombre']) ?></span>
                <span class="contadores">
                  <span><strong><?= $r['por_hacer'] ?></strong> sin hacer</span>
                  <span><strong><?= $r['en_curso'] ?></strong> en curso</span>
                  <span><strong><?= $r['hechas'] ?></strong> hechas</span>
                  <span><strong><?= $r['total'] ?></strong> total<?= $r['sub_total'] ? ' · ' . $r['sub_hechas'] . '/' . $r['sub_total'] . ' subtareas' : '' ?></span>
                </span>
                <span class="lista__meta">
                  <?= $p['fecha_inicio'] ? e(fecha($p['fecha_inicio'])) : 'Sin inicio' ?> → <?= $p['fecha_entrega'] ? e(fecha($p['fecha_entrega'])) : 'sin entrega' ?>
                  <?php if (!$p['semaforo'] && ($p['estado'] === 'terminado' || str_starts_with($p['estado'], 'presupuesto'))): ?> · sin semáforo en este estado<?php endif; ?>
                </span>
                <form method="post" action="<?= e(url('/proyectos/' . $p['id'] . '/estado')) ?>" class="kanban-tarjeta__estado">
                  <?= campo_csrf() ?>
                  <input type="hidden" name="volver" value="<?= e($volver) ?>">
                  <label class="sr" for="ep<?= (int) $p['id'] ?>">Estado de «<?= e($p['nombre']) ?>»</label>
                  <select id="ep<?= (int) $p['id'] ?>" name="estado"><?= opciones(array_map(fn ($e) => $e['nombre'], ESTADOS_PROYECTO), $p['estado']) ?></select>
                  <button class="boton boton--borde boton--mini" type="submit">Cambiar estado</button>
                </form>
              </li>
            <?php endif; ?>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endforeach; ?>
  </div>
</div>
