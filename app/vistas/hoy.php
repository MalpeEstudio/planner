<?php
$esHoy = $dia === $hoyIso;
$pasado = $dia < $hoyIso;
$anterior = $diaFecha->modify('-1 day')->format('Y-m-d');
$siguiente = $diaFecha->modify('+1 day')->format('Y-m-d');
$nTareas = count(array_filter($items, fn ($i) => $i['tipo'] === 'tarea'));
$nLlamadas = count(array_filter($items, fn ($i) => $i['tipo'] === 'llamada'));
$volver = $esHoy ? '/' : '/?dia=' . $dia;
$tramoTexto = $tramos ? implode(' y ', array_map(fn ($t) => hora($t['inicio']) . '–' . hora($t['fin']), $tramos)) : '';
?>
<header class="cabecera">
  <div>
    <h1><?= e(fecha_larga($diaFecha)) ?></h1>
    <p class="subtitulo">
      <?php if ($tramoTexto && es_laborable($diaFecha)): ?>
        Jornada <?= e($tramoTexto) ?> · <?= e(formato_horas($capacidad['jornada'])) ?>
      <?php else: ?>
        No es día laborable según tu horario y tus festivos.
      <?php endif; ?>
      <?php if ($esHoy && $hechasHoy): ?> · <?= $hechasHoy ?> <?= $hechasHoy === 1 ? 'tarea hecha' : 'tareas hechas' ?><?php endif; ?>
    </p>
  </div>
  <div class="acciones">
    <a class="boton boton--borde" href="<?= e(url('/llamadas/nueva')) ?>"><?= icono('telefono') ?><span>Llamada</span></a>
    <a class="boton boton--principal" href="<?= e(url('/tareas/nueva')) ?>"><?= icono('mas') ?><span>Tarea</span></a>
  </div>
</header>

<?php if ($gcalError): ?>
  <p class="aviso-fijo aviso-fijo--error">No se ha podido leer Google Calendar: <?= e($gcalError) ?> Se usan los últimos eventos guardados. <a href="<?= e(url('/ajustes#conexiones')) ?>">Revisar la conexión</a>.</p>
<?php endif; ?>

<?php if ($perfilVacio): ?>
<section class="tarjeta tarjeta--aviso">
  <h2>Primer paso: el perfil de empresa</h2>
  <p>Los presupuestos y propuestas tomarán de ahí el nombre, el NIF, los logos y las cuentas bancarias.</p>
  <p><a class="boton boton--principal" href="<?= e(url('/perfil')) ?>">Completar el perfil</a></p>
</section>
<?php endif; ?>

<div class="hoy">
  <div class="hoy__principal">
    <section class="tarjeta plan" id="plan">
      <div class="plan__cabeza">
        <h2>Plan del día</h2>
        <nav class="plan__nav" aria-label="Cambiar de día">
          <a class="boton-icono" href="<?= e(url('/?dia=' . $anterior)) ?>" aria-label="Día anterior" title="Día anterior"><?= icono('izquierda') ?></a>
          <span class="plan__dia"><?= e(fecha($dia)) ?><?= $esHoy ? ' · hoy' : '' ?></span>
          <a class="boton-icono" href="<?= e(url('/?dia=' . $siguiente)) ?>" aria-label="Día siguiente" title="Día siguiente"><?= icono('derecha') ?></a>
          <?php if (!$esHoy): ?><a class="boton boton--texto" href="<?= e(url('/')) ?>">Volver a hoy</a><?php endif; ?>
        </nav>
      </div>
      <p class="plan__resumen">
        <?php if (!$items): ?>
          <?= $pasado ? 'No hay tiempo apuntado este día.' : 'Nada planificado este día.' ?>
        <?php else: ?>
          <?= $nTareas ?> <?= $nTareas === 1 ? 'tarea' : 'tareas' ?><?= $nLlamadas ? ' y ' . $nLlamadas . ($nLlamadas === 1 ? ' llamada' : ' llamadas') : '' ?>.
          <?php if ($esHoy): ?><?= $noCaben ? 'No cabe todo lo que tenía fecha de hoy: mira abajo qué pasa a otro día.' : 'Cabe todo dentro de tu horario.' ?><?php endif; ?>
          <?php if ($pasado): ?>Tiempo real del cronómetro.<?php endif; ?>
        <?php endif; ?>
      </p>
      <ol class="plan__lista">
        <?php foreach ($items as $i): ?>
          <?php
          $clases = 'plan-fila plan-fila--' . $i['tipo'] . ($i['real'] ? ' plan-fila--real' : '') . (in_array('En curso', $i['etiquetas'], true) ? ' plan-fila--activa' : '');
          $horaTexto = $i['ini'] === null ? 'Todo el día' : hora_de_minutos($i['ini']) . ' – ' . hora_de_minutos($i['fin']);
          ?>
          <li class="<?= $clases ?>">
            <span class="plan-fila__hora"><?= e($horaTexto) ?></span>
            <span class="plan-fila__cuerpo">
              <?php if ($i['tarea_id']): ?>
                <a class="plan-fila__nombre" href="<?= e(url('/tareas/' . $i['tarea_id'])) ?>"><?= e($i['nombre']) ?></a>
              <?php else: ?>
                <span class="plan-fila__nombre"><?= $i['tipo'] === 'evento' ? punto_color($i['color'] ?? null) . ' ' : '' ?><?= e($i['nombre']) ?></span>
              <?php endif; ?>
              <span class="plan-fila__detalle"><?= e($i['detalle']) ?><?= !$i['real'] && $i['tipo'] !== 'evento' ? ' · ' . e(formato_horas($i['min'])) : '' ?></span>
              <?php if ($i['etiquetas'] || ($i['prioridad'] !== 'normal' && $i['tipo'] !== 'evento')): ?>
                <span class="plan-fila__etiquetas">
                  <?php if ($i['prioridad'] !== 'normal' && $i['tipo'] !== 'evento'): ?><span class="prioridad prioridad--<?= e($i['prioridad']) ?>"><?= e(PRIORIDADES[$i['prioridad']]) ?></span><?php endif; ?>
                  <?php foreach ($i['etiquetas'] as $et): ?><span class="etiqueta etiqueta--<?= e(strtolower(str_replace(' ', '-', $et))) ?>"><?= e($et) ?></span><?php endforeach; ?>
                </span>
              <?php endif; ?>
            </span>
            <?php if ($esHoy && !$i['real'] && $i['tarea_id']): ?>
              <span class="plan-fila__acciones">
                <?php if (($i['estado'] ?? '') === 'en_curso'): ?>
                  <?= boton_accion('/tareas/' . $i['tarea_id'] . '/estado', 'Pausar «' . $i['nombre'] . '»', 'pausa', '', 'boton-icono boton-icono--activo', ['estado' => 'por_hacer', 'volver' => $volver]) ?>
                <?php else: ?>
                  <?= boton_accion('/tareas/' . $i['tarea_id'] . '/estado', 'Empezar «' . $i['nombre'] . '»', 'play', '', 'boton-icono', ['estado' => 'en_curso', 'volver' => $volver]) ?>
                <?php endif; ?>
                <?= boton_accion('/tareas/' . $i['tarea_id'] . '/estado', 'Marcar «' . $i['nombre'] . '» como hecha', 'check', '', 'boton-icono', ['estado' => 'hecha', 'volver' => $volver]) ?>
              </span>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
        <?php if (!$pasado && $capacidad['margen'] > 0): ?>
          <li class="plan-fila plan-fila--margen">
            <span class="plan-fila__hora"><?= e(formato_horas($capacidad['margen'])) ?></span>
            <span class="plan-fila__cuerpo">
              <span class="plan-fila__nombre">Margen para imprevistos y llamadas</span>
              <span class="plan-fila__detalle">El <?= (int) ajuste('margen_diario') ?> % del tiempo libre del día. Se cambia en Ajustes.</span>
            </span>
          </li>
        <?php endif; ?>
      </ol>
    </section>

    <?php if ($noCaben): ?>
    <section class="tarjeta tarjeta--atrasadas">
      <h2>No cabe hoy <span class="contador"><?= count($noCaben) ?></span></h2>
      <p class="ayuda">Tenían fecha de hoy o estaban atrasadas. El plan las continúa en los próximos días; puedes moverlas desde su ficha o en el Calendario.</p>
      <ul class="lista">
        <?php foreach ($noCaben as $t): ?>
          <li class="lista__fila">
            <a class="lista__crece" href="<?= e(url('/tareas/' . $t['id'])) ?>">
              <span class="lista__titulo"><?= e($t['nombre']) ?></span>
              <span class="lista__meta"><?= e(($t['cliente_nombre'] ? $t['cliente_nombre'] . ' · ' : '') . $t['proyecto_nombre']) ?> · quedan <?= e(formato_horas($t['restantes'])) ?><?= $t['fecha'] < $hoyIso ? ' · atrasada desde el ' . e(fecha($t['fecha'])) : '' ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <?php if ($sinHueco): ?>
    <section class="tarjeta tarjeta--atrasadas">
      <h2>Sin hueco en el próximo año <span class="contador"><?= count($sinHueco) ?></span></h2>
      <p class="ayuda">No hay horario libre suficiente para estas tareas. Revisa el horario laboral o las horas estimadas.</p>
      <ul class="lista-simple">
        <?php foreach ($sinHueco as $t): ?><li><a href="<?= e(url('/tareas/' . $t['id'])) ?>"><?= e($t['nombre']) ?></a></li><?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <?php if (!$hayProyectos && !$items): ?>
    <section class="tarjeta">
      <h2>Para empezar</h2>
      <p>Da de alta un <a href="<?= e(url('/clientes/nuevo')) ?>">cliente</a> y crea un <a href="<?= e(url('/proyectos/nuevo')) ?>">proyecto</a> a partir de sus servicios: sus tareas se repartirán solas en tu horario.</p>
    </section>
    <?php endif; ?>
  </div>

  <aside class="hoy__lateral">
    <?php if ($esHoy && $enCursoHoy): $seg = segundos_reales((int) $enCursoHoy['id']); ?>
    <section class="tarjeta en-curso">
      <span class="etiqueta etiqueta--en-curso">En curso</span>
      <a class="en-curso__nombre" href="<?= e(url('/tareas/' . $enCursoHoy['id'])) ?>"><?= e($enCursoHoy['nombre']) ?></a>
      <span class="lista__meta"><?= e(($enCursoHoy['cliente_nombre'] ? $enCursoHoy['cliente_nombre'] . ' · ' : '') . $enCursoHoy['proyecto_nombre']) ?></span>
      <div class="en-curso__tiempos">
        <div><span class="en-curso__cifra" data-cronometro="<?= $seg ?>"><?= e(reloj($seg)) ?></span><span>trabajado</span></div>
        <div><span class="en-curso__cifra"><?= e(formato_horas((int) $enCursoHoy['minutos_estimados'])) ?></span><span>estimado</span></div>
      </div>
      <div class="acciones">
        <?= boton_accion('/tareas/' . $enCursoHoy['id'] . '/estado', 'Pausar', 'pausa', '', 'boton boton--borde', ['estado' => 'por_hacer', 'volver' => '/']) ?>
        <?= boton_accion('/tareas/' . $enCursoHoy['id'] . '/estado', 'Finalizar tarea', 'check', '', 'boton boton--principal', ['estado' => 'hecha', 'volver' => '/']) ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if (!$pasado): ?>
    <section class="tarjeta">
      <h2>Capacidad <?= $esHoy ? 'de hoy' : 'de ese día' ?></h2>
      <dl class="capacidad">
        <dt>Jornada<?= $esHoy ? ' (lo que queda)' : '' ?></dt><dd><?= e(formato_horas($capacidad['libre'] + $capacidad['eventos'])) ?></dd>
        <dt>Eventos de Google</dt><dd><?= e(formato_horas($capacidad['eventos'])) ?></dd>
        <dt>Tareas</dt><dd><?= e(formato_horas(max(0, $capacidad['tareas'] - $llamadasMin))) ?></dd>
        <dt>Llamadas</dt><dd><?= e(formato_horas($llamadasMin)) ?></dd>
        <dt>Margen</dt><dd><?= e(formato_horas($capacidad['margen'])) ?></dd>
        <dt>Libre</dt><dd><?= e(formato_horas($capacidad['sin_usar'])) ?></dd>
      </dl>
    </section>
    <?php endif; ?>

    <section class="tarjeta mini-mes">
      <?php
      $mesAnt = $mesIni->modify('-1 month')->format('Y-m-d');
      $mesSig = $mesIni->modify('+1 month')->format('Y-m-d');
      $semanas = semanas_mes($mesIni);
      ?>
      <div class="mini-mes__cabeza">
        <a class="boton-icono" href="<?= e(url('/?dia=' . $mesAnt)) ?>" aria-label="Mes anterior" title="Mes anterior"><?= icono('izquierda') ?></a>
        <h2><?= e(ucfirst(MESES[(int) $mesIni->format('n')]) . ' ' . $mesIni->format('Y')) ?></h2>
        <a class="boton-icono" href="<?= e(url('/?dia=' . $mesSig)) ?>" aria-label="Mes siguiente" title="Mes siguiente"><?= icono('derecha') ?></a>
      </div>
      <table class="mini-mes__tabla">
        <thead><tr><?php foreach (orden_dias_semana() as $n): ?><th scope="col" abbr="<?= e(DIAS_SEMANA[$n]) ?>"><?= e(mb_substr(DIAS_SEMANA[$n], 0, 1)) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ($semanas as $semana): ?>
            <tr>
              <?php foreach ($semana as $d): $f = $d->format('Y-m-d'); $pt = $puntos[$f] ?? []; ?>
                <td>
                  <a class="mini-dia<?= $f === $hoyIso ? ' mini-dia--hoy' : '' ?><?= $f === $dia ? ' mini-dia--elegido' : '' ?><?= $d->format('m') !== $mesIni->format('m') ? ' mini-dia--fuera' : '' ?>" href="<?= e(url('/?dia=' . $f)) ?>"<?= $f === $dia ? ' aria-current="date"' : '' ?>>
                    <span><?= (int) $d->format('j') ?></span>
                    <span class="mini-dia__puntos" aria-hidden="true"><?= !empty($pt['tareas']) ? '<i class="punto punto--tarea"></i>' : '' ?><?= !empty($pt['eventos']) ? '<i class="punto punto--evento"></i>' : '' ?></span>
                  </a>
                </td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <p class="leyenda"><span><i class="punto punto--tarea"></i>Tareas</span><span><i class="punto punto--evento"></i>Google</span></p>
    </section>

    <?php if ($entregas): ?>
    <section class="tarjeta">
      <h2>Entregas próximas</h2>
      <ul class="lista">
        <?php foreach ($entregas as $p): $tarde = $p['fecha_entrega'] < $hoyIso; ?>
          <li class="lista__fila">
            <a class="lista__crece" href="<?= e(url('/proyectos/' . $p['id'])) ?>">
              <span class="lista__titulo"><?= e($p['nombre']) ?></span>
              <span class="lista__meta"><?= e($p['cliente_nombre'] ?? '') ?> · <span class="<?= $tarde ? 'atrasada' : '' ?>"><?= $tarde ? 'Pasada: ' : '' ?><?= e(fecha($p['fecha_entrega'])) ?></span></span>
            </a>
            <?= semaforo_html($p['semaforo']) ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>
  </aside>
</div>
