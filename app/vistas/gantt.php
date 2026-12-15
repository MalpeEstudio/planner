<?php
$base = ['proyecto' => $sel ?: null, 'desde' => $desde->format('Y-m-d'), 'ampliar' => $ampliar ? 1 : null];
$q = fn (array $c) => '/gantt?' . http_build_query(array_filter(array_merge($base, $c), fn ($v) => $v !== null));
$volver = $q([]);
$hoyCol = (int) $desde->diff(new DateTimeImmutable($hoyIso))->format('%r%a') + 1;
$hoyEnVentana = $hoyCol >= 1 && $hoyCol <= $dias;
$fin = $dias + 1; // columna final (exclusiva) de la pista
$clases = fn (array $c) => 'gs-' . $c['ini'] . ' ge-' . $c['fin'];
$diasLetra = [1 => 'L', 'M', 'X', 'J', 'V', 'S', 'D'];
?>
<header class="cabecera">
  <div>
    <h1>Gantt</h1>
    <p class="subtitulo">Proyectos y sus tareas en el tiempo. Pulsa un proyecto para desplegar sus tareas.</p>
  </div>
</header>

<p class="aviso-fijo solo-movil">El Gantt solo está en el ordenador por ahora. En el móvil usa Hoy, Calendario y Kanban.</p>

<section class="tarjeta gantt-tarjeta solo-escritorio" data-gantt data-volver="<?= e($volver) ?>">
  <div class="gantt__barra">
    <form method="get" action="<?= e(url('/gantt')) ?>" class="gantt__elegir">
      <label class="sr" for="g-p">Proyecto</label>
      <select id="g-p" name="proyecto" data-enviar-al-cambiar>
        <option value="">Todos los proyectos</option>
        <?= opciones(array_column(array_map(fn ($p) => ['id' => $p['id'], 'n' => $p['nombre'] . ($p['cliente_nombre'] ? ' · ' . $p['cliente_nombre'] : '')], $todos), 'n', 'id'), $sel ?: '') ?>
      </select>
      <noscript><button class="boton boton--borde boton--mini" type="submit">Ver</button></noscript>
    </form>
    <a class="boton-icono" href="<?= e(url($q(['desde' => $desde->modify('-1 month')->format('Y-m-d')]))) ?>" aria-label="Mes anterior" title="Mes anterior"><?= icono('izquierda') ?></a>
    <span class="gantt__rango"><?= e(fecha($desde)) ?> – <?= e(fecha($hasta)) ?></span>
    <a class="boton-icono" href="<?= e(url($q(['desde' => $desde->modify('+1 month')->format('Y-m-d')]))) ?>" aria-label="Mes siguiente" title="Mes siguiente"><?= icono('derecha') ?></a>
    <a class="boton boton--texto" href="<?= e(url($q(['desde' => null]))) ?>">Hoy</a>
    <?php if ($ampliar): ?>
      <a class="boton boton--texto" href="<?= e(url($q(['ampliar' => null]))) ?>">Volver a 1 mes</a>
    <?php elseif ($hayMas): ?>
      <a class="boton boton--borde boton--mini" href="<?= e(url($q(['ampliar' => 1]))) ?>">Ampliar hasta el proyecto más largo <?= icono('derecha') ?></a>
    <?php endif; ?>
  </div>
  <p class="leyenda">
    <span><i class="muestra muestra--proyecto"></i>Inicio → entrega</span>
    <span><i class="muestra muestra--prevision"></i>Previsión del plan</span>
    <span><i class="muestra muestra--tarea"></i>Tarea</span>
    <span>◆ Fecha fija</span>
    <span class="ayuda">Arrastra los extremos de un proyecto para cambiar inicio o entrega, o la barra de una tarea para cambiarla de día.</span>
  </p>

  <?php if (!$filas): ?><p class="vacio">No hay proyectos activos.</p><?php endif; ?>

  <div class="gantt" data-dias="<?= $dias ?>" data-desde="<?= e($desde->format('Y-m-d')) ?>">
    <div class="gantt-fila gantt-fila--cabeza" aria-hidden="true">
      <span class="gantt-fila__nombre"></span>
      <?php for ($i = 0; $i < $dias; $i++): $d = $desde->modify("+$i days"); $n = (int) $d->format('N'); ?>
        <span class="gantt-dia gs-<?= $i + 1 ?> ge-<?= $i + 2 ?><?= $n >= 6 ? ' gantt-dia--finde' : '' ?><?= $d->format('Y-m-d') === $hoyIso ? ' gantt-dia--hoy' : '' ?><?= $d->format('j') === '1' ? ' gantt-dia--mes' : '' ?>">
          <?php if ($d->format('j') === '1' || $i === 0): ?><span class="gantt-dia__mes"><?= e(mb_substr(MESES[(int) $d->format('n')], 0, 3)) ?></span><?php endif; ?>
          <span><?= $diasLetra[$n] ?></span><span><?= (int) $d->format('j') ?></span>
        </span>
      <?php endfor; ?>
    </div>

    <?php foreach ($filas as $f): $p = $f['p']; $c = gantt_columnas($f['a'], $f['b'], $desde, $dias); $cp = gantt_columnas($f['a'] ?: $f['previstoB'], $f['previstoB'], $desde, $dias); ?>
      <details class="gantt-proyecto"<?= $sel ? ' open' : '' ?>>
        <summary class="gantt-fila gantt-fila--proyecto">
          <span class="gantt-fila__nombre">
            <span class="gantt-fila__texto">
              <span class="lista__titulo"><?= e($p['nombre']) ?></span>
              <span class="lista__meta"><?= e($p['cliente_nombre'] ?: 'Sin cliente') ?><?= $p['fecha_entrega'] ? ' · entrega ' . e(fecha($p['fecha_entrega'])) : '' ?></span>
            </span>
            <?= semaforo_html($f['semaforo']) ?>
            <a class="boton-icono boton-icono--mini" href="<?= e(url('/proyectos/' . $p['id'] . '#datos')) ?>" aria-label="Editar «<?= e($p['nombre']) ?>»" title="Editar fechas y datos"><?= icono('lapiz') ?></a>
          </span>
          <span class="gantt-pista gs-1 ge-<?= $fin ?>"></span>
          <?php if ($hoyEnVentana): ?><span class="gantt-hoy gs-<?= $hoyCol ?> ge-<?= $hoyCol + 1 ?>"></span><?php endif; ?>
          <?php if ($c && !isset($c['fuera'])): ?>
            <span class="gantt-barra gantt-barra--proyecto <?= $clases($c) ?><?= $f['se_pasa'] ? ' gantt-barra--retraso' : '' ?>" data-proyecto="<?= (int) $p['id'] ?>" data-inicio="<?= e((string) $p['fecha_inicio']) ?>" data-entrega="<?= e((string) $p['fecha_entrega']) ?>" title="<?= e(($p['fecha_inicio'] ? fecha($p['fecha_inicio']) : '¿?') . ' → ' . ($p['fecha_entrega'] ? fecha($p['fecha_entrega']) : '¿?')) ?>">
              <?php if (!$c['corta_ini'] && $p['fecha_inicio']): ?><span class="gantt-asa gantt-asa--ini" data-asa="fecha_inicio" aria-hidden="true"></span><?php endif; ?>
              <?php if (!$c['corta_fin'] && $p['fecha_entrega']): ?><span class="gantt-asa gantt-asa--fin" data-asa="fecha_entrega" aria-hidden="true"></span><?php endif; ?>
            </span>
          <?php endif; ?>
          <?php if ($cp && !isset($cp['fuera'])): ?>
            <span class="gantt-barra gantt-barra--prevision <?= $clases($cp) ?>" title="Previsión del plan: termina el <?= e(fecha($f['previstoB'])) ?><?= $f['se_pasa'] ? ', después de la entrega' : '' ?>"></span>
          <?php endif; ?>
          <?php if (($c['corta_fin'] ?? false) || (($c['fuera'] ?? '') === 'despues') || ($cp['corta_fin'] ?? false)): ?>
            <a class="gantt-sale gs-<?= $dias ?> ge-<?= $fin ?>" href="<?= e(url($q(['ampliar' => 1]))) ?>" aria-label="Ampliar la vista hasta el final de «<?= e($p['nombre']) ?>»" title="Sigue después: ampliar">›</a>
          <?php endif; ?>
          <?php if (($c['corta_ini'] ?? false) || (($c['fuera'] ?? '') === 'antes')): ?>
            <a class="gantt-sale gantt-sale--antes gs-1 ge-2" href="<?= e(url($q(['desde' => (new DateTimeImmutable((string) ($f['a'] ?: $hoyIso)))->modify('first day of this month')->format('Y-m-d')]))) ?>" aria-label="Ver desde el inicio de «<?= e($p['nombre']) ?>»" title="Empieza antes">‹</a>
          <?php endif; ?>
        </summary>

        <?php
        $pendientes = array_filter($f['tareas'], fn ($x) => $x['t']['estado'] !== 'hecha');
        $hechas = array_filter($f['tareas'], fn ($x) => $x['t']['estado'] === 'hecha');
        $filaTarea = function (array $x) use ($desde, $dias, $fin, $hoyEnVentana, $hoyCol, $clases) {
            $t = $x['t'];
            $c = gantt_columnas($x['a'], $x['b'], $desde, $dias);
            $movible = $t['estado'] === 'por_hacer' && empty($t['fecha_fija']);
            ob_start(); ?>
            <div class="gantt-fila gantt-fila--tarea gantt-fila--<?= e($t['estado']) ?>">
              <span class="gantt-fila__nombre"><a href="<?= e(url('/tareas/' . $t['id'])) ?>"><?= $x['fija'] ? '◆ ' : '' ?><?= e($t['nombre']) ?></a></span>
              <span class="gantt-pista gs-1 ge-<?= $fin ?>"></span>
              <?php if ($hoyEnVentana): ?><span class="gantt-hoy gs-<?= $hoyCol ?> ge-<?= $hoyCol + 1 ?>"></span><?php endif; ?>
              <?php if ($c && !isset($c['fuera'])): ?>
                <span class="gantt-barra gantt-barra--tarea gantt-barra--prio-<?= e($t['prioridad']) ?> <?= $clases($c) ?><?= $movible ? ' gantt-barra--movible' : '' ?>"<?= $movible ? ' data-tarea="' . (int) $t['id'] . '" data-fecha="' . e((string) $x['a']) . '"' : '' ?> title="<?= e($t['nombre'] . ': ' . fecha($x['a']) . ($x['b'] !== $x['a'] ? ' – ' . fecha($x['b']) : '')) ?>"></span>
              <?php elseif (!$c): ?>
                <span class="gantt-nota gs-1 ge-<?= $fin ?>"><?= $t['estado'] === 'hecha' ? 'Sin tiempo apuntado' : 'Fuera del plan (proyecto sin planificar o sin horas)' ?></span>
              <?php endif; ?>
            </div>
            <?php return ob_get_clean();
        };
        ?>
        <?php foreach ($pendientes as $x): ?><?= $filaTarea($x) ?><?php endforeach; ?>
        <?php if (!$pendientes): ?><div class="gantt-fila gantt-fila--tarea"><span class="gantt-fila__nombre vacio">Sin tareas pendientes</span></div><?php endif; ?>
        <?php if ($hechas): ?>
          <details class="gantt-finalizadas">
            <summary class="gantt-fila gantt-fila--tarea"><span class="gantt-fila__nombre">Tareas finalizadas (<?= count($hechas) ?>)</span></summary>
            <?php foreach ($hechas as $x): ?><?= $filaTarea($x) ?><?php endforeach; ?>
          </details>
        <?php endif; ?>
      </details>
    <?php endforeach; ?>
  </div>
</section>
