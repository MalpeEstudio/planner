<?php
$volverBase = '/proyectos/' . $p['id'];
$hoyIso = date('Y-m-d');
$opcionesServicio = ['' => 'Otras tareas'] + array_column($servicios, 'nombre', 'id');
$tiposRecurrencia = $tiposTarea;
$enlaceProyecto = fn (string $resto = '') => url('/proyectos/' . $p['id'] . $resto);

// Subtareas: van debajo de su madre en la lista por servicio.
$hijasDe = [];
foreach ($tareas as $t) {
    if ($t['padre_id']) {
        $hijasDe[(int) $t['padre_id']][] = $t;
    }
}
$tareasTop = array_values(array_filter($tareas, fn ($t) => !$t['padre_id']));
// Bloques de la pestaña Lista: por servicio (cada uno con su color) o por estado.
$bloques = [];
$hayEstadosPropios = (bool) array_filter($estados);
if ($agrupar === 'estado') {
    foreach ($columnas as $i => $c) {
        $bloques[$c['clave']] = ['nombre' => $c['nombre'], 'tono' => $c['color'], 'servicio' => null, 'tareas' => [], 'anadir' => $i === 0];
    }
    foreach ($tareas as $t) {
        $bloques[$t['columna']]['tareas'][] = $t;
    }
} else {
    foreach (array_values($servicios) as $i => $s) {
        $bloques['s' . $s['id']] = ['nombre' => $s['nombre'], 'tono' => $i % 8, 'servicio' => (int) $s['id'], 'tareas' => [], 'anadir' => true];
    }
    $bloques['s0'] = ['nombre' => $servicios ? 'Otras tareas' : 'Tareas', 'tono' => 7, 'servicio' => 0, 'tareas' => [], 'anadir' => true];
    foreach ($tareasTop as $t) {
        $clave = isset($bloques['s' . (int) $t['proyecto_servicio_id']]) ? 's' . (int) $t['proyecto_servicio_id'] : 's0';
        $bloques[$clave]['tareas'][] = $t;
    }
    if ($servicios && !$bloques['s0']['tareas']) {
        $bloques['s0']['vacio_plegado'] = true;
    }
}
$pestanas = ['lista' => 'Lista', 'tablero' => 'Tablero', 'resumen' => 'Resumen', 'archivos' => 'Archivos' . ($nDocumentos ? " ($nDocumentos)" : ''),
    'formularios' => 'Formularios' . ($formularios ? ' (' . count(array_filter($formularios, fn ($f) => $f['estado'] === 'recibido')) . '/' . count($formularios) . ')' : ''),
    'comentarios' => 'Comentarios' . ($comentarios ? ' (' . count($comentarios) . ')' : ''),
    'notas' => 'Notas' . ($notas ? ' (' . count($notas) . ')' : ''), 'configuracion' => 'Configuración'];
// Pinta una tarea y, debajo, sus subtareas.
$filaConHijas = function (array $t, string $volver, ?array $mover) use ($hijasDe) {
    $conProyecto = false;
    $hija = false;
    require __DIR__ . '/../partes/tarea_fila.php';
    foreach ($hijasDe[(int) $t['id']] ?? [] as $h) {
        $t = $h;
        $hija = true;
        $mover = null;
        require __DIR__ . '/../partes/tarea_fila.php';
    }
};
$horasTexto = fn (int $m) => $m ? formato_horas($m) : '0 h';
?>
<p class="miga"><a href="<?= e(url($p['cliente_id'] ? '/clientes/' . $p['cliente_id'] . '#proyectos' : '/proyectos')) ?>"><?= icono('izquierda') ?><?= e($p['cliente_nombre'] ?: 'Proyectos') ?></a></p>

<header class="cabecera cabecera--proyecto">
  <div class="cabecera__con-icono">
    <?php if ($tipo): ?><?= icono_tipo_html($tipo, 'grande') ?><?php endif; ?>
    <div>
      <h1><?= e($p['nombre']) ?></h1>
      <p class="subtitulo">
        <?= semaforo_html(semaforo_proyecto($p)) ?>
        <span class="estado estado--proyecto estado--<?= e($p['estado']) ?>"><?= e(nombre_estado_proyecto($p['estado'])) ?></span>
        <?php if ($pausa): ?><a href="#pausas"><?= pausa_html($pausa) ?></a><?php endif; ?>
        <?php if ($p['cliente_id']): ?><a href="<?= e(url('/clientes/' . $p['cliente_id'])) ?>"><?= e($p['cliente_nombre']) ?></a> · <?php endif; ?>
        <?= e($p['tipo_nombre']) ?>
        <?php if (!$propio): ?>
          · <?= $p['fecha_inicio'] ? 'inicio ' . e(fecha($p['fecha_inicio'])) : 'sin inicio' ?> ·
          <?php $tarde = $p['fecha_entrega'] && $p['fecha_entrega'] < $hoyIso && $p['estado'] !== 'terminado'; ?>
          <span class="<?= $tarde ? 'atrasada' : '' ?>"><?= $p['fecha_entrega'] ? 'entrega ' . e(fecha($p['fecha_entrega'])) . ((int) $p['entrega_fija'] ? ' (fija)' : '') : 'sin entrega' ?></span>
        <?php endif; ?>
      </p>
    </div>
  </div>
  <?php if (!$propio): ?>
  <form method="post" action="<?= e($enlaceProyecto('/estado')) ?>" class="cambiar-estado">
    <?= campo_csrf() ?>
    <label class="sr" for="estado-proyecto">Estado del proyecto</label>
    <select id="estado-proyecto" name="estado"><?= opciones(array_map(fn ($e) => $e['nombre'], ESTADOS_PROYECTO), $p['estado']) ?></select>
    <button class="boton boton--borde" type="submit">Cambiar estado</button>
  </form>
  <?php endif; ?>
</header>

<nav class="ficha__pestanas" data-pestanas aria-label="Partes del proyecto">
  <?php foreach ($pestanas as $clave => $texto): ?>
    <a href="#<?= e($clave) ?>" class="ficha__pestana" data-pestana-enlace="<?= e($clave) ?>"><?= e($texto) ?></a>
  <?php endforeach; ?>
</nav>

<?php /* ================= Lista ================= */ ?>
<div class="ficha__parte" id="lista" data-pestana="lista">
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

  <div class="lista-barra" id="tareas">
    <nav class="pestanas pestanas--suaves" aria-label="Agrupar tareas">
      <a class="pestana<?= $agrupar === 'servicio' ? ' activa' : '' ?>" href="<?= e($enlaceProyecto('#lista')) ?>"<?= $agrupar === 'servicio' ? ' aria-current="page"' : '' ?>>Por servicio</a>
      <a class="pestana<?= $agrupar === 'estado' ? ' activa' : '' ?>" href="<?= e($enlaceProyecto('?agrupar=estado#lista')) ?>"<?= $agrupar === 'estado' ? ' aria-current="page"' : '' ?>>Por estado</a>
    </nav>
    <a class="boton boton--borde" href="<?= e($enlaceProyecto('/biblioteca')) ?>"><?= icono('capas') ?><span>Añadir de la biblioteca</span></a>
  </div>

  <?php if (!$tareas): ?>
    <section class="tarjeta vacio-grande">
      <p>Este proyecto aún no tiene tareas.</p>
      <p><a class="boton boton--principal" href="<?= e($enlaceProyecto('/biblioteca')) ?>"><?= icono('capas') ?><span>Elegir de la biblioteca</span></a></p>
      <p class="ayuda">O escribe una tarea en el bloque de abajo.</p>
    </section>
  <?php endif; ?>

  <?php $primerAnadir = true; foreach ($bloques as $clave => $b):
    $pendientes = array_values(array_filter($b['tareas'], fn ($t) => $t['estado'] !== 'hecha'));
    $hechasB = array_values(array_filter($b['tareas'], fn ($t) => $t['estado'] === 'hecha'));
    $minutosB = array_sum(array_map(fn ($t) => minutos_tarea_total($t), $b['tareas']));
    if (!empty($b['vacio_plegado'])): ?>
      <details class="bloque bloque--plegado tono-borde--<?= $b['tono'] ?>">
        <summary class="bloque__cabeza"><span class="bloque__marca tono--<?= $b['tono'] ?>"></span><span class="bloque__nombre"><?= e($b['nombre']) ?></span><span class="lista__meta">sin tareas · añadir una suelta</span></summary>
    <?php else: ?>
      <section class="bloque tono-borde--<?= $b['tono'] ?>" id="bloque-<?= e($clave) ?>">
        <h2 class="bloque__cabeza">
          <span class="bloque__marca tono--<?= $b['tono'] ?>"></span>
          <span class="bloque__nombre"><?= e($b['nombre']) ?></span>
          <span class="lista__meta"><?= $agrupar === 'estado' ? count($b['tareas']) : count($hechasB) . '/' . count($b['tareas']) ?> · <?= e($horasTexto($minutosB)) ?></span>
        </h2>
    <?php endif; ?>
        <?php if ($agrupar === 'estado'): ?>
          <ul class="tareas-lista">
            <?php foreach ($b['tareas'] as $t): $volver = $volverBase . '?agrupar=estado#tarea-' . $t['id']; ?>
              <?php require __DIR__ . '/../partes/tarea_fila.php'; ?>
            <?php endforeach; ?>
          </ul>
          <?php if (!$b['tareas']): ?><p class="vacio">Nada aquí.</p><?php endif; ?>
        <?php else: ?>
          <ul class="tareas-lista">
            <?php foreach ($pendientes as $i => $t): ?>
              <?php $filaConHijas($t, $volverBase . '#tarea-' . $t['id'], [$i === 0, $i === count($pendientes) - 1]); ?>
            <?php endforeach; ?>
          </ul>
          <?php if (!$pendientes && $b['tareas']): ?><p class="vacio">Todo hecho.</p><?php endif; ?>
          <?php if ($hechasB): ?>
            <details class="finalizadas">
              <summary><?= count($hechasB) ?> hecha<?= count($hechasB) === 1 ? '' : 's' ?></summary>
              <ul class="tareas-lista">
                <?php foreach ($hechasB as $t): ?>
                  <?php $filaConHijas($t, $volverBase . '#tarea-' . $t['id'], null); ?>
                <?php endforeach; ?>
              </ul>
            </details>
          <?php endif; ?>
        <?php endif; ?>

        <?php if ($b['anadir']): $idf = 'nt-' . $clave; ?>
          <details class="bloque__anadir"<?= $primerAnadir ? ' id="nueva-tarea"' : '' ?>>
            <summary><?= icono('mas') ?><span>Añadir tarea</span></summary>
            <form method="post" action="<?= e(url('/tareas')) ?>" class="formulario bloque__formulario">
              <?= campo_csrf() ?>
              <input type="hidden" name="proyecto_id" value="<?= (int) $p['id'] ?>">
              <input type="hidden" name="volver" value="proyecto">
              <div class="bloque__campos">
                <div class="campo campo--ancho"><label for="<?= $idf ?>-n">Nombre</label><input id="<?= $idf ?>-n" name="nombre" required maxlength="190"></div>
                <div class="campo"><label for="<?= $idf ?>-h">Horas</label><input id="<?= $idf ?>-h" name="horas" inputmode="decimal" placeholder="1,5" size="4"></div>
                <div class="campo"><label for="<?= $idf ?>-t">Tipo</label><select id="<?= $idf ?>-t" name="tipo_tarea_id"><?= opciones($tiposTarea, '') ?></select></div>
                <?php if ($b['servicio'] !== null): ?>
                  <input type="hidden" name="proyecto_servicio_id" value="<?= (int) $b['servicio'] ?>">
                <?php elseif ($servicios): ?>
                  <div class="campo"><label for="<?= $idf ?>-s">Servicio</label><select id="<?= $idf ?>-s" name="proyecto_servicio_id"><?= opciones($opcionesServicio, '') ?></select></div>
                <?php endif; ?>
                <div class="campo"><label for="<?= $idf ?>-f">Fecha (opcional)</label><input id="<?= $idf ?>-f" type="date" name="fecha"></div>
              </div>
              <?= campo_etiquetas([], $idf . '-etq') ?>
              <div class="acciones">
                <button class="boton boton--principal" type="submit">Añadir tarea</button>
                <a class="boton boton--texto" href="<?= e($enlaceProyecto('/biblioteca' . ($b['servicio'] ? '?bloque=' . $b['servicio'] : ''))) ?>"><?= icono('capas') ?><span>O elegir de la biblioteca</span></a>
              </div>
            </form>
          </details>
        <?php $primerAnadir = false; endif; ?>
    <?php if (!empty($b['vacio_plegado'])): ?></details><?php else: ?></section><?php endif; ?>
  <?php endforeach; ?>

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
</div>

<?php /* ================= Tablero ================= */ ?>
<div class="ficha__parte" id="tablero" data-pestana="tablero">
  <p class="ayuda">Las tarjetas se mueven con sus botones<?= $hayEstadosPropios ? ' o con el desplegable de estado' : '' ?>. Las tareas hechas se pueden reabrir.<?= $hayEstadosPropios ? '' : ' Puedes crear estados propios en Configuración.' ?></p>
  <div class="desliza" data-desliza>
    <div class="kanban kanban--proyecto">
      <?php foreach ($columnas as $col): $k = $col['clave']; $items = array_values(array_filter($tareas, fn ($t) => $t['columna'] === $k)); ?>
        <section class="kanban__columna kanban__columna--<?= e($col['bloque']) ?> tono-borde--<?= (int) $col['color'] ?>" aria-labelledby="pcol-<?= e($k) ?>">
          <h2 class="kanban__titulo" id="pcol-<?= e($k) ?>"><span class="kanban__nombre"><span class="bloque__marca tono--<?= (int) $col['color'] ?>"></span><?= e($col['nombre']) ?></span> <span class="contador"><?= count($items) ?></span></h2>
          <?php if ($col['estado_id']): ?><p class="kanban__bloque"><?= e(BLOQUES_TAREA[$col['bloque']]) ?></p><?php endif; ?>
          <?php if (!$items): ?><p class="kanban__vacio">Nada aquí.</p><?php endif; ?>
          <ul class="kanban__tarjetas">
            <?php foreach ($items as $t): $volver = $volverBase . '#tablero'; $conProyecto = false; $selectorEstado = $hayEstadosPropios; ?>
              <?php require __DIR__ . '/../partes/tarjeta_tarea.php'; ?>
            <?php endforeach; $selectorEstado = false; ?>
          </ul>
        </section>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php /* ================= Resumen ================= */ ?>
<div class="ficha__parte" id="resumen" data-pestana="resumen">
  <?php $f = $facturacion; ?>
  <?php if (!$propio): ?>
  <section class="resumen resumen--facturacion" aria-label="Facturación">
    <div class="resumen__dato"><span class="resumen__cifra"><?= e(euros($f['ingreso'])) ?></span><span>ingreso (vendido, sin IVA)</span></div>
    <div class="resumen__dato"><span class="resumen__cifra"><?= e(euros($f['coste'])) ?></span><span>coste · <?= e($horasTexto($f['minutos_reales'])) ?> × <?= e(euros($f['coste_hora'])) ?>/h</span></div>
    <div class="resumen__dato"><span class="resumen__cifra"><?= e(euros($f['gastos'])) ?></span><span>gastos</span></div>
    <div class="resumen__dato resumen__dato--<?= $f['rentabilidad'] < 0 ? 'negativo' : 'positivo' ?>"><span class="resumen__cifra"><?= e(euros($f['rentabilidad'])) ?></span><span>rentabilidad<?= $f['margen'] !== null ? ' · ' . e(str_replace('.', ',', (string) $f['margen'])) . ' %' : '' ?></span></div>
  </section>
  <?php if ((float) $f['coste_hora'] <= 0): ?><p class="ayuda">Sin coste por hora no se calcula el coste del trabajo. Ponlo en <a href="<?= e(url('/ajustes')) ?>">Ajustes</a> o en la <a href="#facturacion">configuración de este proyecto</a>.</p><?php endif; ?>
  <?php endif; ?>
  <section class="resumen">
    <div class="resumen__dato"><span class="resumen__cifra"><?= $recuento['por_hacer'] ?></span><span>por hacer</span></div>
    <div class="resumen__dato"><span class="resumen__cifra"><?= $recuento['en_curso'] ?></span><span>en curso</span></div>
    <div class="resumen__dato"><span class="resumen__cifra"><?= $recuento['hechas'] ?></span><span>hechas<?= $recuento['sub_total'] ? ' · ' . $recuento['sub_hechas'] . '/' . $recuento['sub_total'] . ' de checklist' : '' ?></span></div>
    <div class="resumen__dato"><span class="resumen__cifra"><?= e($horasTexto($horas['reales'])) ?></span><span>reales de <?= e($horasTexto($horas['estimados'])) ?> estimadas</span></div>
    <div class="resumen__dato"><span class="resumen__cifra"><?= e($horasTexto($minutosMes)) ?></span><span>trabajadas este mes</span></div>
  </section>

  <?php foreach (['por_servicio' => 'Horas por servicio', 'por_tipo' => 'Horas por tipo de tarea'] as $clave => $titulo): ?>
    <section class="tarjeta">
      <h2><?= e($titulo) ?></h2>
      <?php if (!$horas[$clave]): ?>
        <p class="vacio">Sin tareas todavía.</p>
      <?php else: ?>
        <div class="tabla__desliza">
          <table class="tabla tabla--horas">
            <thead><tr><th scope="col"><?= $clave === 'por_servicio' ? 'Servicio' : 'Tipo' ?></th><th scope="col" class="num">Hechas</th><th scope="col" class="num">Estimadas</th><th scope="col" class="num">Reales</th><th scope="col">Consumido</th></tr></thead>
            <tbody>
              <?php foreach ($horas[$clave] as $g): $pasa = $g['reales'] > $g['estimados']; ?>
                <tr>
                  <td><?= e($g['nombre']) ?></td>
                  <td class="num"><?= $g['hechas'] ?>/<?= $g['tareas'] ?></td>
                  <td class="num nowrap"><?= e($horasTexto($g['estimados'])) ?></td>
                  <td class="num nowrap<?= $pasa ? ' atrasada' : '' ?>"><?= e($horasTexto($g['reales'])) ?></td>
                  <td><?= barra_progreso($g['reales'], max(1, $g['estimados']), $g['estimados'] ? round($g['reales'] / $g['estimados'] * 100) . ' %' : '—') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>

  <?php require __DIR__ . '/_pausas.php'; ?>
</div>

<?php /* ================= Archivos ================= */ ?>
<div class="ficha__parte" id="archivos" data-pestana="archivos">
  <form method="post" action="<?= e($enlaceProyecto('/archivos')) ?>" enctype="multipart/form-data" class="tarjeta formulario subida" id="documentos" data-subida>
    <?= campo_csrf() ?>
    <label class="subida__zona" for="ar-a" data-subida-zona>
      <?= icono('descargar') ?>
      <span class="subida__texto" data-subida-texto>Arrastra aquí los archivos o pulsa para elegirlos</span>
      <span class="ayuda">PDF, imágenes, Office, ZIP, AI, PSD… hasta 50 MB cada uno.</span>
    </label>
    <input id="ar-a" class="subida__input" type="file" name="archivo[]" multiple required>
    <div class="rejilla">
      <div class="campo"><label for="ar-c">Carpeta</label>
        <input id="ar-c" name="carpeta" list="ar-carpetas" maxlength="120" placeholder="Sin carpeta">
        <datalist id="ar-carpetas"><?php foreach (array_keys($carpetas) as $c): if ($c !== ''): ?><option value="<?= e($c) ?>"><?php endif; endforeach; ?></datalist>
      </div>
      <div class="campo"><label for="ar-t">Tipo</label><select id="ar-t" name="tipo"><?= opciones(TIPOS_DOCUMENTO, 'otro') ?></select></div>
    </div>
    <div class="acciones"><button class="boton boton--principal" type="submit"><?= icono('mas') ?><span>Subir</span></button></div>
  </form>

  <?php if (!$carpetas): ?><section class="tarjeta"><p class="vacio">Sin archivos.</p></section><?php endif; ?>
  <?php foreach ($carpetas as $carpeta => $docs): ?>
    <section class="tarjeta carpeta">
      <h2 class="carpeta__nombre"><?= icono('carpeta') ?><span><?= $carpeta === '' ? 'Sin carpeta' : e((string) $carpeta) ?></span> <small class="lista__meta"><?= count($docs) ?></small></h2>
      <ul class="lista">
        <?php foreach ($docs as $d): ?>
          <li class="lista__fila">
            <details class="editable">
              <summary>
                <a class="lista__enlace" href="<?= e(url('/documentos/' . $d['id'] . '/descargar')) ?>" target="_blank" rel="noopener">
                  <span class="lista__titulo"><?= e($d['nombre']) ?></span>
                  <span class="lista__meta"><?= e(TIPOS_DOCUMENTO[$d['tipo']] ?? $d['tipo']) ?> · <?= e(fecha($d['fecha'])) ?> · <?= e(tamano_legible((int) $d['tamano'])) ?><?= $d['estado'] ? ' · ' . e($d['estado']) : '' ?></span>
                </a>
                <span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span>
              </summary>
              <form method="post" action="<?= e(url('/documentos/' . $d['id'])) ?>" class="formulario formulario--linea">
                <?= campo_csrf() ?>
                <input type="hidden" name="volver" value="proyecto">
                <input type="hidden" name="proyecto_id" value="<?= (int) $p['id'] ?>">
                <div class="campo"><label for="dn<?= $d['id'] ?>">Nombre</label><input id="dn<?= $d['id'] ?>" name="nombre" value="<?= e($d['nombre']) ?>" maxlength="190"></div>
                <div class="campo"><label for="dc<?= $d['id'] ?>">Carpeta</label><input id="dc<?= $d['id'] ?>" name="carpeta" list="ar-carpetas" value="<?= e($d['carpeta']) ?>" maxlength="120" placeholder="Sin carpeta"></div>
                <div class="campo"><label for="dt<?= $d['id'] ?>">Tipo</label><select id="dt<?= $d['id'] ?>" name="tipo"><?= opciones(TIPOS_DOCUMENTO, $d['tipo']) ?></select></div>
                <div class="campo"><label for="df<?= $d['id'] ?>">Fecha</label><input id="df<?= $d['id'] ?>" type="date" name="fecha" value="<?= e($d['fecha']) ?>"></div>
                <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
              </form>
              <div class="acciones"><?= boton_accion('/documentos/' . $d['id'] . '/borrar', 'Borrar', 'papelera', '¿Borrar «' . $d['nombre'] . '»?', 'boton boton--peligro', ['volver' => 'proyecto']) ?></div>
            </details>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endforeach; ?>
  <?php if ($p['cliente_id']): ?><p class="ayuda">Los archivos del proyecto también salen en la ficha de <?= e($p['cliente_nombre']) ?>.</p><?php endif; ?>
</div>

<?php /* ================= Formularios ================= */ ?>
<div class="ficha__parte" id="formularios" data-pestana="formularios">
  <?php require __DIR__ . '/_formularios.php'; ?>
</div>

<?php /* ================= Comentarios ================= */ ?>
<div class="ficha__parte" id="comentarios" data-pestana="comentarios">
  <section class="tarjeta">
    <p class="ayuda">Comentarios del proyecto y de todas sus tareas, del más nuevo al más antiguo. Las notas internas siguen en «Notas».</p>
    <?php $rutaNuevo = '/proyectos/' . $p['id'] . '/comentarios'; $enProyecto = true; require __DIR__ . '/../partes/comentarios.php'; ?>
  </section>
</div>

<?php /* ================= Notas ================= */ ?>
<div class="ficha__parte" id="notas" data-pestana="notas">
  <form method="post" action="<?= e($enlaceProyecto('/notas')) ?>" class="tarjeta formulario">
    <?= campo_csrf() ?>
    <div class="campo"><label for="pn">Nueva nota</label><textarea id="pn" name="texto" rows="3" required></textarea></div>
    <div class="acciones"><button class="boton boton--principal" type="submit"><?= icono('mas') ?><span>Guardar nota</span></button></div>
  </form>
  <?php if (!$notas): ?><section class="tarjeta"><p class="vacio">Sin notas.</p></section><?php endif; ?>
  <?php if ($notas): ?>
  <section class="tarjeta">
    <ul class="notas">
      <?php foreach ($notas as $n): ?>
        <li class="nota" id="nota-<?= (int) $n['id'] ?>">
          <details class="editable">
            <summary>
              <span class="nota__texto"><?= nl2br(e($n['texto'])) ?></span>
              <span class="lista__meta"><?= e(fecha($n['creada'])) ?><?= $n['actualizada'] ? ' · editada' : '' ?></span>
              <span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span>
            </summary>
            <form method="post" action="<?= e(url('/notas/' . $n['id'])) ?>" class="formulario">
              <?= campo_csrf() ?>
              <input type="hidden" name="volver" value="proyecto">
              <input type="hidden" name="proyecto_id" value="<?= (int) $p['id'] ?>">
              <div class="campo"><label for="ne<?= $n['id'] ?>">Nota</label><textarea id="ne<?= $n['id'] ?>" name="texto" rows="3" required><?= e($n['texto']) ?></textarea></div>
              <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
            </form>
            <div class="acciones"><?= boton_accion('/notas/' . $n['id'] . '/borrar', 'Borrar nota', 'papelera', '¿Borrar esta nota?', 'boton boton--peligro', ['volver' => 'proyecto']) ?></div>
          </details>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>
</div>

<?php /* ================= Configuración ================= */ ?>
<div class="ficha__parte" id="configuracion" data-pestana="configuracion">
  <form method="post" action="<?= e($enlaceProyecto()) ?>" class="tarjeta formulario" id="datos">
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
    <?php if (!$propio): ?>
      <label class="interruptor"><input type="checkbox" name="entrega_fija" value="1"<?= (int) $p['entrega_fija'] ? ' checked' : '' ?>><span>Fecha de entrega fija</span></label>
      <p class="ayuda">Con la entrega fija, el semáforo sigue contando aunque el proyecto esté en pausa o en revisión, y la app nunca mueve la fecha.</p>
    <?php endif; ?>
    <?= campo('notas', 'Notas internas', $p['notas'], $errores, 'textarea', 'rows="2"') ?>
    <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
  </form>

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
            <p class="ayuda">Los gastos de este servicio se apuntan en <a href="#facturacion">Facturación y costes</a>.</p>
            <div class="acciones"><?= boton_accion('/proyecto-servicios/' . $s['id'] . '/borrar', 'Quitar servicio', 'papelera', '¿Quitar «' . $s['nombre'] . '» del proyecto? Sus tareas se quedan en «Otras tareas».', 'boton boton--peligro') ?></div>
          </details>
        </li>
      <?php endforeach; ?>
    </ul>
    <form method="post" action="<?= e($enlaceProyecto('/servicios')) ?>" class="formulario formulario--linea">
      <?= campo_csrf() ?>
      <div class="campo"><label for="as-s">Añadir servicio</label>
        <select id="as-s" name="servicio_id" required>
          <option value="">Elige un servicio</option>
          <?php foreach ($serviciosDisponibles as $tipoNombre => $lista): ?>
            <optgroup label="<?= e($tipoNombre) ?>"><?= opciones($lista, '') ?></optgroup>
          <?php endforeach; ?>
        </select></div>
      <div class="acciones"><button class="boton boton--borde" type="submit">Siguiente: qué incluye</button></div>
    </form>
  </section>

  <?php require __DIR__ . '/_facturacion.php'; ?>
  <?php endif; ?>

  <?php require __DIR__ . '/_estados.php'; ?>

  <section class="tarjeta">
    <h2>Tipos de tarea y miembros</h2>
    <p class="ayuda">Los tipos de tarea son los mismos para todos los proyectos: se cambian en <a href="<?= e(url('/tipos-tarea')) ?>">Tipos de tarea</a>. Los miembros del proyecto, con la carga de trabajo de cada persona, llegarán con la fase 9 (Personal).</p>
  </section>

  <?php if (!$propio): ?>

  <section class="tarjeta tarjeta--peligro">
    <h2>Borrar el proyecto</h2>
    <p class="ayuda">Se borran sus tareas, subtareas, checklists y comentarios. <?= $p['cliente_id'] ? 'Las notas y archivos se quedan en el cliente, sin proyecto.' : 'Como no tiene cliente, sus notas y archivos se borran también.' ?></p>
    <?= boton_accion('/proyectos/' . $p['id'] . '/borrar', 'Borrar proyecto', 'papelera', '¿Borrar «' . $p['nombre'] . '» y todas sus tareas? No se puede deshacer.', 'boton boton--peligro') ?>
  </section>
  <?php endif; ?>
</div>
