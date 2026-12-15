<?php
unset($clientes['']);
$cuantos = fn (array $a, string $uno, string $varios) => count($a) . ' ' . (count($a) === 1 ? $uno : $varios);
$resumen = function (array $pg) use ($cuantos): string {
    $d = datos_pagina($pg);
    return match ($pg['tipo']) {
        'portada' => $d['titulo'] . ($d['subtitulo'] !== '' ? ' · ' . $d['subtitulo'] : ''),
        'servicios' => $cuantos($d['items'], 'servicio', 'servicios'),
        'separador' => trim($d['numero'] . ' ' . $d['titulo']),
        'texto', 'cierre' => $d['titulo'],
        'columnas' => trim($d['titulo'] . ' · ' . $cuantos($d['columnas'], 'columna', 'columnas'), ' ·'),
        'imagenes' => trim($d['titulo'] . ' · ' . $cuantos($d['imagenes'], 'imagen', 'imágenes'), ' ·'),
        'precios' => trim($d['titulo'] . ' · ' . $cuantos($d['filas'], 'concepto', 'conceptos'), ' ·'),
        'linea_tiempo' => trim($d['titulo'] . ' · ' . $cuantos($d['fases'], 'fase', 'fases'), ' ·'),
        'condiciones' => $d['titulo'],
        default => '',
    };
};
$pid = (int) $p['id'];
?>
<p class="miga"><a href="<?= e(url('/propuestas')) ?>"><?= icono('izquierda') ?>Propuestas</a></p>
<header class="cabecera">
  <div>
    <h1><?= e($p['nombre']) ?> <span class="estado estado--doc-<?= e($p['estado']) ?>"><?= e(ESTADO_PROPUESTA[$p['estado']]) ?></span></h1>
    <p class="subtitulo">
      <a href="<?= e(url('/clientes/' . $p['cliente_id'])) ?>"><?= e($p['cliente_nombre']) ?></a> · <?= e(fecha($p['fecha'])) ?>
      <?php if ($proyecto): ?> · proyecto <a href="<?= e(url('/proyectos/' . $proyecto['id'])) ?>"><?= e($proyecto['nombre']) ?></a><?php endif; ?>
      <?php if ($documento): ?> · <a href="<?= e(url('/documentos/' . $documento['id'] . '/descargar')) ?>">PDF guardado el <?= e(fecha(substr($documento['subido'], 0, 10))) ?></a><?php endif; ?>
    </p>
  </div>
  <div class="acciones">
    <a class="boton boton--borde" href="<?= e(url('/propuestas/' . $pid . '/pdf')) ?>" target="_blank" rel="noopener"><?= icono('ojo') ?><span>Ver PDF</span></a>
    <?= boton_accion('/propuestas/' . $pid . '/guardar-pdf', 'Guardar PDF en el cliente', 'descargar', '', 'boton boton--borde') ?>
  </div>
</header>

<section class="tarjeta estado-doc">
  <h2>Estado</h2>
  <div class="acciones">
    <?php if ($p['estado'] === 'borrador'): ?>
      <?= boton_accion('/propuestas/' . $pid . '/estado', 'Marcar como enviada', 'correo', '', 'boton boton--principal', ['estado' => 'enviado']) ?>
      <?= boton_accion('/propuestas/' . $pid . '/estado', 'Aceptada', 'check', '¿Marcar la propuesta como aceptada?', 'boton boton--borde', ['estado' => 'aceptado']) ?>
    <?php elseif ($p['estado'] === 'enviado'): ?>
      <?= boton_accion('/propuestas/' . $pid . '/estado', 'Aceptada', 'check', '¿Marcar la propuesta como aceptada?', 'boton boton--principal', ['estado' => 'aceptado']) ?>
      <?= boton_accion('/propuestas/' . $pid . '/estado', 'Rechazada', 'cerrar', '¿Marcar la propuesta como rechazada?', 'boton boton--borde', ['estado' => 'rechazado']) ?>
      <?= boton_accion('/propuestas/' . $pid . '/estado', 'Volver a borrador para editar', 'lapiz', '', 'boton boton--texto', ['estado' => 'borrador']) ?>
    <?php elseif ($p['estado'] === 'rechazado'): ?>
      <?= boton_accion('/propuestas/' . $pid . '/estado', 'Volver a enviada', 'deshacer', '', 'boton boton--borde', ['estado' => 'enviado']) ?>
      <?= boton_accion('/propuestas/' . $pid . '/estado', 'Volver a borrador', 'lapiz', '', 'boton boton--texto', ['estado' => 'borrador']) ?>
    <?php else: ?>
      <?php if (!$proyecto): ?><a class="boton boton--principal" href="<?= e(url('/proyectos/nuevo?propuesta=' . $pid)) ?>"><?= icono('carpeta') ?><span>Crear el proyecto</span></a><?php endif; ?>
      <?= boton_accion('/propuestas/' . $pid . '/estado', 'Deshacer la aceptación', 'deshacer', '¿Deshacer la aceptación? Vuelve a «Enviada».', 'boton boton--texto', ['estado' => 'enviado']) ?>
    <?php endif; ?>
  </div>
  <p class="ayuda">
    <?= match ($p['estado']) {
        'borrador' => 'Al marcarla como enviada se guarda su PDF en los documentos del cliente y deja de poder editarse.',
        'enviado' => 'Cuando el cliente responda, márcala como aceptada o rechazada. Al aceptarla, la app te lleva a crear el proyecto.',
        'aceptado' => 'Aceptada el ' . fecha(substr((string) $p['aceptada_en'], 0, 10)) . '.',
        default => 'Rechazada.',
    } ?>
  </p>
</section>

<?php if ($editable): ?>
<form method="post" action="<?= e(url('/propuestas/' . $pid)) ?>" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <h2>Datos</h2>
  <div class="rejilla">
    <div class="campo"><label for="pp-c">Cliente</label><select id="pp-c" name="cliente_id"><?= opciones($clientes, $p['cliente_id']) ?></select></div>
    <?= campo('fecha', 'Fecha', $p['fecha'], $errores, 'date', 'required') ?>
    <div class="campo"><label for="pp-pr">Proyecto ya creado <small class="ayuda">opcional</small></label><select id="pp-pr" name="proyecto_id"><option value="">Ninguno (se crea al aceptar)</option><?= opciones($proyectos, $p['proyecto_id'] ?? '') ?></select></div>
    <div class="campo"><label for="pp-pl">Plantilla</label><select id="pp-pl" name="plantilla_id"><option value="">Sin plantilla</option><?= opciones($plantillas, $p['plantilla_id'] ?? '') ?></select>
      <small class="ayuda">Cambiar la plantilla cambia el aspecto, no las condiciones de abajo.</small></div>
  </div>
  <p class="ayuda">Si cambias el cliente o la fecha, el nombre se rehace (Cliente-AAAAMMDD).</p>
  <div class="acciones"><button class="boton boton--principal" type="submit">Guardar datos</button></div>
</form>
<?php endif; ?>

<section class="tarjeta" id="paginas">
  <h2>Páginas <span class="contador"><?= count($paginas) ?></span></h2>
  <?php $conDesborde = array_filter($paginas, fn ($x) => !empty($x['desborde'])); ?>
  <?php if ($conDesborde): ?><p class="aviso-desborde">Hay <?= count($conDesborde) === 1 ? 'una página' : count($conDesborde) . ' páginas' ?> con contenido que no cabe en el diseño de la plantilla y sale cortado en el PDF. Entra y recorta el texto (o cambia el diseño en la plantilla).</p><?php endif; ?>
  <?php if (!$paginas): ?><p class="vacio">La propuesta no tiene páginas. Añade la primera abajo.</p><?php endif; ?>
  <ol class="lista paginas-prop">
    <?php foreach ($paginas as $i => $pg): $gid = (int) $pg['id']; ?>
      <li class="lista__fila" id="pagina-<?= $gid ?>">
        <span class="tarea__num"><?= $i + 1 ?></span>
        <a class="lista__crece" href="<?= e(url('/paginas/' . $gid)) ?>">
          <span class="lista__titulo"><?= e(TIPOS_PAGINA[$pg['tipo']][0]) ?></span>
          <span class="lista__meta"><?= e($resumen($pg) ?: 'Sin rellenar') ?></span>
          <?php if (!empty($pg['desborde'])): ?><span class="marca-desborde">No cabe: <?= e($pg['desborde']) ?></span><?php endif; ?>
        </a>
        <a class="boton-icono" href="<?= e(url('/paginas/' . $gid . '/pdf')) ?>" target="_blank" rel="noopener" aria-label="Ver la página <?= $i + 1 ?> en PDF" title="Ver en PDF"><?= icono('ojo') ?></a>
        <?php if ($editable): ?>
          <?= boton_accion('/paginas/' . $gid . '/duplicar', 'Duplicar página ' . ($i + 1), 'copiar', '', 'boton-icono') ?>
          <?= boton_accion('/paginas/' . $gid . '/borrar', 'Borrar página ' . ($i + 1), 'papelera', '¿Borrar la página «' . TIPOS_PAGINA[$pg['tipo']][0] . '»?', 'boton-icono boton-icono--peligro') ?>
          <?= botones_mover('/paginas/' . $gid . '/mover', 'página ' . ($i + 1), $i === 0, $i === count($paginas) - 1) ?>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>
  <?php if ($editable): ?>
    <form method="post" action="<?= e(url('/propuestas/' . $pid . '/paginas')) ?>" class="anadir-linea">
      <?= campo_csrf() ?>
      <div class="campo"><label for="pp-tipo">Página nueva</label><select id="pp-tipo" name="tipo" required><option value="">Elige el tipo…</option>
        <?php foreach (TIPOS_PAGINA as $k => [$nombre, $desc]): ?><option value="<?= $k ?>"><?= e($nombre . ' — ' . $desc) ?></option><?php endforeach; ?>
      </select></div>
      <button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Añadir página</span></button>
    </form>
    <p class="ayuda">Se añade al final; luego la subes o bajas con las flechas.</p>
  <?php endif; ?>
</section>

<section class="tarjeta" id="condiciones">
  <h2>Términos y condiciones de esta propuesta <span class="contador"><?= count($condiciones) ?></span></h2>
  <p class="ayuda">Son una copia de las de la plantilla: lo que cambies aquí no toca la plantilla. Salen en la página «Condiciones»<?= in_array('condiciones', array_column($paginas, 'tipo'), true) ? '' : ' (ahora no hay ninguna: añádela arriba si quieres que salgan)' ?>.</p>
  <?php if (!$condiciones): ?><p class="vacio">Sin cláusulas.</p><?php endif; ?>
  <ol class="lista clausulas">
    <?php foreach ($condiciones as $i => $c): $cid = (int) $c['id']; ?>
      <li class="lista__fila">
        <span class="tarea__num"><?= $i + 1 ?></span>
        <?php if ($editable): ?>
          <details class="editable">
            <summary><span class="clausula__texto"><?= e($c['texto']) ?></span><span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span></summary>
            <form method="post" action="<?= e(url('/propuesta-condiciones/' . $cid)) ?>" class="formulario">
              <?= campo_csrf() ?>
              <div class="campo"><label for="pc<?= $cid ?>">Texto</label><textarea id="pc<?= $cid ?>" name="texto" rows="4" required><?= e($c['texto']) ?></textarea></div>
              <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
            </form>
            <div class="acciones"><?= boton_accion('/propuesta-condiciones/' . $cid . '/borrar', 'Quitar cláusula', 'papelera', '¿Quitar esta cláusula de la propuesta?', 'boton boton--peligro') ?></div>
          </details>
          <?= botones_mover('/propuesta-condiciones/' . $cid . '/mover', 'cláusula ' . ($i + 1), $i === 0, $i === count($condiciones) - 1) ?>
        <?php else: ?>
          <span class="clausula__texto lista__crece"><?= e($c['texto']) ?></span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>
  <?php if ($editable): ?>
    <form method="post" action="<?= e(url('/propuestas/' . $pid . '/condiciones')) ?>" class="formulario">
      <?= campo_csrf() ?>
      <div class="campo"><label for="pp-cl">Cláusula nueva (solo para esta propuesta)</label><textarea id="pp-cl" name="texto" rows="3" required></textarea></div>
      <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Añadir cláusula</span></button></div>
    </form>
    <div class="acciones">
      <?= boton_accion('/propuestas/' . $pid . '/condiciones/recargar', 'Volver a copiar las de la plantilla', 'deshacer', '¿Cambiar estas cláusulas por las de la plantilla? Se pierden los cambios hechos aquí.', 'boton boton--texto') ?>
    </div>
  <?php endif; ?>
</section>

<section class="tarjeta">
  <h2>Más</h2>
  <div class="acciones">
    <?= boton_accion('/propuestas/' . $pid . '/duplicar', 'Duplicar como nuevo borrador', 'copiar', '', 'boton boton--borde') ?>
    <a class="boton boton--borde" href="<?= e(url('/propuestas/nueva?base=' . $pid)) ?>"><?= icono('mas') ?><span>Usar de base para otro cliente</span></a>
    <?php if ($editable): ?><?= boton_accion('/propuestas/' . $pid . '/borrar', 'Borrar borrador', 'papelera', '¿Borrar la propuesta ' . $p['nombre'] . '? Se borran sus páginas e imágenes.', 'boton boton--peligro') ?><?php endif; ?>
  </div>
</section>
