<?php
// Hoy, siguiendo la maqueta «Hoy» (escritorio) y «Hoy móvil».
$esHoy = $dia === $hoyIso;
$pasado = $dia < $hoyIso;
$diaAnterior = $diaFecha->modify('-1 day')->format('Y-m-d');
$diaSiguiente = $diaFecha->modify('+1 day')->format('Y-m-d');
$nTareas = count(array_filter($items, fn ($i) => $i['tipo'] === 'tarea'));
$nLlamadas = count(array_filter($items, fn ($i) => $i['tipo'] === 'llamada'));
$volver = $esHoy ? '/' : '/?dia=' . $dia;
$tramoTexto = $tramos ? implode(' y ', array_map(fn ($t) => hora($t['inicio']) . '–' . hora($t['fin']), $tramos)) : '';
$laborable = $tramoTexto && es_laborable($diaFecha);
$mesTexto = $mesIni->format('Y-m');
$plural = fn (int $n, string $uno, string $varios) => $n . ' ' . ($n === 1 ? $uno : $varios);
$textoHoyToca = $plural($nTareas, 'tarea', 'tareas') . ($nLlamadas ? ' y ' . $plural($nLlamadas, 'llamada', 'llamadas') : '');

/** Barra horizontal en SVG (la CSP no deja estilos en línea). $partes: [[clase, minutos, texto]]. */
$barra = function (array $partes, string $clase, string $etiqueta): string {
    $total = max(1, array_sum(array_column($partes, 1)));
    $x = 0.0;
    $rects = '';
    foreach ($partes as [$c, $min]) {
        if ($min <= 0) {
            continue;
        }
        $w = $min / $total * 100;
        $rects .= '<rect class="' . e($c) . '" x="' . round($x, 3) . '" y="0" width="' . round($w, 3) . '" height="10"/>';
        $x += $w;
    }
    return '<svg class="' . e($clase) . '" viewBox="0 0 100 10" preserveAspectRatio="none" role="img" aria-label="' . e($etiqueta) . '">' . $rects . '</svg>';
};

/** Clase de la fila del plan según lo que es. */
$claseFila = function (array $i): string {
    if ($i['tipo'] === 'evento') {
        return 'evento';
    }
    if ($i['real']) {
        return 'hecha';
    }
    if (in_array('En curso', $i['etiquetas'], true)) {
        return 'activa';
    }
    return $i['tipo'] === 'llamada' ? 'llamada' : 'tarea';
};
?>
<header class="cabecera hoy-cabecera">
  <div>
    <h1><?= e(fecha_larga($diaFecha)) ?></h1>
    <p class="subtitulo">
      <?php if ($laborable): ?>
        Jornada <?= e($tramoTexto) ?> · <?= e(formato_horas($capacidad['jornada'])) ?>
      <?php else: ?>
        No es día laborable según tu horario y tus festivos.
      <?php endif; ?>
      <?php if ($esHoy && $jornadaInicio): ?> · iniciada a las <?= e($jornadaInicio) ?><?php endif; ?>
      <?php if ($esHoy && $jornadaFin): ?> · <strong>finalizada a las <?= e($jornadaFin) ?></strong><?php endif; ?>
    </p>
  </div>
  <div class="acciones">
    <a class="boton boton--principal solo-escritorio" href="<?= e(url('/tareas/nueva')) ?>"><?= icono('mas') ?><span>Nueva tarea</span></a>
    <a class="boton boton--borde solo-escritorio" href="<?= e(url('/clientes/nuevo')) ?>"><?= icono('mas') ?><span>Nuevo cliente</span></a>
    <?php if ($esHoy && $jornadaFin): ?>
      <?= boton_accion('/jornada/reanudar', 'Reanudar jornada', 'play', '', 'boton boton--oscuro-borde') ?>
    <?php elseif ($esHoy): ?>
      <?= boton_accion('/jornada/finalizar', 'Finalizar jornada', '', '¿Das por terminada la jornada de hoy? Se para el cronómetro y lo que quedaba pasa a los próximos días.', 'boton boton--oscuro-borde') ?>
    <?php endif; ?>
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

<?php if ($esHoy): ?>
<?php ob_start(); ?>
  <div class="resumen__bloque">
    <h2 class="resumen__titulo">Hoy toca</h2>
    <p><?= $items ? e($textoHoyToca) . '.' : 'Nada planificado.' ?>
      <?php if ($jornadaFin): ?>Jornada finalizada: lo que quedaba pasa a los próximos días.<?php elseif ($items): ?><?= $noCaben ? 'No cabe todo dentro de tu horario.' : 'Cabe todo dentro de tu horario.' ?><?php endif; ?></p>
  </div>
  <div class="resumen__bloque">
    <h2 class="resumen__titulo"><?= $anterior && $anterior['fecha'] === $diaAnterior ? 'Ayer' : 'Último día' ?></h2>
    <?php if ($anterior): ?>
      <p><?= $anterior['fecha'] !== $diaAnterior ? e(ucfirst(fecha_larga(new DateTimeImmutable($anterior['fecha'])))) . ': ' : '' ?><?= $anterior['fecha'] !== $diaAnterior ? 'terminaste' : 'Terminaste' ?> <?= e($plural($anterior['hechas'], 'tarea', 'tareas')) ?> y trabajaste <?= e(formato_horas($anterior['minutos'])) ?>.
        <?= $anterior['sin_acabar'] ? 'Quedaron ' . $anterior['sin_acabar'] . ' sin acabar.' : 'No quedó nada a medias.' ?></p>
    <?php else: ?>
      <p>Todavía no hay tiempo apuntado.</p>
    <?php endif; ?>
  </div>
  <div class="resumen__bloque">
    <h2 class="resumen__titulo">Movido</h2>
    <p>
      <?php if (!$atrasadas && !$noCaben): ?>Nada se ha movido.<?php endif; ?>
      <?php if ($atrasadas): ?><?= e($plural($atrasadas, 'tarea atrasada pasa', 'tareas atrasadas pasan')) ?> a hoy.<?php endif; ?>
      <?php if ($noCaben): ?><?= e($plural(count($noCaben), 'no cabe hoy y sigue', 'no caben hoy y siguen')) ?> otro día. <a href="#no-cabe">Ver por qué</a><?php endif; ?>
    </p>
  </div>
<?php $resumen = ob_get_clean(); ?>
<section class="tarjeta resumen solo-escritorio" aria-label="Resumen del día"><?= $resumen ?></section>
<details class="tarjeta resumen-movil solo-movil">
  <summary>Resumen de hoy: <?= $items ? e($textoHoyToca) : 'nada planificado' ?></summary>
  <div class="resumen"><?= $resumen ?></div>
</details>
<?php endif; ?>

<div class="hoy">
  <div class="hoy__principal">
    <section class="tarjeta plan" id="plan" aria-labelledby="plan-titulo">
      <div class="plan__cabeza">
        <h2 id="plan-titulo">Plan del día</h2>
        <nav class="plan__nav" aria-label="Cambiar de día">
          <a class="boton-icono" href="<?= e(url('/?dia=' . $diaAnterior)) ?>" aria-label="Día anterior" title="Día anterior"><?= icono('izquierda') ?></a>
          <span class="plan__dia">
            <span class="plan__dia-nombre"><?= e(ucfirst(fecha_larga($diaFecha))) ?></span>
            <span class="plan__dia-chip"><?= $esHoy ? 'Hoy' : ($pasado ? 'Día pasado' : 'Día futuro') ?></span>
          </span>
          <a class="boton-icono" href="<?= e(url('/?dia=' . $diaSiguiente)) ?>" aria-label="Día siguiente" title="Día siguiente"><?= icono('derecha') ?></a>
          <?php if (!$esHoy): ?><a class="boton boton--borde boton--mini" href="<?= e(url('/')) ?>">Volver a hoy</a><?php endif; ?>
        </nav>
      </div>
      <?php if (!$items): ?>
        <p class="vacio"><?= $pasado ? 'No hay tiempo apuntado este día.' : 'Nada planificado este día.' ?></p>
      <?php endif; ?>
      <ol class="plan__lista">
        <?php foreach ($items as $i): $clase = $claseFila($i); ?>
          <li class="plan-fila plan-fila--<?= $clase ?>">
            <span class="plan-fila__hora"><?= $i['ini'] === null ? 'Todo el día' : e(hora_de_minutos($i['ini']) . ' – ' . hora_de_minutos($i['fin'])) ?></span>
            <span class="plan-fila__cuerpo">
              <?php if ($i['tarea_id']): ?>
                <a class="plan-fila__nombre" href="<?= e(url('/tareas/' . $i['tarea_id'])) ?>"><?= e($i['nombre']) ?></a>
              <?php else: ?>
                <span class="plan-fila__nombre"><?= $i['tipo'] === 'evento' ? punto_color($i['color'] ?? null) . ' ' : '' ?><?= e($i['nombre']) ?></span>
              <?php endif; ?>
              <span class="plan-fila__detalle"><?= e($i['detalle']) ?><?= !$i['real'] && $i['tipo'] !== 'evento' ? ' · ' . e(formato_horas($i['min'])) : '' ?></span>
            </span>
            <?php if ($i['etiquetas'] || $i['etq']): ?>
              <span class="plan-fila__etiquetas">
                <?php foreach ($i['etiquetas'] as $et): ?><?= etiqueta_estado_html($et) ?><?php endforeach; ?>
                <?php foreach ($i['etq'] as $k => $n): ?><span class="etq etq--<?= e(str_replace('_', '-', $k)) ?>"><?= e($n) ?></span><?php endforeach; ?>
              </span>
            <?php endif; ?>
            <?php if ($i['tarea_id'] && !$i['real']): ?>
              <span class="plan-fila__acciones">
                <?php if ($esHoy && !$jornadaFin && $clase === 'tarea'): ?>
                  <?= boton_accion('/tareas/' . $i['tarea_id'] . '/estado', 'Empezar «' . $i['nombre'] . '»', 'play', '', 'boton-icono', ['estado' => 'en_curso', 'volver' => $volver]) ?>
                <?php endif; ?>
                <a class="boton-icono" href="<?= e(url('/tareas/' . $i['tarea_id'] . '#datos')) ?>" aria-label="Editar «<?= e($i['nombre']) ?>»" title="Editar"><?= icono('lapiz') ?></a>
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

    <?php if (!empty($pausas)): ?>
    <section class="tarjeta tarjeta--pausas" id="en-pausa">
      <h2><?= icono('pausa_circulo') ?> En pausa <span class="contador"><?= count($pausas) ?></span></h2>
      <p class="ayuda">Esperando al cliente: fuera del reparto. Al reanudar vuelven al plan según su urgencia.</p>
      <ul class="lista">
        <?php foreach ($pausas as $pa): $pr = $pa['proyecto']; ?>
          <li class="lista__fila pausa-fila">
            <a class="lista__crece" href="<?= e(url('/proyectos/' . $pr['id'] . '#pausas')) ?>">
              <span class="lista__titulo"><?= e($pa['tipo'] === 'servicio' ? $pa['servicio']['nombre'] . ' · ' . $pr['nombre'] : $pr['nombre']) ?></span>
              <span class="lista__meta"><?= e($pr['cliente_nombre'] ? $pr['cliente_nombre'] . ' · ' : '') ?><?= pausa_html($pa['pausa']) ?> · <?= e(formato_horas($pa['minutos'])) ?> paradas<?= $pa['pausa']['nota'] ? ' · ' . e($pa['pausa']['nota']) : '' ?></span>
            </a>
            <?php if ($pa['pausa']['por_estado']): ?>
              <a class="boton boton--borde boton--mini" href="<?= e(url('/proyectos/' . $pr['id'])) ?>">Cambiar estado</a>
            <?php else: ?>
              <?= boton_accion(($pa['tipo'] === 'proyecto' ? '/proyectos/' . $pr['id'] : '/proyecto-servicios/' . $pa['servicio']['id']) . '/reanudar', 'Reanudar', 'play', '', 'boton boton--borde boton--mini', ['volver' => $volver]) ?>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <?php if ($noCaben): ?>
    <section class="tarjeta tarjeta--atrasadas" id="no-cabe">
      <h2>No cabe hoy <span class="contador"><?= count($noCaben) ?></span></h2>
      <p class="ayuda">Tenían fecha de hoy o estaban atrasadas. El plan las continúa en los próximos días; puedes moverlas desde su ficha o en el Calendario.</p>
      <ul class="lista">
        <?php foreach ($noCaben as $t): ?>
          <li class="lista__fila">
            <a class="lista__crece" href="<?= e(url('/tareas/' . $t['id'])) ?>">
              <span class="lista__titulo"><?= e($t['nombre']) ?> <?= etiquetas_tarea_html($t) ?></span>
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

    <section class="tarjeta mes" aria-labelledby="mes-titulo">
      <?php
      $mesAnt = $mesIni->modify('-1 month')->format('Y-m');
      $mesSig = $mesIni->modify('+1 month')->format('Y-m');
      $qDia = $esHoy ? '' : 'dia=' . $dia . '&';
      ?>
      <div class="mes__cabeza">
        <h2 id="mes-titulo"><?= e(ucfirst(MESES[(int) $mesIni->format('n')]) . ' ' . $mesIni->format('Y')) ?></h2>
        <div class="mes__flechas">
          <a class="boton-icono" href="<?= e(url('/?' . $qDia . 'mes=' . $mesAnt . '#mes-titulo')) ?>" aria-label="Mes anterior" title="Mes anterior"><?= icono('izquierda') ?></a>
          <a class="boton-icono" href="<?= e(url('/?' . $qDia . 'mes=' . $mesSig . '#mes-titulo')) ?>" aria-label="Mes siguiente" title="Mes siguiente"><?= icono('derecha') ?></a>
        </div>
      </div>
      <p class="ayuda solo-movil">Toca un día para ver su plan.</p>
      <div class="mes__rejilla" role="list">
        <?php foreach (orden_dias_semana() as $n): ?>
          <span class="mes__semana" aria-hidden="true"><span class="solo-escritorio"><?= e(mb_substr(DIAS_SEMANA[$n], 0, 3)) ?></span><span class="solo-movil"><?= e(mb_strtoupper(mb_substr(DIAS_SEMANA[$n], 0, 1))) ?></span></span>
        <?php endforeach; ?>
        <?php foreach ($semanas as $w => $semana): ?>
          <?php foreach ($semana as $c => $d):
            $f = $d->format('Y-m-d');
            $lista = $diasMes[$f] ?? [];
            $nT = count(array_filter($lista, fn ($i) => $i['tipo'] !== 'evento'));
            $fuera = $d->format('m') !== $mesIni->format('m');
            $clases = 'mes-dia' . ($f === $hoyIso ? ' mes-dia--hoy' : '') . ($f === $dia ? ' mes-dia--elegido' : '') . ($fuera ? ' mes-dia--fuera' : '')
                . ($c >= 4 ? ' mes-dia--derecha' : '') . ($w >= 3 ? ' mes-dia--arriba' : '');
            $etiqueta = (int) $d->format('j') . ' de ' . MESES[(int) $d->format('n')] . ($nT ? ': ' . $plural($nT, 'tarea', 'tareas') : '');
          ?>
            <div class="<?= $clases ?>" role="listitem">
              <a class="mes-dia__boton" href="<?= e(url('/?dia=' . $f . '#plan')) ?>" aria-label="<?= e($etiqueta) ?>"<?= $f === $dia ? ' aria-current="date"' : '' ?>>
                <span class="mes-dia__num"><?= (int) $d->format('j') ?></span>
                <span class="mes-dia__puntos" aria-hidden="true"><?php foreach (array_slice($lista, 0, 6) as $i): ?><i class="punto <?= $i['tipo'] === 'evento' ? 'punto--evento' : ($i['fija'] ? 'punto--fija' : ($i['tipo'] === 'llamada' ? 'punto--llamada' : 'punto--tarea')) ?>"></i><?php endforeach; ?></span>
              </a>
              <div class="mes-dia__detalle" aria-hidden="true">
                <strong><?= e(ucfirst(mb_substr(DIAS_SEMANA[(int) $d->format('N')], 0, 3)) . ' ' . $d->format('j') . ' ' . mb_substr(MESES[(int) $d->format('n')], 0, 3)) ?></strong>
                <?php if (!$lista): ?><span class="ayuda">Nada planificado este día.</span><?php endif; ?>
                <?php foreach (array_slice($lista, 0, 8) as $i): ?>
                  <span class="mes-dia__linea"><span><?= $i['ini'] === null ? 'Día' : e(hora_de_minutos($i['ini'])) ?></span><span><?= e($i['nombre']) ?></span></span>
                <?php endforeach; ?>
                <?php if (count($lista) > 8): ?><span class="ayuda">y <?= count($lista) - 8 ?> más</span><?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </div>
      <p class="leyenda">
        <span><i class="punto punto--tarea"></i>Tareas planificadas</span>
        <span><i class="punto punto--llamada"></i>Llamadas</span>
        <span><i class="punto punto--evento"></i>Eventos de Google</span>
        <span><i class="punto punto--fija"></i>Fecha fija</span>
      </p>
    </section>
  </div>

  <aside class="hoy__lateral">
    <?php if ($enCurso): $seg = segundos_reales((int) $enCurso['id']); $est = (int) $enCurso['minutos_estimados']; ?>
    <section class="tarjeta activa" aria-label="Tarea activa">
      <p class="etiquetas-fila"><?= etiquetas_tarea_html($enCurso) ?><span class="etq etq--en-curso">En curso</span></p>
      <div>
        <a class="activa__nombre" href="<?= e(url('/tareas/' . $enCurso['id'])) ?>"><?= e($enCurso['nombre']) ?></a>
        <p class="activa__proyecto"><?= e(($enCurso['cliente_nombre'] ? $enCurso['cliente_nombre'] . ' · ' : '') . $enCurso['proyecto_nombre']) ?></p>
      </div>
      <div class="activa__tiempos">
        <div><span class="activa__reloj" data-cronometro="<?= $seg ?>"><?= e(reloj($seg)) ?></span><span>tiempo trabajado</span></div>
        <?php if ($est): ?><div><span class="activa__estimado"><?= e(formato_horas($est)) ?></span><span>estimado</span></div><?php endif; ?>
      </div>
      <?php if ($est): $pct = (int) min(100, round($seg / 60 / $est * 100)); ?>
        <?= $barra([['barra__hecho', $pct], ['barra__resto', 100 - $pct]], 'barra barra--progreso', 'Progreso: ' . $pct . ' % del tiempo estimado') ?>
        <?php if ($seg / 60 > $est): ?><p class="ayuda">Llevas más de lo estimado.</p><?php endif; ?>
      <?php endif; ?>
      <div class="acciones">
        <?= boton_accion('/tareas/' . $enCurso['id'] . '/estado', 'Pausar', 'pausa', '', 'boton boton--oscuro-borde boton--grande', ['estado' => 'por_hacer', 'volver' => $volver]) ?>
        <?= boton_accion('/tareas/' . $enCurso['id'] . '/estado', 'Finalizar tarea', 'check', '', 'boton boton--principal boton--grande', ['estado' => 'hecha', 'volver' => $volver]) ?>
      </div>
    </section>
    <?php elseif ($siguiente): ?>
    <section class="tarjeta activa activa--siguiente" aria-label="Siguiente tarea">
      <p class="etiquetas-fila"><?= etiquetas_tarea_html($siguiente) ?><span class="etq etq--siguiente">Siguiente</span></p>
      <div>
        <a class="activa__nombre" href="<?= e(url('/tareas/' . $siguiente['id'])) ?>"><?= e($siguiente['nombre']) ?></a>
        <p class="activa__proyecto"><?= e(($siguiente['cliente_nombre'] ? $siguiente['cliente_nombre'] . ' · ' : '') . $siguiente['proyecto_nombre']) ?></p>
      </div>
      <div class="activa__tiempos">
        <div><span class="activa__estimado"><?= $siguiente['ini'] !== null ? e(hora_de_minutos($siguiente['ini'])) : '—' ?></span><span>en el plan</span></div>
        <div><span class="activa__estimado"><?= e(formato_horas((int) $siguiente['min_hoy'])) ?></span><span>hoy<?= (int) $siguiente['minutos_reales'] ? ' · llevas ' . e(formato_horas((int) $siguiente['minutos_reales'])) : '' ?></span></div>
      </div>
      <div class="acciones">
        <?= boton_accion('/tareas/' . $siguiente['id'] . '/estado', 'Empezar tarea', 'play', '', 'boton boton--principal boton--grande', ['estado' => 'en_curso', 'volver' => '/']) ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if (!$pasado):
      $minTareas = max(0, $capacidad['tareas'] - $llamadasMin);
      $partes = [
          ['barra__tareas', $minTareas, 'Tareas'],
          ['barra__eventos', $capacidad['eventos'], 'Eventos de Google'],
          ['barra__llamadas', $llamadasMin, 'Extras (llamadas)'],
          ['barra__margen', $capacidad['margen'], 'Margen'],
          ['barra__libre', $capacidad['sin_usar'], 'Libre'],
      ];
    ?>
    <section class="tarjeta capacidad-tarjeta" aria-labelledby="cap-titulo">
      <h2 id="cap-titulo">Capacidad <?= $esHoy ? 'de hoy' : 'de ese día' ?></h2>
      <?php if (array_sum(array_column($partes, 1)) > 0): ?>
        <?= $barra($partes, 'barra barra--capacidad', 'Reparto del día: ' . implode(', ', array_map(fn ($p) => $p[2] . ' ' . formato_horas($p[1]), $partes))) ?>
      <?php endif; ?>
      <dl class="capacidad">
        <?php foreach ($partes as [$c, $min, $texto]): ?>
          <dt><i class="muestra-barra <?= e($c) ?>" aria-hidden="true"></i><?= e($texto) ?></dt><dd><?= e(formato_horas($min)) ?></dd>
        <?php endforeach; ?>
      </dl>
      <?php if ($esHoy && $jornadaFin): ?><p class="ayuda">Jornada finalizada: no se planifica nada más hoy.</p><?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="tarjeta llamada-tarjeta solo-escritorio" aria-labelledby="llamada-titulo">
      <h2 id="llamada-titulo">Registrar llamada</h2>
      <p class="ayuda">Cliente o proveedor, duración en minutos y notas.</p>
      <a class="boton boton--borde boton--grande boton--ancho" href="<?= e(url('/llamadas/nueva')) ?>"><?= icono('telefono') ?><span>Nueva llamada</span></a>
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
