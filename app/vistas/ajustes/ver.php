<?php
$sel = fn (string $k) => valor_anterior($k, ajuste($k));
$marcado = fn (string $k) => (valor_anterior('_enviado') ? isset($_SESSION['form_anterior'][$k]) : ajuste_bool($k)) ? ' checked' : '';
?>
<header class="cabecera">
  <div>
    <h1>Ajustes</h1>
    <p class="subtitulo">Todos son valores de partida: cámbialos cuando quieras.</p>
  </div>
</header>

<form method="post" action="<?= e(url('/ajustes')) ?>" class="formulario">
  <?= campo_csrf() ?>
  <input type="hidden" name="_enviado" value="1">

  <section class="tarjeta">
    <h2>Fecha y hora</h2>
    <div class="rejilla">
      <div class="campo">
        <label for="formato_fecha">Formato de fecha</label>
        <select id="formato_fecha" name="formato_fecha">
          <?= opciones(array_combine(array_keys(FORMATOS_FECHA), array_map(fn ($k) => $k . ' (' . (new DateTimeImmutable('2026-12-09'))->format(FORMATOS_FECHA[$k]) . ')', array_keys(FORMATOS_FECHA))), $sel('formato_fecha')) ?>
        </select>
      </div>
      <div class="campo">
        <label for="formato_hora">Formato de hora</label>
        <select id="formato_hora" name="formato_hora"><?= opciones(['24' => '24 horas (16:30)', '12' => '12 horas (4:30 pm)'], $sel('formato_hora')) ?></select>
      </div>
      <div class="campo">
        <label for="semana_empieza">La semana empieza en</label>
        <select id="semana_empieza" name="semana_empieza"><?= opciones(['lunes' => 'Lunes', 'domingo' => 'Domingo'], $sel('semana_empieza')) ?></select>
      </div>
    </div>
    <?= campo('festivos', 'Festivos (día/mes, separados por comas)', fechas_legibles(ajuste('festivos')), $errores, 'textarea', 'rows="2"', 'Se repiten cada año. Las tareas recurrentes los saltan. Semana Santa y los festivos locales cambian de fecha: añádelos tú.') ?>
  </section>

  <section class="tarjeta">
    <h2>Plan del día</h2>
    <div class="rejilla">
      <?= campo('margen_diario', 'Margen diario para imprevistos (%)', ajuste('margen_diario'), $errores, 'number', 'min="0" max="50"', 'Parte del tiempo libre de cada día que el plan deja sin tareas, al final de la jornada, para llamadas e imprevistos.') ?>
    </div>
  </section>

  <section class="tarjeta">
    <h2>Facturación de los proyectos</h2>
    <div class="rejilla">
      <?= campo('coste_hora', 'Coste por hora (€)', str_replace('.', ',', ajuste('coste_hora')), $errores, 'text', 'inputmode="decimal"', 'Lo que te cuesta una hora de trabajo (no el precio de venta, que está en Perfil). Coste del proyecto = horas reales × coste por hora. Cada proyecto puede tener el suyo.') ?>
    </div>
  </section>

  <section class="tarjeta">
    <h2>Semáforo</h2>
    <p class="ayuda">Razón = trabajo que queda ÷ tiempo libre hasta la entrega. Verde mientras la razón no pase del límite del verde; amarillo hasta el límite del amarillo; rojo por encima.</p>
    <div class="semaforo-ejemplo" aria-hidden="true">
      <span class="semaforo"><span class="luz luz--rojo"></span><span class="luz luz--amarillo"></span><span class="luz luz--verde activa"></span></span>
    </div>
    <div class="rejilla">
      <?= campo('semaforo_dias_cerca', 'Entrega cercana: días o menos', ajuste('semaforo_dias_cerca'), $errores, 'number', 'min="0" max="60"') ?>
      <?= campo('semaforo_verde_cerca', 'Límite del verde con entrega cercana', str_replace('.', ',', ajuste('semaforo_verde_cerca')), $errores, 'text', 'inputmode="decimal"') ?>
      <?= campo('semaforo_verde_lejos', 'Límite del verde con entrega lejana', str_replace('.', ',', ajuste('semaforo_verde_lejos')), $errores, 'text', 'inputmode="decimal"') ?>
      <?= campo('semaforo_amarillo', 'Límite del amarillo', str_replace('.', ',', ajuste('semaforo_amarillo')), $errores, 'text', 'inputmode="decimal"', 'Por encima, rojo.') ?>
    </div>
  </section>

  <section class="tarjeta">
    <h2>Mensajes</h2>
    <label class="interruptor">
      <input type="checkbox" name="mensajes_breves" value="1"<?= $marcado('mensajes_breves') ?>>
      <span>Mensaje breve tras cada acción</span>
    </label>
    <label class="interruptor">
      <input type="checkbox" name="confeti" value="1"<?= $marcado('confeti') ?>>
      <span>Celebraciones con confeti</span>
    </label>
  </section>

  <section class="tarjeta">
    <h2>Avisos</h2>
    <p class="ayuda">Los avisos se activarán en la fase de Avisos y PWA. Puedes dejar ya los valores.</p>
    <div class="rejilla">
      <?= campo('aviso_tarea_min', 'Próxima tarea: minutos antes', ajuste('aviso_tarea_min'), $errores, 'number', 'min="0" max="240"') ?>
      <?= campo('aviso_llamada_min', 'Llamada: minutos antes', ajuste('aviso_llamada_min'), $errores, 'number', 'min="0" max="240"') ?>
      <?= campo('aviso_dias_sin_avanzar', 'Proyecto sin avanzar: días laborables', ajuste('aviso_dias_sin_avanzar'), $errores, 'number', 'min="1" max="60"') ?>
      <?= campo('aviso_dias_esperando_pago', '«¿Ha cambiado el estado?» en Esperando pago: días', ajuste('aviso_dias_esperando_pago'), $errores, 'number', 'min="1" max="90"') ?>
      <?= campo('aviso_dias_revision_cliente', '«¿Ha cambiado el estado?» en Revisión de cliente: días', ajuste('aviso_dias_revision_cliente'), $errores, 'number', 'min="1" max="90"') ?>
    </div>
  </section>

  <div class="acciones acciones--fijas"><button class="boton boton--principal" type="submit">Guardar ajustes</button></div>
</form>

<form method="post" action="<?= e(url('/ajustes/horario')) ?>" class="tarjeta formulario" id="horario">
  <?= campo_csrf() ?>
  <h2>Horario laboral</h2>
  <p class="ayuda">La app repartirá las tareas en estos tramos. Para quitar un tramo, vacía sus dos horas. Cada día tiene un hueco libre para añadir otro tramo.</p>
  <div class="horario">
    <?php foreach (orden_dias_semana() as $dia): $tramos = $horario[$dia]; ?>
      <fieldset class="horario__dia">
        <legend><?= e(DIAS_SEMANA[$dia]) ?> <small class="ayuda"><?= $tramos ? e(formato_horas(minutos_tramos($tramos))) : 'No laborable' ?></small></legend>
        <?php foreach (array_merge($tramos, [['inicio' => '', 'fin' => '']]) as $i => $t): ?>
          <div class="horario__tramo">
            <label><span class="sr"><?= e(DIAS_SEMANA[$dia]) ?>, tramo <?= $i + 1 ?>, inicio</span>
              <input type="time" step="300" name="tramos[<?= $dia ?>][<?= $i ?>][inicio]" value="<?= e(substr((string) $t['inicio'], 0, 5)) ?>"></label>
            <span aria-hidden="true">–</span>
            <label><span class="sr"><?= e(DIAS_SEMANA[$dia]) ?>, tramo <?= $i + 1 ?>, fin</span>
              <input type="time" step="300" name="tramos[<?= $dia ?>][<?= $i ?>][fin]" value="<?= e(substr((string) $t['fin'], 0, 5)) ?>"></label>
            <?php if ($t['inicio'] !== ''): ?>
              <button type="button" class="boton-icono" data-vaciar aria-label="Quitar este tramo" title="Quitar"><?= icono('cerrar') ?></button>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </fieldset>
    <?php endforeach; ?>
  </div>
  <div class="acciones"><button class="boton boton--principal" type="submit">Guardar horario</button></div>
</form>

<form method="post" action="<?= e(url('/ajustes/clave')) ?>" class="tarjeta formulario" id="acceso">
  <?= campo_csrf() ?>
  <h2>Contraseña</h2>
  <div class="rejilla">
    <div class="campo"><label for="actual">Contraseña actual</label><input id="actual" type="password" name="actual" autocomplete="current-password" required></div>
    <div class="campo"><label for="nueva">Contraseña nueva</label><input id="nueva" type="password" name="nueva" autocomplete="new-password" required minlength="12"></div>
    <div class="campo"><label for="nueva2">Repite la nueva</label><input id="nueva2" type="password" name="nueva2" autocomplete="new-password" required></div>
  </div>
  <div class="acciones"><button class="boton boton--borde" type="submit">Cambiar contraseña</button></div>
</form>

<section class="tarjeta" id="conexiones">
  <h2>Conexiones</h2>
  <h3>Google Calendar (solo lectura)</h3>
  <?php $cals = calendarios(); ?>
  <p class="ayuda">Puedes conectar varios calendarios (el tuyo, el de cumpleaños, el de vacaciones…). Cada uno tiene su propia dirección. La app solo los lee para no planificar tareas encima y se vuelven a leer cada 15 minutos al usarla. No crea, cambia ni borra nada en Google.</p>
  <?php if ($cals): ?>
    <ul class="lista calendarios">
      <?php foreach ($cals as $i => $c): $cid = (int) $c['id']; ?>
        <li class="lista__fila calendario" id="calendario-<?= $cid ?>">
          <?= muestra_color($c['color']) ?>
          <details class="editable lista__crece">
            <summary>
              <span class="lista__titulo"><?= e($c['nombre']) ?></span>
              <span class="lista__meta">
                <?php if ($c['error'] !== ''): ?><span class="conexion__estado conexion__estado--error">Error</span> <?= e($c['error']) ?>
                <?php elseif ($c['actualizado']): ?>Leído el <?= e(fecha($c['actualizado'])) ?> a las <?= e(hora(substr($c['actualizado'], 11, 5))) ?>
                <?php else: ?>Aún no se ha leído<?php endif; ?>
                · <?= $c['visible'] ? ($c['ocupa'] ? 'ocupa tiempo' : 'se ve, no ocupa tiempo') : 'oculto' ?>
              </span>
              <span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span>
            </summary>
            <form method="post" action="<?= e(url('/calendarios/' . $cid)) ?>" class="formulario">
              <?= campo_csrf() ?>
              <div class="rejilla">
                <div class="campo"><label for="cn<?= $cid ?>">Nombre</label><input id="cn<?= $cid ?>" type="text" name="nombre" value="<?= e($c['nombre']) ?>" maxlength="80" required></div>
                <div class="campo"><label for="cc<?= $cid ?>">Color</label><input id="cc<?= $cid ?>" type="color" name="color" value="<?= e(strtolower($c['color'])) ?>"></div>
              </div>
              <div class="campo"><label for="cu<?= $cid ?>">Cambiar la dirección <small class="ayuda">déjalo vacío para mantener la que tiene</small></label><input id="cu<?= $cid ?>" type="url" name="url" placeholder="https://calendar.google.com/calendar/ical/…/basic.ics" autocomplete="off"></div>
              <label class="casilla-linea"><input type="checkbox" name="visible" value="1"<?= $c['visible'] ? ' checked' : '' ?>> Mostrar sus eventos en Hoy y en el Calendario</label>
              <label class="casilla-linea"><input type="checkbox" name="ocupa" value="1"<?= $c['ocupa'] ? ' checked' : '' ?>> Sus eventos ocupan tiempo (no se planifican tareas encima)</label>
              <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
            </form>
            <div class="acciones"><?= boton_accion('/calendarios/' . $cid . '/borrar', 'Desconectar este calendario', 'papelera', '¿Desconectar «' . $c['nombre'] . '»? Se borrarán sus eventos guardados en la app (en Google no se toca nada).', 'boton boton--peligro') ?></div>
          </details>
          <?= botones_mover('/calendarios/' . $cid . '/mover', $c['nombre'], $i === 0, $i === count($cals) - 1) ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="acciones"><?= boton_accion('/conexiones/google/sincronizar', 'Leer todos ahora', 'repetir', '', 'boton boton--borde') ?></div>
  <?php else: ?>
    <p class="ayuda"><span class="estado estado--apagado">Desconectado</span></p>
  <?php endif; ?>
  <details class="anadir"<?= !$cals || !empty($errores['url']) || !empty($errores['nombre']) ? ' open' : '' ?>>
    <summary class="boton boton--texto"><?= icono('mas') ?><span><?= $cals ? 'Añadir otro calendario' : 'Conectar un calendario' ?></span></summary>
    <ol class="pasos">
      <li>Abre Google Calendar en el ordenador.</li>
      <li>En la lista de la izquierda, pasa por encima del calendario, pulsa ⋮ y elige «Configuración y uso compartido».</li>
      <li>Baja hasta «Integrar el calendario» y copia la «Dirección secreta en formato iCal».</li>
      <li>Pégala aquí con el nombre del calendario. Repite con cada calendario. No compartas estas direcciones: quien las tenga puede ver los eventos.</li>
    </ol>
    <p class="ayuda">Los calendarios que otra persona comparte contigo solo tienen «Dirección secreta» si te ha dado permiso para hacer cambios. Si no la ves, pide a esa persona que te lo dé, o usa la «Dirección pública en formato iCal» si el calendario es público. En Google Workspace, quien administra la cuenta tiene que permitir compartir calendarios fuera de la organización.</p>
    <form method="post" action="<?= e(url('/conexiones/google')) ?>" class="formulario">
      <?= campo_csrf() ?>
      <div class="rejilla">
        <?= campo('nombre', 'Nombre', '', $errores, 'text', 'maxlength="80" required placeholder="Por ejemplo: Reuniones"') ?>
        <?= campo('color', 'Color', strtolower(COLOR_CALENDARIO_DEFECTO), $errores, 'color') ?>
      </div>
      <?= campo('url', 'Dirección secreta en formato iCal', '', $errores, 'url', 'placeholder="https://calendar.google.com/calendar/ical/…/basic.ics" autocomplete="off" required') ?>
      <label class="casilla-linea"><input type="checkbox" name="visible" value="1" checked> Mostrar sus eventos en Hoy y en el Calendario</label>
      <label class="casilla-linea"><input type="checkbox" name="ocupa" value="1" checked> Sus eventos ocupan tiempo (desmárcalo, por ejemplo, para Cumpleaños)</label>
      <div class="acciones"><button class="boton boton--principal" type="submit">Conectar</button></div>
    </form>
  </details>

  <h3>Correo del resumen semanal</h3>
  <p class="ayuda"><span class="estado estado--apagado">Desconectado</span> Llega en la fase de Avisos y PWA.</p>
</section>

<section class="tarjeta" id="mantenimiento">
  <h2>Mantenimiento</h2>
  <p>Versión de la app: <?= e(VERSION_APP) ?>.
    <?php if ($pendientes): ?>
      Hay <?= count($pendientes) ?> cambio<?= count($pendientes) === 1 ? '' : 's' ?> de base de datos pendiente<?= count($pendientes) === 1 ? '' : 's' ?>.
    <?php else: ?>
      La base de datos está al día.
    <?php endif; ?>
  </p>
  <?php if ($pendientes): ?>
    <?= boton_accion('/ajustes/actualizar', 'Actualizar la base de datos', '', 'Haz antes una copia de seguridad de la base de datos. ¿Seguir?', 'boton boton--principal') ?>
  <?php endif; ?>
</section>
