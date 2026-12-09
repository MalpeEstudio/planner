<?php
$volverBase = '/proyectos/' . $p['id'];
// Tareas agrupadas por servicio del proyecto; las sueltas van a «Otras tareas».
$grupos = [];
foreach ($servicios as $s) {
    $grupos[$s['id']] = ['nombre' => $s['nombre'], 'pendientes' => [], 'hechas' => []];
}
$grupos[0] = ['nombre' => $servicios ? 'Otras tareas' : 'Tareas', 'pendientes' => [], 'hechas' => []];
foreach ($tareas as $t) {
    $g = isset($grupos[(int) $t['proyecto_servicio_id']]) ? (int) $t['proyecto_servicio_id'] : 0;
    $grupos[$g][$t['estado'] === 'hecha' ? 'hechas' : 'pendientes'][] = $t;
}
$hechas = array_merge(...array_values(array_map(fn ($g) => $g['hechas'], $grupos)));
$opcionesServicio = ['' => 'Ninguno'] + array_column($servicios, 'nombre', 'id');
$tiposRecurrencia = $tiposTarea;
?>
<p class="miga"><a href="<?= e(url($p['cliente_id'] ? '/clientes/' . $p['cliente_id'] . '#proyectos' : '/proyectos')) ?>"><?= icono('izquierda') ?><?= e($p['cliente_nombre'] ?: 'Proyectos') ?></a></p>

<header class="cabecera">
  <div>
    <h1><?= e($p['nombre']) ?></h1>
    <p class="subtitulo">
      <?= semaforo_html(semaforo_proyecto($p)) ?>
      <span class="estado estado--proyecto estado--<?= e($p['estado']) ?>"><?= e(nombre_estado_proyecto($p['estado'])) ?></span>
      <?php if ($p['cliente_id']): ?><a href="<?= e(url('/clientes/' . $p['cliente_id'])) ?>"><?= e($p['cliente_nombre']) ?></a> · <?php endif; ?>
      <?= e($p['tipo_nombre']) ?>
      <?php if (!$propio): ?>
        · <?= $p['fecha_inicio'] ? 'inicio ' . e(fecha($p['fecha_inicio'])) : 'sin inicio' ?> · <?= $p['fecha_entrega'] ? 'entrega ' . e(fecha($p['fecha_entrega'])) : 'sin entrega' ?>
      <?php endif; ?>
    </p>
  </div>
  <?php if (!$propio): ?>
  <form method="post" action="<?= e(url('/proyectos/' . $p['id'] . '/estado')) ?>" class="cambiar-estado">
    <?= campo_csrf() ?>
    <label class="sr" for="estado-proyecto">Estado del proyecto</label>
    <select id="estado-proyecto" name="estado"><?= opciones(array_map(fn ($e) => $e['nombre'], ESTADOS_PROYECTO), $p['estado']) ?></select>
    <button class="boton boton--borde" type="submit">Cambiar estado</button>
  </form>
  <?php endif; ?>
</header>

<?php if (!$propio): ?>
<section class="resumen">
  <div class="resumen__dato"><span class="resumen__cifra"><?= $recuento['por_hacer'] ?></span><span>sin hacer</span></div>
  <div class="resumen__dato"><span class="resumen__cifra"><?= $recuento['en_curso'] ?></span><span>en curso</span></div>
  <div class="resumen__dato"><span class="resumen__cifra"><?= $recuento['hechas'] ?></span><span>hechas</span></div>
  <div class="resumen__dato"><span class="resumen__cifra"><?= $recuento['total'] ?></span><span>total<?= $recuento['sub_total'] ? ' · ' . $recuento['sub_hechas'] . '/' . $recuento['sub_total'] . ' subtareas' : '' ?></span></div>
  <div class="resumen__dato"><span class="resumen__cifra"><?= e(formato_horas($recuento['minutos_pendientes'])) ?></span><span>de trabajo pendiente</span></div>
</section>
<?php endif; ?>

<?php if ($propio): ?>
<section class="tarjeta" id="recurrentes-pendientes">
  <h2>Recurrentes pendientes hasta hoy</h2>
  <?php if (!$recurrentesPendientes): ?><p class="vacio">Nada pendiente. Las próximas aparecerán el día que toquen.</p><?php endif; ?>
  <ul class="tareas-lista">
    <?php foreach ($recurrentesPendientes as $t): $t += ['tipo_icono' => 'repetir', 'tipo_nombre' => 'Recurrente', 'n_sub' => 0, 'n_sub_hechas' => 0]; $volver = $volverBase . '#recurrentes-pendientes'; ?>
      <?php require __DIR__ . '/../partes/tarea_fila.php'; ?>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section class="tarjeta" id="tareas">
  <h2><?= $propio ? 'Otras tareas propias' : 'Tareas' ?></h2>
  <?php if (!$tareas): ?><p class="vacio">Aún no hay tareas.</p><?php endif; ?>
  <?php foreach ($grupos as $gid => $g): if (!$g['pendientes'] && !$g['hechas']) { continue; } ?>
    <?php if (count($grupos) > 1): ?><h3><?= e($g['nombre']) ?> <small><?= count($g['hechas']) ?>/<?= count($g['pendientes']) + count($g['hechas']) ?></small></h3><?php endif; ?>
    <ul class="tareas-lista">
      <?php foreach ($g['pendientes'] as $i => $t): $volver = $volverBase . '#tarea-' . $t['id']; $mover = [$i === 0, $i === count($g['pendientes']) - 1]; ?>
        <?php require __DIR__ . '/../partes/tarea_fila.php'; ?>
      <?php endforeach; $mover = null; ?>
    </ul>
    <?php if (!$g['pendientes']): ?><p class="vacio">Todo hecho.</p><?php endif; ?>
  <?php endforeach; ?>

  <?php if ($hechas): ?>
    <details class="finalizadas">
      <summary>Tareas finalizadas (<?= count($hechas) ?>)</summary>
      <ul class="tareas-lista">
        <?php foreach ($hechas as $t): $volver = $volverBase . '#tareas'; ?>
          <?php require __DIR__ . '/../partes/tarea_fila.php'; ?>
        <?php endforeach; ?>
      </ul>
    </details>
  <?php endif; ?>

  <details class="anadir" id="nueva-tarea">
    <summary class="boton boton--borde"><?= icono('mas') ?><span>Nueva tarea</span></summary>
    <form method="post" action="<?= e(url('/tareas')) ?>" class="formulario">
      <?= campo_csrf() ?>
      <input type="hidden" name="proyecto_id" value="<?= (int) $p['id'] ?>">
      <input type="hidden" name="volver" value="proyecto">
      <div class="rejilla">
        <div class="campo"><label for="nt-n">Nombre</label><input id="nt-n" name="nombre" required maxlength="190"></div>
        <div class="campo"><label for="nt-t">Tipo</label><select id="nt-t" name="tipo_tarea_id"><?= opciones($tiposTarea, '') ?></select></div>
        <div class="campo"><label for="nt-h">Horas estimadas</label><input id="nt-h" name="horas" inputmode="decimal" placeholder="1,5"></div>
        <div class="campo"><label for="nt-p">Prioridad</label><select id="nt-p" name="prioridad"><?= opciones(PRIORIDADES, 'normal') ?></select></div>
        <?php if ($servicios): ?>
          <div class="campo"><label for="nt-s">Servicio</label><select id="nt-s" name="proyecto_servicio_id"><?= opciones($opcionesServicio, '') ?></select></div>
        <?php endif; ?>
        <div class="campo"><label for="nt-f">Fecha (opcional)</label><input id="nt-f" type="date" name="fecha"></div>
      </div>
      <div class="acciones"><button class="boton boton--principal" type="submit">Añadir tarea</button></div>
    </form>
  </details>
</section>

<?php if ($propio): ?>
<section class="tarjeta" id="recurrentes">
  <h2>Tareas recurrentes</h2>
  <p class="ayuda">La app crea sola cada ocurrencia. Si una no se hace, se queda pendiente como atrasada mientras se siguen creando las siguientes.</p>
  <ul class="lista">
    <?php foreach ($recurrencias as $r): ?>
      <li class="lista__fila<?= (int) $r['activa'] ? '' : ' inactivo' ?>">
        <details class="editable">
          <summary>
            <span class="tipo-icono"><?= icono('repetir') ?></span>
            <span class="tarea__cuerpo">
              <span class="lista__titulo"><?= e($r['nombre']) ?><?= (int) $r['activa'] ? '' : ' <span class="estado estado--apagado">En pausa</span>' ?></span>
              <span class="lista__meta"><?= e(describir_recurrencia($r)) ?> · <?= e(formato_horas((int) $r['minutos'])) ?> · <?= e($r['tipo_nombre']) ?></span>
            </span>
            <span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span>
          </summary>
          <?php $rec = $r; require __DIR__ . '/_form_recurrencia.php'; ?>
          <div class="acciones">
            <?= boton_accion('/recurrentes/' . $r['id'] . '/activar', (int) $r['activa'] ? 'Poner en pausa' : 'Reanudar') ?>
            <?= boton_accion('/recurrentes/' . $r['id'] . '/borrar', 'Borrar', 'papelera', '¿Borrar «' . $r['nombre'] . '»? Las ocurrencias pasadas se conservan.', 'boton boton--peligro') ?>
          </div>
        </details>
      </li>
    <?php endforeach; ?>
  </ul>
  <details class="anadir">
    <summary class="boton boton--borde"><?= icono('mas') ?><span>Nueva tarea recurrente</span></summary>
    <?php $rec = null; require __DIR__ . '/_form_recurrencia.php'; ?>
  </details>
</section>
<?php endif; ?>

<?php if (!$propio): ?>
<section class="tarjeta" id="servicios">
  <h2>Servicios del proyecto</h2>
  <p class="ayuda">Cada servicio guarda una copia de su plantilla: cambiar el servicio en Servicios no afecta a este proyecto.</p>
  <?php if (!$servicios): ?><p class="vacio">Sin servicios.</p><?php endif; ?>
  <ul class="lista">
    <?php foreach ($servicios as $s): $vals = json_decode((string) $s['valores'], true) ?: []; ?>
      <li class="lista__fila">
        <details class="editable">
          <summary>
            <span class="tarea__cuerpo">
              <span class="lista__titulo"><?= e($s['nombre']) ?></span>
              <span class="lista__meta">
                <?= $s['importe'] !== null ? e(importe((float) $s['importe'])) . ' sin IVA' : 'Sin importe' ?>
                <?php foreach ($vals as $k => $v): ?> · <?= e(numero_corto((float) $v)) ?> <?= e($k) ?><?php endforeach; ?>
                <?= (int) $s['gasto_asociado'] ? ' · con gasto asociado' : '' ?>
              </span>
            </span>
            <span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span>
          </summary>
          <form method="post" action="<?= e(url('/proyecto-servicios/' . $s['id'])) ?>" class="formulario formulario--linea">
            <?= campo_csrf() ?>
            <div class="campo"><label for="psi<?= $s['id'] ?>">Importe sin IVA (€)</label><input id="psi<?= $s['id'] ?>" name="importe" inputmode="decimal" value="<?= $s['importe'] !== null ? e(number_format((float) $s['importe'], 2, ',', '.')) : '' ?>"></div>
            <label class="interruptor"><input type="checkbox" name="gasto_asociado" value="1"<?= (int) $s['gasto_asociado'] ? ' checked' : '' ?>><span>Gasto asociado</span></label>
            <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
          </form>
          <p class="ayuda">Los gastos (concepto, importe y fecha) se apuntarán en la fase 7.</p>
          <div class="acciones"><?= boton_accion('/proyecto-servicios/' . $s['id'] . '/borrar', 'Quitar servicio', 'papelera', '¿Quitar «' . $s['nombre'] . '» del proyecto? Sus tareas se quedan en «Otras tareas».', 'boton boton--peligro') ?></div>
        </details>
      </li>
    <?php endforeach; ?>
  </ul>
  <form method="post" action="<?= e(url('/proyectos/' . $p['id'] . '/servicios')) ?>" class="formulario formulario--linea">
    <?= campo_csrf() ?>
    <div class="campo"><label for="as-s">Añadir servicio</label>
      <select id="as-s" name="servicio_id" required>
        <option value="">Elige un servicio</option>
        <?php foreach ($serviciosDisponibles as $tipo => $lista): ?>
          <optgroup label="<?= e($tipo) ?>"><?= opciones($lista, '') ?></optgroup>
        <?php endforeach; ?>
      </select></div>
    <div class="acciones"><button class="boton boton--borde" type="submit">Siguiente: qué incluye</button></div>
  </form>
</section>
<?php endif; ?>

<?php if ($p['cliente_id']): ?>
<section class="tarjeta" id="notas">
  <h2>Notas del proyecto</h2>
  <form method="post" action="<?= e(url('/clientes/' . $p['cliente_id'] . '/notas')) ?>" class="formulario">
    <?= campo_csrf() ?>
    <input type="hidden" name="proyecto_id" value="<?= (int) $p['id'] ?>">
    <input type="hidden" name="volver" value="proyecto">
    <div class="campo"><label for="pn">Nueva nota</label><textarea id="pn" name="texto" rows="2" required></textarea></div>
    <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Guardar nota</span></button></div>
  </form>
  <ul class="notas">
    <?php foreach ($notas as $n): ?>
      <li class="nota"><span class="nota__texto"><?= nl2br(e($n['texto'])) ?></span><span class="lista__meta"><?= e(fecha($n['creada'])) ?> · <a href="<?= e(url('/clientes/' . $p['cliente_id'] . '#nota-' . $n['id'])) ?>">editar en el cliente</a></span></li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="tarjeta" id="documentos">
  <h2>Documentos del proyecto</h2>
  <?php if (!$documentos): ?><p class="vacio">Sin documentos.</p><?php endif; ?>
  <ul class="lista">
    <?php foreach ($documentos as $d): ?>
      <li class="lista__fila">
        <a class="lista__enlace" href="<?= e(url('/documentos/' . $d['id'] . '/descargar')) ?>" target="_blank" rel="noopener">
          <span class="lista__titulo"><?= e($d['nombre']) ?></span>
          <span class="lista__meta"><?= e(TIPOS_DOCUMENTO[$d['tipo']] ?? $d['tipo']) ?> · <?= e(fecha($d['fecha'])) ?><?= $d['estado'] ? ' · ' . e($d['estado']) : '' ?></span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
  <p><a href="<?= e(url('/clientes/' . $p['cliente_id'] . '#documentos')) ?>">Subir un documento en la ficha del cliente</a></p>
</section>
<?php endif; ?>

<form method="post" action="<?= e(url('/proyectos/' . $p['id'])) ?>" class="tarjeta formulario" id="datos">
  <?= campo_csrf() ?>
  <h2>Datos del proyecto</h2>
  <div class="rejilla">
    <?= campo('nombre', 'Nombre', $p['nombre'], $errores, 'text', 'required maxlength="190"') ?>
    <?php if (!$propio): ?>
      <div class="campo"><label for="pd-c">Cliente</label><select id="pd-c" name="cliente_id"><?= opciones($clientes, $p['cliente_id']) ?></select></div>
    <?php endif; ?>
    <div class="campo"><label for="pd-t">Tipo principal</label><select id="pd-t" name="tipo_proyecto_id"><?= opciones($tiposProyecto, $p['tipo_proyecto_id']) ?></select></div>
    <?php if (!$propio): ?>
      <?= campo('fecha_inicio', 'Fecha de inicio', $p['fecha_inicio'], $errores, 'date') ?>
      <?= campo('fecha_entrega', 'Fecha de entrega', $p['fecha_entrega'], $errores, 'date') ?>
    <?php endif; ?>
  </div>
  <?= campo('notas', 'Notas internas', $p['notas'], $errores, 'textarea', 'rows="2"') ?>
  <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
</form>

<?php if (!$propio): ?>
<section class="tarjeta tarjeta--peligro">
  <h2>Borrar el proyecto</h2>
  <p class="ayuda">Se borran sus tareas y subtareas. Las notas y documentos se quedan en el cliente, sin proyecto.</p>
  <?= boton_accion('/proyectos/' . $p['id'] . '/borrar', 'Borrar proyecto', 'papelera', '¿Borrar «' . $p['nombre'] . '» y todas sus tareas? No se puede deshacer.', 'boton boton--peligro') ?>
</section>
<?php endif; ?>
