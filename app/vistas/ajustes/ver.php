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
  <?php $gUrl = ajuste('gcal_url'); $gErr = ajuste('gcal_error'); $gAct = ajuste('gcal_actualizado'); ?>
  <div class="conexion">
    <?php if ($gUrl === ''): ?>
      <span class="conexion__estado">Desconectado</span>
    <?php elseif ($gErr !== ''): ?>
      <span class="conexion__estado conexion__estado--error">Conectado, con error</span>
    <?php else: ?>
      <span class="conexion__estado conexion__estado--si">Conectado</span>
    <?php endif; ?>
    <?php if ($gUrl !== ''): ?>
      <span class="ayuda"><?= $gAct ? 'Última lectura: ' . e(fecha($gAct)) . ' a las ' . e(hora(substr($gAct, 11, 5))) . '.' : 'Aún no se ha leído.' ?> Se vuelve a leer cada 15 minutos al usar la app.</span>
    <?php endif; ?>
  </div>
  <?php if ($gErr !== ''): ?><p class="error">No se pudo leer: <?= e($gErr) ?> Mientras tanto se usan los últimos eventos guardados.</p><?php endif; ?>
  <?php if ($gUrl !== ''): ?>
    <div class="acciones">
      <?= boton_accion('/conexiones/google/sincronizar', 'Leer ahora', '', '', 'boton boton--borde') ?>
      <?= boton_accion('/conexiones/google/desconectar', 'Desconectar', '', 'Se borrará la dirección y los eventos guardados. ¿Seguir?', 'boton boton--peligro') ?>
    </div>
  <?php endif; ?>
  <details class="anadir"<?= $gUrl === '' || !empty($errores['gcal_url']) ? ' open' : '' ?>>
    <summary class="boton boton--texto"><?= $gUrl === '' ? 'Cómo conectarlo' : 'Cambiar la dirección' ?></summary>
    <p class="ayuda">La app solo lee tus eventos para no planificar tareas encima. No crea, cambia ni borra nada en tu calendario. Usa la dirección secreta del calendario, así no hace falta darle permisos a tu cuenta de Google.</p>
    <ol class="pasos">
      <li>Abre Google Calendar en el ordenador.</li>
      <li>En la lista «Mis calendarios», pasa por encima de tu calendario, pulsa ⋮ y elige «Configuración y uso compartido».</li>
      <li>Baja hasta «Integrar el calendario» y copia la «Dirección secreta en formato iCal».</li>
      <li>Pégala aquí. No la compartas con nadie: quien la tenga puede ver tus eventos.</li>
    </ol>
    <p class="ayuda">Si usas Google Workspace y no aparece esa dirección, la persona que administra la cuenta tiene que permitir compartir calendarios fuera de la organización.</p>
    <form method="post" action="<?= e(url('/conexiones/google')) ?>" class="formulario formulario--linea">
      <?= campo_csrf() ?>
      <?= campo('gcal_url', 'Dirección secreta en formato iCal', '', $errores, 'url', 'placeholder="https://calendar.google.com/calendar/ical/…/basic.ics" autocomplete="off" required') ?>
      <button class="boton boton--principal" type="submit">Conectar</button>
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
