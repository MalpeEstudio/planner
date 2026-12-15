<?php
const CAL_VISIBLES = 4;
$mesAnt = $mes->modify('-1 month')->format('Y-m');
$mesSig = $mes->modify('+1 month')->format('Y-m');
$qFinde = isset($_GET['finde']) ? '&finde=' . ($verFinde ? '1' : '0') : '';
$volverCal = '/calendario?mes=' . $mes->format('Y-m') . $qFinde;
$diasSemana = array_values(array_filter(orden_dias_semana(), fn ($n) => $verFinde || $n < 6));
$claseItem = function (array $i): string {
    $c = 'cal-item cal-item--' . $i['tipo'];
    if ($i['tipo'] !== 'evento') {
        $c .= ' cal-item--prio-' . $i['prioridad'];
    }
    if ($i['fija']) {
        $c .= ' cal-item--fija';
    }
    if ($i['real']) {
        $c .= ' cal-item--real';
    }
    if (in_array('En curso', $i['etiquetas'], true)) {
        $c .= ' cal-item--activa';
    }
    return $c;
};
$textoItem = function (array $i): string {
    $h = $i['ini'] === null ? 'Todo el día' : hora_de_minutos($i['ini']);
    $dur = $i['tipo'] === 'evento' && $i['ini'] === null ? '' : ' · ' . formato_horas($i['min']);
    return $h . ' ' . $i['nombre'] . $dur . ($i['real'] ? ' (real)' : '');
};
?>
<header class="cabecera">
  <div>
    <h1>Calendario</h1>
    <p class="subtitulo">
      Tareas repartidas en tu horario<?= $gcal ? ' junto a tus eventos de Google' : '' ?>. Los días pasados muestran el tiempo real.
      <?php if (!$gcal): ?><a href="<?= e(url('/ajustes#conexiones')) ?>">Conectar Google Calendar</a>.<?php endif; ?>
    </p>
  </div>
  <div class="acciones">
    <?php if ($gcal): ?><?= boton_accion('/conexiones/google/sincronizar', 'Actualizar calendarios', 'repetir', '', 'boton boton--borde', ['volver' => $volverCal]) ?><?php endif; ?>
  </div>
</header>

<?php if ($gcalError): ?>
  <p class="aviso-fijo aviso-fijo--error">No se ha podido leer Google Calendar: <?= e($gcalError) ?> Se muestran los últimos eventos guardados.</p>
<?php endif; ?>

<section class="tarjeta cal" data-calendario data-volver="<?= e($volverCal) ?>">
  <div class="cal__barra">
    <a class="boton-icono" href="<?= e(url('/calendario?mes=' . $mesAnt . $qFinde)) ?>" aria-label="Mes anterior" title="Mes anterior"><?= icono('izquierda') ?></a>
    <h2 class="cal__mes"><?= e(ucfirst(MESES[(int) $mes->format('n')]) . ' ' . $mes->format('Y')) ?></h2>
    <a class="boton-icono" href="<?= e(url('/calendario?mes=' . $mesSig . $qFinde)) ?>" aria-label="Mes siguiente" title="Mes siguiente"><?= icono('derecha') ?></a>
    <a class="boton boton--texto" href="<?= e(url('/calendario')) ?>">Hoy</a>
    <a class="boton boton--texto cal__finde" href="<?= e(url('/calendario?mes=' . $mes->format('Y-m') . '&finde=' . ($verFinde ? '0' : '1'))) ?>"><?= $verFinde ? 'Ocultar fin de semana' : 'Mostrar fin de semana' ?></a>
  </div>
  <p class="leyenda leyenda--cal">
    <span><i class="muestra muestra--tarea"></i>Tarea (borde: Prioritario, Urgente o Importante)</span>
    <span><i class="muestra muestra--llamada"></i>Llamada</span>
    <span><i class="muestra muestra--evento"></i>Google</span>
    <span><i class="muestra muestra--real"></i>Tiempo real</span>
  </p>
  <p class="ayuda cal__ayuda">En el ordenador puedes arrastrar una tarea a otro día. Si no cabe, se te pide confirmación. También puedes moverla desde «ver día».</p>

  <table class="cal__tabla<?= $verFinde ? '' : ' cal__tabla--sin-finde' ?>">
    <thead>
      <tr><?php foreach ($diasSemana as $n): ?><th scope="col"><span class="cal__dsem-largo"><?= e(DIAS_SEMANA[$n]) ?></span><span class="cal__dsem-corto" aria-hidden="true"><?= e(mb_substr(DIAS_SEMANA[$n], 0, 1)) ?></span></th><?php endforeach; ?></tr>
    </thead>
    <tbody>
      <?php foreach ($semanas as $semana): ?>
        <tr>
          <?php foreach ($semana as $d): ?>
            <?php
            if (!$verFinde && (int) $d->format('N') >= 6) {
                continue;
            }
            $f = $d->format('Y-m-d');
            $items = $dias[$f];
            $fuera = $d->format('m') !== $mes->format('m');
            $pasado = $f < $hoyIso;
            $tareasMin = array_sum(array_map(fn ($i) => $i['tipo'] !== 'evento' ? $i['min'] : 0, $items));
            ?>
            <td class="cal-dia<?= $fuera ? ' cal-dia--fuera' : '' ?><?= $f === $hoyIso ? ' cal-dia--hoy' : '' ?><?= $pasado ? ' cal-dia--pasado' : ' cal-dia--destino' ?>" data-fecha="<?= e($f) ?>">
              <button type="button" class="cal-dia__numero" data-abrir="dia-<?= e($f) ?>" aria-haspopup="dialog" aria-label="Ver el <?= e(fecha($f)) ?><?= $items ? ': ' . count($items) . ' elementos' : '' ?>">
                <span><?= (int) $d->format('j') ?></span>
                <?php if ($tareasMin): ?><span class="cal-dia__total"><?= e(formato_horas($tareasMin)) ?></span><?php endif; ?>
              </button>
              <?php if ($items): ?>
                <span class="cal-dia__puntos" aria-hidden="true"><?php foreach (array_slice($items, 0, 6) as $i): ?><i class="punto punto--<?= $i['tipo'] === 'evento' ? 'evento' : ($i['tipo'] === 'llamada' ? 'llamada' : 'tarea') ?>"></i><?php endforeach; ?></span>
              <?php endif; ?>
              <ul class="cal-dia__lista">
                <?php foreach (array_slice($items, 0, CAL_VISIBLES) as $i): ?>
                  <li class="<?= $claseItem($i) ?>"<?= $i['movible'] ? ' draggable="true" data-tarea="' . (int) $i['tarea_id'] . '"' : '' ?>>
                    <?php if ($i['tarea_id']): ?><a href="<?= e(url('/tareas/' . $i['tarea_id'])) ?>" title="<?= e($textoItem($i)) ?>"><?php endif; ?>
                    <span class="cal-item__hora"><?= $i['ini'] === null ? '' : e(hora_de_minutos($i['ini'])) ?></span><span class="cal-item__nombre"><?= $i['tipo'] === 'evento' ? punto_color($i['color'] ?? null) . ' ' : '' ?><?= e($i['nombre']) ?></span>
                    <?php if ($i['tarea_id']): ?></a><?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
              <?php if (count($items) > CAL_VISIBLES): ?>
                <button type="button" class="cal-dia__mas" data-abrir="dia-<?= e($f) ?>" aria-haspopup="dialog">⋯ ver <?= count($items) - CAL_VISIBLES ?> más</button>
              <?php endif; ?>
            </td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php foreach ($dias as $f => $items): ?>
<div class="hoja hoja--lateral" id="dia-<?= e($f) ?>" role="dialog" aria-modal="true" aria-labelledby="dia-<?= e($f) ?>-t" hidden>
  <div class="hoja__fondo" data-cerrar></div>
  <section class="hoja__panel">
    <div class="hoja__asa" aria-hidden="true"></div>
    <h2 id="dia-<?= e($f) ?>-t"><?= e(fecha_larga(new DateTimeImmutable($f))) ?></h2>
    <?php if (isset($plan['dias'][$f]) && $plan['dias'][$f]['jornada']): $c = $plan['dias'][$f]; ?>
      <p class="ayuda"><?= e(formato_horas($c['tareas'])) ?> de tareas · <?= e(formato_horas($c['eventos'])) ?> de eventos · <?= e(formato_horas($c['sin_usar'])) ?> libres · margen <?= e(formato_horas($c['margen'])) ?></p>
    <?php endif; ?>
    <?php if (!$items): ?><p class="vacio"><?= $f < $hoyIso ? 'No hay tiempo apuntado.' : 'Nada planificado.' ?></p><?php endif; ?>
    <ul class="dia-lista">
      <?php foreach ($items as $i): ?>
        <li class="<?= $claseItem($i) ?> dia-lista__fila">
          <span class="dia-lista__hora"><?= $i['ini'] === null ? 'Todo el día' : e(hora_de_minutos($i['ini']) . '–' . hora_de_minutos($i['fin'])) ?></span>
          <span class="dia-lista__cuerpo">
            <?php if ($i['tarea_id']): ?><a href="<?= e(url('/tareas/' . $i['tarea_id'])) ?>" class="lista__titulo"><?= e($i['nombre']) ?></a><?php else: ?><span class="lista__titulo"><?= $i['tipo'] === 'evento' ? punto_color($i['color'] ?? null) . ' ' : '' ?><?= e($i['nombre']) ?></span><?php endif; ?>
            <span class="lista__meta"><?= e($i['detalle']) ?><?= !$i['real'] && $i['ini'] !== null ? ' · ' . e(formato_horas($i['min'])) : '' ?></span>
            <?php if ($i['etq']): ?><span class="etiquetas-fila"><?php foreach ($i['etq'] as $k => $n): ?><span class="etq etq--<?= e(str_replace('_', '-', $k)) ?>"><?= e($n) ?></span><?php endforeach; ?></span><?php endif; ?>
            <?php if ($i['movible']): ?>
              <form method="post" action="<?= e(url('/tareas/' . $i['tarea_id'] . '/dia')) ?>" class="mover-dia mover-dia--compacto">
                <?= campo_csrf() ?>
                <input type="hidden" name="volver" value="<?= e($volverCal) ?>">
                <label class="sr" for="m<?= e($f) ?>-<?= (int) $i['tarea_id'] ?>">Mover «<?= e($i['nombre']) ?>» a otro día</label>
                <input id="m<?= e($f) ?>-<?= (int) $i['tarea_id'] ?>" type="date" name="fecha" min="<?= e($hoyIso) ?>" value="<?= e($f) ?>" required>
                <button class="boton boton--borde boton--mini" type="submit">Mover a otro día</button>
              </form>
            <?php endif; ?>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
    <p><a class="boton boton--borde" href="<?= e(url('/?dia=' . $f)) ?>">Ver el plan de ese día</a></p>
    <button type="button" class="boton boton--suave boton--ancho" data-cerrar>Cerrar</button>
  </section>
</div>
<?php endforeach; ?>
