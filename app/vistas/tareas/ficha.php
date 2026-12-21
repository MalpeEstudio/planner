<?php
$editable = tarea_editable($t);
$llamadas = (int) $t['es_llamadas'] === 1;
$esHija = !empty($t['padre_id']);
$esMadre = (bool) $hijas;
$volver = '/tareas/' . $t['id'];
$cambiar = fn (string $estado, string $texto, string $ico, string $clase) =>
    boton_accion('/tareas/' . $t['id'] . '/estado', $texto, $ico, '', $clase, ['estado' => $estado, 'volver' => $volver]);
// Duración y tiempo restante: los de la tarea más los de sus subtareas.
$minutosHijas = array_sum(array_map(fn ($h) => (int) $h['minutos_estimados'], $hijas));
$estimado = (int) $t['minutos_estimados'] + $minutosHijas;
$trabajadoHijas = array_sum(array_column($hijas, 'minutos_reales'));
$queda = minutos_restantes((int) $t['minutos_estimados'], intdiv($segundos, 60)) + array_sum(array_map(fn ($h) => $h['estado'] === 'hecha' ? 0 : $h['restantes'], $hijas));
$hijasHechas = count(array_filter($hijas, fn ($h) => $h['estado'] === 'hecha'));
$hoyIso = date('Y-m-d');
?>
<p class="miga">
  <?php if ($esHija): ?>
    <a href="<?= e(url('/tareas/' . $t['padre_id'] . '#subtareas')) ?>"><?= icono('izquierda') ?><?= e($t['padre_nombre']) ?></a>
  <?php else: ?>
    <a href="<?= e(url('/proyectos/' . $t['proyecto_id'] . '#tarea-' . $t['id'])) ?>"><?= icono('izquierda') ?><?= e(($t['cliente_nombre'] ? $t['cliente_nombre'] . ' · ' : '') . $t['proyecto_nombre']) ?></a>
  <?php endif; ?>
</p>

<header class="cabecera">
  <div>
    <?php if ($esHija): ?><p class="tarea-madre"><?= icono('subtarea', 'icono icono--mini') ?>Subtarea de «<?= e($t['padre_nombre']) ?>» · <?= e($t['proyecto_nombre']) ?></p><?php endif; ?>
    <h1><?= e($t['nombre']) ?></h1>
    <?php if ($etq = etiquetas_tarea_html($t)): ?><p class="etiquetas-fila"><?= $etq ?></p><?php endif; ?>
  </div>
  <div class="acciones">
    <?php if ($t['estado'] === 'hecha'): ?>
      <?= $cambiar('por_hacer', 'Reabrir', 'deshacer', 'boton boton--borde') ?>
    <?php elseif ($t['estado'] === 'en_curso'): ?>
      <?= $cambiar('por_hacer', 'Pausar', 'pausa', 'boton boton--borde') ?>
      <?= $cambiar('hecha', 'Finalizar', 'check', 'boton boton--principal') ?>
    <?php else: ?>
      <?php if (!$pausada): ?><?= $cambiar('en_curso', 'Empezar', 'play', 'boton boton--borde') ?><?php endif; ?>
      <?= $cambiar('hecha', 'Marcar hecha', 'check', 'boton boton--principal') ?>
    <?php endif; ?>
  </div>
</header>

<?php if ($pausada && $t['estado'] !== 'hecha'): ?>
  <section class="tarjeta aviso-pausa">
    <?= pausa_html($pausada) ?>
    <p>Esta tarea está parada porque <?= e($pausada['ambito']) ?> está en pausa<?= $pausada['nota'] ? ': ' . e($pausada['nota']) : '' ?>. No entra en el reparto ni se puede empezar hasta que se reanude.</p>
    <a class="boton boton--borde" href="<?= e(url('/proyectos/' . $t['proyecto_id'] . '#pausas')) ?>"><?= icono('play') ?><span>Ir a las pausas del proyecto</span></a>
  </section>
<?php endif; ?>

<?php /* Rejilla de datos, como la cabecera de una tarea en ClickUp. */ ?>
<section class="tarjeta ficha-rejilla" aria-label="Datos de un vistazo">
  <div class="ficha-rejilla__celda">
    <span class="ficha-rejilla__etiqueta">Estado</span>
    <?php if (array_filter($estadosPropios)): $columnasEstado = columnas_estado($estadosPropios); $idSelector = 'estado-tarea'; ?>
      <?php require __DIR__ . '/../partes/selector_estado.php'; ?>
      <span class="ayuda">bloque: <?= e(BLOQUES_TAREA[$t['estado']]) ?></span>
    <?php else: ?>
      <span><?= estado_tarea_html($t) ?></span>
    <?php endif; ?>
  </div>
  <div class="ficha-rejilla__celda">
    <span class="ficha-rejilla__etiqueta">Fechas</span>
    <span class="nowrap">
      <?= $t['fecha_inicio'] ? e(fecha($t['fecha_inicio'])) : '<span class="ayuda">cuando haya hueco</span>' ?>
      <span aria-label="hasta">→</span>
      <?php if ($t['fecha']): ?>
        <span class="<?= $t['fecha'] < $hoyIso && $t['estado'] !== 'hecha' ? 'atrasada' : '' ?>"><?= e(fecha($t['fecha'])) ?><?= $t['hora'] ? ' ' . e(hora($t['hora'])) : '' ?></span>
      <?php elseif ($t['proyecto_entrega']): ?>
        <?= e(fecha($t['proyecto_entrega'])) ?> <span class="ayuda">(entrega)</span>
      <?php else: ?>
        <span class="ayuda">sin fecha</span>
      <?php endif; ?>
    </span>
  </div>
  <div class="ficha-rejilla__celda">
    <span class="ficha-rejilla__etiqueta">Prioridad</span>
    <span><?= e(PRIORIDADES[$t['prioridad']] ?? 'Sin etiqueta') ?><?= (int) $t['fecha_fija'] ? ' · fecha fija' : '' ?></span>
  </div>
  <div class="ficha-rejilla__celda">
    <span class="ficha-rejilla__etiqueta">Tipo<?= $t['servicio_nombre'] ? ' · servicio' : '' ?></span>
    <span><span class="tipo-mini"><?= icono($t['tipo_icono'] ?: 'tarea', 'icono icono--mini') ?><?= e($t['tipo_nombre']) ?></span><?= $t['servicio_nombre'] ? ' · ' . e($t['servicio_nombre']) : '' ?><?= $t['recurrencia_id'] ? ' · recurrente' : '' ?></span>
  </div>
  <div class="ficha-rejilla__celda">
    <span class="ficha-rejilla__etiqueta">Duración estimada</span>
    <span class="ficha-rejilla__cifra"><?= e(formato_horas($estimado)) ?></span>
    <?php if ($esMadre): ?><span class="ayuda">suma de <?= count($hijas) ?> subtarea<?= count($hijas) === 1 ? '' : 's' ?></span><?php endif; ?>
  </div>
  <div class="ficha-rejilla__celda">
    <span class="ficha-rejilla__etiqueta">Cronómetro</span>
    <span class="ficha-rejilla__cifra<?= $t['estado'] === 'en_curso' ? ' ficha-rejilla__cifra--viva' : '' ?>"<?= $t['estado'] === 'en_curso' ? ' data-cronometro="' . (int) $segundos . '"' : '' ?>><?= e(reloj($segundos)) ?></span>
    <span class="ayuda"><?= $t['estado'] === 'en_curso' ? 'en marcha' : 'trabajado' ?><?= $trabajadoHijas ? ' · + ' . e(formato_horas($trabajadoHijas)) . ' en subtareas' : '' ?></span>
  </div>
  <?php if ($t['estado'] !== 'hecha'): ?>
    <div class="ficha-rejilla__celda">
      <span class="ficha-rejilla__etiqueta">Tiempo restante</span>
      <span class="ficha-rejilla__cifra"><?= e(formato_horas($queda)) ?></span>
      <span class="ayuda">estimado menos trabajado<?= !$esMadre && $segundos > (int) $t['minutos_estimados'] * 60 ? ' · pasada de tiempo' : '' ?></span>
    </div>
    <div class="ficha-rejilla__celda">
      <span class="ficha-rejilla__etiqueta">En el plan</span>
      <span><?php if ($plan): ?><?= e(fecha($plan['primero'])) ?><?= $plan['ultimo'] !== $plan['primero'] ? ' – ' . e(fecha($plan['ultimo'])) : '' ?><?php elseif ($sinHueco): ?>Sin hueco<?php elseif ($pausada): ?>En pausa<?php elseif ($esMadre): ?>Se reparten sus subtareas<?php else: ?>—<?php endif; ?></span>
      <?php if ($plan): ?><span class="ayuda">termina <?= e(hora(substr($plan['fin'], 11) . ':00')) ?></span><?php endif; ?>
    </div>
  <?php else: ?>
    <div class="ficha-rejilla__celda">
      <span class="ficha-rejilla__etiqueta">Hecha</span>
      <span><?= e(fecha($t['hecha_en'])) ?></span>
    </div>
  <?php endif; ?>
  <?php if ($semaforo): ?><div class="ficha-rejilla__celda"><span class="ficha-rejilla__etiqueta">Semáforo</span><span><?= semaforo_html($semaforo) ?></span></div><?php endif; ?>
</section>

<?php if (!$editable): ?>
  <p class="aviso-fijo">La tarea está hecha y no se puede editar. Si necesitas cambiar algo, reábrela. Los comentarios sí se pueden escribir.</p>
<?php endif; ?>

<?php if (!$esHija && !$llamadas): ?>
<section class="tarjeta" id="subtareas">
  <div class="tarjeta__cabeza">
    <h2><?= icono('subtarea') ?> Subtareas</h2>
    <?php if ($hijas): ?><?= barra_progreso($hijasHechas, count($hijas), $hijasHechas . '/' . count($hijas)) ?><?php endif; ?>
  </div>
  <?php if (!$hijas): ?><p class="vacio">Sin subtareas. Una subtarea es una tarea con su estado, su tiempo y su cronómetro; si la tarea tiene subtareas, su duración es la suma de ellas y el reparto coloca las subtareas.</p><?php endif; ?>
  <ul class="tareas-lista">
    <?php foreach ($hijas as $i => $h): $tFila = $t; $t = $h; $hija = true; $mover = $editable ? [$i === 0, $i === count($hijas) - 1] : null; ?>
      <?php require __DIR__ . '/../partes/tarea_fila.php'; ?>
    <?php $t = $tFila; endforeach; $hija = false; $mover = null; ?>
  </ul>
  <?php if ($editable): ?>
    <details class="bloque__anadir"<?= $hijas ? '' : ' open' ?>>
      <summary><?= icono('mas') ?><span>Añadir subtarea</span></summary>
      <form method="post" action="<?= e(url('/tareas/' . $t['id'] . '/hijas')) ?>" class="formulario formulario--linea">
        <?= campo_csrf() ?>
        <div class="campo"><label for="nh-n">Nombre</label><input id="nh-n" name="nombre" maxlength="190" required></div>
        <div class="campo campo--corto"><label for="nh-h">Horas</label><input id="nh-h" name="horas" inputmode="decimal" placeholder="1,5"></div>
        <div class="campo"><label for="nh-t">Tipo</label><select id="nh-t" name="tipo_tarea_id"><?= opciones(array_column($tipos, 'nombre', 'id'), $t['tipo_tarea_id']) ?></select></div>
        <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Añadir</span></button></div>
      </form>
      <?php if (!$hijas && (int) $t['minutos_estimados'] > 0): ?><p class="ayuda">Al crear la primera subtarea, las <?= e(formato_horas((int) $t['minutos_estimados'])) ?> de esta tarea pasan a ser la suma de sus subtareas: reparte ese tiempo entre ellas.</p><?php endif; ?>
    </details>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="tarjeta" id="checklists">
  <h2><?= icono('checklist') ?> <?= $llamadas ? 'Llamadas' : 'Checklists' ?></h2>
  <?php if (!$checklists): ?><p class="vacio"><?= $llamadas ? 'Sin llamadas.' : 'Sin checklist. Son casillas sin tiempo: pasos para no olvidar nada.' ?></p><?php endif; ?>
  <?php foreach ($checklists as $ci => $c): $nEl = count($c['elementos']); ?>
    <div class="checklist-bloque" id="checklist-<?= (int) $c['id'] ?>">
      <div class="checklist-bloque__cabeza">
        <?php if ($editable): ?>
          <details class="editable checklist-bloque__titulo">
            <summary><h3><?= e($c['titulo']) ?></h3><span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span></summary>
            <form method="post" action="<?= e(url('/checklists/' . $c['id'])) ?>" class="formulario formulario--linea">
              <?= campo_csrf() ?>
              <div class="campo"><label for="cl<?= (int) $c['id'] ?>">Título</label><input id="cl<?= (int) $c['id'] ?>" name="titulo" maxlength="190" value="<?= e($c['titulo']) ?>" required></div>
              <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
            </form>
            <div class="acciones"><?= boton_accion('/checklists/' . $c['id'] . '/borrar', 'Borrar checklist', 'papelera', '¿Borrar el checklist «' . $c['titulo'] . '» y sus ' . $nEl . ' elementos?', 'boton boton--peligro') ?></div>
          </details>
        <?php else: ?>
          <h3><?= e($c['titulo']) ?></h3>
        <?php endif; ?>
        <?php if ($nEl): ?><?= barra_progreso($c['hechos'], $nEl, $c['hechos'] . '/' . $nEl) ?><?php endif; ?>
      </div>
      <ul class="checklist">
        <?php foreach ($c['elementos'] as $i => $s): ?>
          <li class="checklist__fila<?= (int) $s['hecha'] ? ' hecha' : '' ?>">
            <?php if ($editable): ?>
              <form method="post" action="<?= e(url('/subtareas/' . $s['id'] . '/marcar')) ?>">
                <?= campo_csrf() ?>
                <input type="hidden" name="volver" value="/tareas/<?= (int) $t['id'] ?>#checklist-<?= (int) $c['id'] ?>">
                <button class="casilla<?= (int) $s['hecha'] ? ' marcada' : '' ?>" type="submit" aria-pressed="<?= (int) $s['hecha'] ? 'true' : 'false' ?>" aria-label="<?= (int) $s['hecha'] ? 'Desmarcar' : 'Marcar' ?> «<?= e($s['texto']) ?>»"><?= (int) $s['hecha'] ? icono('check') : '' ?></button>
              </form>
              <details class="editable checklist__texto">
                <summary>
                  <span><?= e($s['texto']) ?><?= (int) $s['genera_documento'] ? ' <span class="marca-doc-texto" title="Genera documento, contrato, factura o cobro">✱</span>' : '' ?></span>
                  <?php if ($s['minutos'] !== null): ?><span class="lista__meta"><?= (int) $s['minutos'] ?> min</span><?php endif; ?>
                </summary>
                <form method="post" action="<?= e(url('/subtareas/' . $s['id'])) ?>" class="formulario formulario--linea">
                  <?= campo_csrf() ?>
                  <div class="campo"><label for="s<?= $s['id'] ?>">Texto</label><input id="s<?= $s['id'] ?>" name="texto" maxlength="255" value="<?= e($s['texto']) ?>"></div>
                  <?php if ($s['minutos'] !== null): ?>
                    <div class="campo campo--corto"><label for="sm<?= $s['id'] ?>">Minutos</label><input id="sm<?= $s['id'] ?>" type="number" min="5" step="5" name="minutos" value="<?= (int) $s['minutos'] ?>"></div>
                  <?php endif; ?>
                  <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
                </form>
                <div class="acciones">
                  <?= botones_mover('/subtareas/' . $s['id'] . '/mover', $s['texto'], $i === 0, $i === $nEl - 1) ?>
                  <?= boton_accion('/subtareas/' . $s['id'] . '/borrar', 'Borrar', 'papelera', '¿Borrar «' . $s['texto'] . '»?', 'boton boton--peligro') ?>
                </div>
              </details>
            <?php else: ?>
              <span class="casilla<?= (int) $s['hecha'] ? ' marcada' : '' ?>" aria-hidden="true"><?= (int) $s['hecha'] ? icono('check') : '' ?></span>
              <span class="checklist__texto"><?= e($s['texto']) ?><?= (int) $s['genera_documento'] ? ' ✱' : '' ?><?= $s['minutos'] !== null ? ' · ' . (int) $s['minutos'] . ' min' : '' ?></span>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if ($editable): ?>
        <form method="post" action="<?= e(url('/tareas/' . $t['id'] . '/subtareas')) ?>" class="formulario formulario--linea checklist-bloque__nuevo">
          <?= campo_csrf() ?>
          <input type="hidden" name="checklist_id" value="<?= (int) $c['id'] ?>">
          <div class="campo"><label for="ns<?= (int) $c['id'] ?>"><?= $llamadas ? 'Nueva llamada (con quién)' : 'Nuevo elemento' ?></label><input id="ns<?= (int) $c['id'] ?>" name="texto" maxlength="255" required></div>
          <?php if ($llamadas): ?>
            <div class="campo campo--corto"><label for="nsm<?= (int) $c['id'] ?>">Minutos</label><input id="nsm<?= (int) $c['id'] ?>" type="number" min="5" step="5" name="minutos" value="5"></div>
          <?php endif; ?>
          <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Añadir</span></button></div>
        </form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  <?php if ($editable): ?>
    <?php if (!$checklists): ?>
      <form method="post" action="<?= e(url('/tareas/' . $t['id'] . '/subtareas')) ?>" class="formulario formulario--linea">
        <?= campo_csrf() ?>
        <div class="campo"><label for="ns"><?= $llamadas ? 'Nueva llamada (con quién)' : 'Primer elemento' ?></label><input id="ns" name="texto" maxlength="255" required></div>
        <?php if ($llamadas): ?>
          <div class="campo campo--corto"><label for="nsm">Minutos</label><input id="nsm" type="number" min="5" step="5" name="minutos" value="5"></div>
        <?php endif; ?>
        <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Añadir</span></button></div>
      </form>
    <?php endif; ?>
    <?php if (!$llamadas): ?>
      <details class="bloque__anadir">
        <summary><?= icono('mas') ?><span>Nuevo checklist</span></summary>
        <form method="post" action="<?= e(url('/tareas/' . $t['id'] . '/checklists')) ?>" class="formulario formulario--linea">
          <?= campo_csrf() ?>
          <div class="campo"><label for="ncl">Título del checklist</label><input id="ncl" name="titulo" maxlength="190" placeholder="Antes de entregar" required></div>
          <div class="acciones"><button class="boton boton--borde" type="submit">Crear checklist</button></div>
        </form>
      </details>
    <?php endif; ?>
  <?php endif; ?>
</section>

<section class="tarjeta" id="comentarios">
  <h2><?= icono('comentario') ?> Comentarios<?= $comentarios ? ' (' . count($comentarios) . ')' : '' ?></h2>
  <?php $rutaNuevo = '/tareas/' . $t['id'] . '/comentarios'; $enProyecto = false; require __DIR__ . '/../partes/comentarios.php'; ?>
</section>

<?php if ($editable): ?>
<form method="post" action="<?= e(url('/tareas/' . $t['id'])) ?>" class="tarjeta formulario" id="datos">
  <?= campo_csrf() ?>
  <h2>Datos de la tarea</h2>
  <div class="rejilla">
    <?= campo('nombre', 'Nombre', $t['nombre'], $errores, 'text', 'required maxlength="190"') ?>
    <div class="campo"><label for="tt">Tipo</label><select id="tt" name="tipo_tarea_id"><?= opciones(array_column($tipos, 'nombre', 'id'), $t['tipo_tarea_id']) ?></select></div>
    <?php if ($llamadas || $esMadre): ?>
      <div class="campo"><span>Horas estimadas</span><p><?= e(formato_horas($estimado)) ?> <small class="ayuda">(suma de <?= $llamadas ? 'las llamadas' : 'las subtareas' ?>)</small></p><input type="hidden" name="horas" value="0"></div>
    <?php else: ?>
      <?= campo('horas', 'Horas estimadas', horas_campo((int) $t['minutos_estimados']), $errores, 'text', 'inputmode="decimal"', 'Se redondean al paso del tipo (' . (int) $t['paso_min'] . ' min).') ?>
    <?php endif; ?>
    <?php if ($servicios && !$esHija): ?>
      <div class="campo"><label for="ts">Servicio</label><select id="ts" name="proyecto_servicio_id"><?= opciones(['' => 'Ninguno'] + $servicios, $t['proyecto_servicio_id']) ?></select></div>
    <?php endif; ?>
    <?= campo('fecha_inicio', 'No empezar antes del', $t['fecha_inicio'], $errores, 'date', '', 'El reparto no la coloca antes de este día.') ?>
    <?= campo('fecha', 'Fecha', $t['fecha'], $errores, 'date', '', 'Si la pones, el reparto la hace ese día.') ?>
    <?= campo('hora', 'Hora', $t['hora'] ? substr($t['hora'], 0, 5) : '', $errores, 'time', 'step="300"') ?>
  </div>
  <?= campo_etiquetas(valor_anterior('nombre', null) !== null ? array_fill_keys(array_map('strval', (array) valor_anterior('etiquetas', [])), 1) : $t, 'tf-etq') ?>
  <?= campo('notas', 'Descripción', $t['notas'], $errores, 'textarea', 'rows="3"') ?>
  <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
</form>
<?php else: ?>
<section class="tarjeta">
  <h2>Datos de la tarea</h2>
  <dl class="datos">
    <dt>Etiquetas</dt><dd><?= etiquetas_tarea_html($t) ?: 'Ninguna' ?></dd>
    <?php if ($t['fecha']): ?><dt>Fecha</dt><dd><?= e(fecha($t['fecha'])) ?><?= $t['hora'] ? ' ' . e(hora($t['hora'])) : '' ?></dd><?php endif; ?>
    <?php if ($t['notas']): ?><dt>Descripción</dt><dd><?= nl2br(e($t['notas'])) ?></dd><?php endif; ?>
  </dl>
</section>
<?php endif; ?>

<section class="tarjeta" id="tiempo">
  <h2>Tiempo trabajado</h2>
  <?php if (!$registros): ?><p class="vacio">Aún no hay tiempo apuntado. El cronómetro empieza al pasar la tarea a «En curso».</p><?php endif; ?>
  <ul class="lista">
    <?php foreach ($registros as $r): $s = ($r['fin'] ? strtotime($r['fin']) : time()) - strtotime($r['inicio']); ?>
      <li class="lista__fila">
        <span class="lista__crece">
          <span class="lista__titulo"><?= e(fecha($r['inicio'])) ?> · <?= e(hora($r['inicio'])) ?>–<?= $r['fin'] ? e(hora($r['fin'])) : 'ahora' ?></span>
          <span class="lista__meta"><?= e(formato_horas(intdiv($s, 60))) ?><?= (int) $r['manual'] ? ' · añadido a mano' : '' ?><?= $r['fin'] ? '' : ' · en marcha' ?></span>
        </span>
        <?php if ($editable && $r['fin']): ?>
          <?= boton_accion('/registros/' . $r['id'] . '/borrar', 'Borrar este tramo', 'papelera', '¿Borrar este tramo de tiempo?', 'boton-icono boton-icono--peligro') ?>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($editable): ?>
  <details class="anadir">
    <summary class="boton boton--borde"><?= icono('reloj') ?><span>Apuntar tiempo a mano</span></summary>
    <form method="post" action="<?= e(url('/tareas/' . $t['id'] . '/registros')) ?>" class="formulario formulario--linea">
      <?= campo_csrf() ?>
      <div class="campo"><label for="rg-f">Día</label><input id="rg-f" type="date" name="fecha" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required></div>
      <div class="campo campo--corto"><label for="rg-i">Desde</label><input id="rg-i" type="time" name="inicio" step="300" required></div>
      <div class="campo campo--corto"><label for="rg-h">Hasta</label><input id="rg-h" type="time" name="fin" step="300" required></div>
      <div class="acciones"><button class="boton boton--principal" type="submit">Añadir</button></div>
    </form>
  </details>
  <?php if (!$esMadre): ?>
  <form method="post" action="<?= e(url('/tareas/' . $t['id'] . '/dia')) ?>" class="formulario formulario--linea mover-dia">
    <?= campo_csrf() ?>
    <input type="hidden" name="volver" value="/tareas/<?= (int) $t['id'] ?>">
    <div class="campo"><label for="md-f">Mover a otro día</label><input id="md-f" type="date" name="fecha" min="<?= e(date('Y-m-d')) ?>" value="<?= e($t['fecha'] ?? '') ?>" required></div>
    <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('calendario') ?><span>Mover</span></button></div>
  </form>
  <?php endif; ?>
  <?php endif; ?>
</section>

<section class="tarjeta tarjeta--peligro">
  <h2>Borrar la <?= $esHija ? 'subtarea' : 'tarea' ?></h2>
  <?= boton_accion('/tareas/' . $t['id'] . '/borrar', 'Borrar ' . ($esHija ? 'subtarea' : 'tarea'), 'papelera', '¿Borrar «' . $t['nombre'] . '»' . ($esMadre ? ', sus ' . count($hijas) . ' subtareas' : '') . ' y su checklist? No se puede deshacer.', 'boton boton--peligro') ?>
</section>
