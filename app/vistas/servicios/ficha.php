<?php
$opcionesTipoTarea = array_column($tiposTarea, 'nombre', 'id');
$opcionesParametros = array_column($parametros, 'etiqueta', 'id');
$docs = 0;
foreach ($tareas as $t) {
    foreach ($t['subtareas'] as $sub) {
        $docs += (int) $sub['genera_documento'];
    }
}

/** Formulario de tarea de plantilla (nueva o existente). */
$formTarea = function (?array $t, string $accion, string $prefijo) use ($opcionesTipoTarea, $opcionesParametros, $parametros): string {
    $t ??= ['nombre' => '', 'tipo_tarea_id' => array_key_first($opcionesTipoTarea), 'minutos' => 0, 'parametro_id' => null,
        'minutos_por_bloque' => 60, 'unidades_por_bloque' => 1, 'unidades_extra' => 0, 'una_por_unidad' => 0, 'nombre_unidad' => '', 'notas' => ''];
    $conDato = !empty($t['parametro_id']);
    ob_start(); ?>
    <form method="post" action="<?= e(url($accion)) ?>" class="formulario" data-tarea-form>
      <?= campo_csrf() ?>
      <div class="rejilla">
        <div class="campo"><label for="<?= $prefijo ?>-nombre">Nombre</label><input id="<?= $prefijo ?>-nombre" name="nombre" required maxlength="190" value="<?= e($t['nombre']) ?>"></div>
        <div class="campo"><label for="<?= $prefijo ?>-tipo">Tipo de tarea</label><select id="<?= $prefijo ?>-tipo" name="tipo_tarea_id"><?= opciones($opcionesTipoTarea, $t['tipo_tarea_id']) ?></select></div>
      </div>
      <fieldset class="campo">
        <legend>Horas</legend>
        <div class="segmentos">
          <label><input type="radio" name="modo" value="fijo" data-modo<?= $conDato ? '' : ' checked' ?>><span>Fijas</span></label>
          <label><input type="radio" name="modo" value="dato" data-modo<?= $conDato ? ' checked' : '' ?><?= $parametros ? '' : ' disabled' ?>><span>Según un dato</span></label>
        </div>
        <?php if (!$parametros): ?><small class="ayuda">Para calcular las horas según páginas, fotos o duración, añade antes el dato en «Datos que pide el servicio».</small><?php endif; ?>
      </fieldset>
      <div class="rejilla">
        <div class="campo"><label for="<?= $prefijo ?>-horas" data-etiqueta-fijo="Horas" data-etiqueta-dato="Horas fijas de base (opcional)"><?= $conDato ? 'Horas fijas de base (opcional)' : 'Horas' ?></label>
          <input id="<?= $prefijo ?>-horas" name="horas" inputmode="decimal" value="<?= e(horas_campo((int) $t['minutos'])) ?>" placeholder="1,5">
          <small class="ayuda">Admite 1,5 · 1:30 · 90 min</small></div>
      </div>
      <?php if ($parametros): ?>
      <div class="bloque-dato" data-bloque-dato<?= $conDato ? '' : ' hidden' ?>>
        <div class="rejilla">
          <div class="campo"><label for="<?= $prefijo ?>-param">Dato</label><select id="<?= $prefijo ?>-param" name="parametro_id"><?= opciones($opcionesParametros, $t['parametro_id']) ?></select></div>
          <div class="campo"><label for="<?= $prefijo ?>-hb">Horas por bloque</label><input id="<?= $prefijo ?>-hb" name="horas_bloque" inputmode="decimal" value="<?= e(horas_campo((int) $t['minutos_por_bloque'])) ?>"></div>
          <div class="campo"><label for="<?= $prefijo ?>-ub">Unidades por bloque</label><input id="<?= $prefijo ?>-ub" type="number" min="1" name="unidades_bloque" value="<?= (int) $t['unidades_por_bloque'] ?>">
            <small class="ayuda">1 h por cada 30 s → horas 1, unidades 30.</small></div>
          <div class="campo"><label for="<?= $prefijo ?>-ue">Unidades extra</label><input id="<?= $prefijo ?>-ue" type="number" min="0" name="unidades_extra" value="<?= (int) $t['unidades_extra'] ?>">
            <small class="ayuda">Se suman al dato. Ej.: +1 para contar la home.</small></div>
        </div>
        <label class="interruptor"><input type="checkbox" name="una_por_unidad" value="1"<?= (int) $t['una_por_unidad'] ? ' checked' : '' ?>><span>Crear una tarea por cada unidad (por ejemplo, una por página)</span></label>
        <div class="campo"><label for="<?= $prefijo ?>-nu">Nombre de cada unidad</label><input id="<?= $prefijo ?>-nu" name="nombre_unidad" maxlength="80" value="<?= e((string) $t['nombre_unidad']) ?>" placeholder="Página interior"></div>
        <p class="ayuda">Las horas se redondean hacia arriba al paso del tipo de tarea (15 o 5 min).</p>
      </div>
      <?php endif; ?>
      <div class="campo"><label for="<?= $prefijo ?>-notas">Notas</label><textarea id="<?= $prefijo ?>-notas" name="notas" rows="2"><?= e((string) $t['notas']) ?></textarea></div>
      <div class="acciones"><button class="boton boton--principal" type="submit"><?= $t['nombre'] === '' ? 'Añadir tarea' : 'Guardar tarea' ?></button></div>
    </form>
    <?php return (string) ob_get_clean();
};
?>
<p class="miga"><a href="<?= e(url('/servicios#tipo-' . $s['tipo_proyecto_id'])) ?>"><?= icono('izquierda') ?>Servicios</a></p>

<header class="cabecera">
  <div>
    <h1><?= e($s['nombre']) ?></h1>
    <p class="subtitulo">
      <?= e($s['tipo_nombre']) ?> · <strong><?= e(formato_horas($total)) ?></strong> <?= e(descripcion_valores($parametros, $valores)) ?>
      · <?= count($tareas) ?> tareas<?= $docs ? ' · ' . $docs . ' en checklist ✱' : '' ?>
      <?php if ($s['codigo'] !== ''): ?> · <code>@<?= e($s['codigo']) ?></code><?php endif; ?>
      <?php if ($s['precio'] !== null): ?> · <?= e(euros((float) $s['precio'])) ?><?= $s['unidad'] !== '' ? ' / ' . e($s['unidad']) : '' ?><?php endif; ?>
      <?php if (!$tareas): ?><span class="estado estado--contacto-proveedor">Solo venta</span><?php endif; ?>
      <?php if (!(int) $s['activo']): ?><span class="estado estado--apagado">Desactivado</span><?php endif; ?>
    </p>
  </div>
  <div class="acciones">
    <?= boton_accion('/servicios/' . $s['id'] . '/duplicar', 'Duplicar', 'copiar') ?>
    <?= boton_accion('/servicios/' . $s['id'] . '/activar', (int) $s['activo'] ? 'Desactivar' : 'Activar') ?>
  </div>
</header>

<form method="post" action="<?= e(url('/servicios/' . $s['id'])) ?>" class="tarjeta formulario" id="datos">
  <?= campo_csrf() ?>
  <h2>Datos y venta</h2>
  <div class="rejilla">
    <div class="campo"><label for="sv-nombre">Nombre</label><input id="sv-nombre" name="nombre" required maxlength="190" value="<?= e($s['nombre']) ?>"></div>
    <div class="campo"><label for="sv-tipo">Tipo de proyecto</label><select id="sv-tipo" name="tipo_proyecto_id"><?= opciones(array_column($tiposProyecto, 'nombre', 'id'), $s['tipo_proyecto_id']) ?></select></div>
  </div>
  <?php require __DIR__ . '/_venta.php'; ?>
  <div class="campo"><label for="sv-desc">Notas internas</label><textarea id="sv-desc" name="descripcion" rows="2"><?= e((string) $s['descripcion']) ?></textarea>
    <small class="ayuda">Solo para ti; no sale en los presupuestos.</small></div>
  <div class="acciones">
    <button class="boton boton--principal" type="submit">Guardar</button>
  </div>
</form>

<?php if ($parametros): ?>
<form method="get" action="<?= e(url('/servicios/' . $s['id'])) ?>" class="tarjeta formulario formulario--linea calculadora">
  <h2>Calcular horas</h2>
  <?php foreach ($parametros as $p): ?>
    <div class="campo"><label for="calc-<?= e($p['clave']) ?>"><?= e($p['etiqueta']) ?><?= $p['unidad'] ? ' (' . e($p['unidad']) . ')' : '' ?></label>
      <input id="calc-<?= e($p['clave']) ?>" name="p[<?= e($p['clave']) ?>]" inputmode="decimal" value="<?= e(numero_corto((float) $valores[$p['clave']])) ?>"></div>
  <?php endforeach; ?>
  <div class="acciones"><button class="boton boton--borde" type="submit">Calcular</button></div>
  <p class="calculadora__total">Total: <strong><?= e(formato_horas($total)) ?></strong></p>
</form>
<?php endif; ?>

<section class="tarjeta" id="tareas">
  <h2>Tareas</h2>
  <p class="ayuda">Pulsa una tarea para cambiar sus horas y su checklist. Las marcadas con ✱ generan un documento, contrato, factura o cobro.</p>
  <?php if (!$tareas): ?><p class="vacio">Este servicio aún no tiene tareas.</p><?php endif; ?>
  <ol class="tareas">
    <?php foreach ($tareas as $i => $t):
        $min = minutos_tarea_plantilla($t, $valores);
        $nDocs = count(array_filter($t['subtareas'], fn ($x) => (int) $x['genera_documento'])); ?>
      <li class="tarea" id="tarea-<?= (int) $t['id'] ?>">
        <details class="editable"<?= $abierta === (int) $t['id'] ? ' open' : '' ?>>
          <summary>
            <span class="tarea__num"><?= $i + 1 ?></span>
            <span class="tipo-icono" title="<?= e($t['tipo_nombre']) ?>"><?= icono($t['tipo_icono']) ?></span>
            <span class="tarea__cuerpo">
              <span class="lista__titulo"><?= e($t['nombre']) ?></span>
              <span class="lista__meta"><?= e(explicar_horas_plantilla($t)) ?> · <?= count($t['subtareas']) ?> en checklist<?= $nDocs ? " · $nDocs ✱" : '' ?><?= $t['notas'] ? ' · ' . e($t['notas']) : '' ?></span>
            </span>
            <span class="tarea__horas"><?= e(formato_horas($min)) ?></span>
          </summary>

          <div class="tarea__detalle">
            <h3>Subtareas</h3>
            <ul class="subtareas">
              <?php foreach ($t['subtareas'] as $j => $sub): ?>
                <li class="subtarea">
                  <form method="post" action="<?= e(url('/plantilla-subtareas/' . $sub['id'])) ?>" class="subtarea__form">
                    <?= campo_csrf() ?>
                    <label class="sr" for="st-<?= (int) $sub['id'] ?>">Subtarea <?= $j + 1 ?></label>
                    <input id="st-<?= (int) $sub['id'] ?>" name="texto" maxlength="255" value="<?= e($sub['texto']) ?>">
                    <label class="marca-doc" title="Genera documento, contrato, factura o cobro">
                      <input type="checkbox" name="genera_documento" value="1"<?= (int) $sub['genera_documento'] ? ' checked' : '' ?>><span>✱</span><span class="sr">Genera documento</span>
                    </label>
                    <button class="boton-icono" type="submit" aria-label="Guardar subtarea" title="Guardar"><?= icono('tarea') ?></button>
                  </form>
                  <?= botones_mover('/plantilla-subtareas/' . $sub['id'] . '/mover', $sub['texto'], $j === 0, $j === count($t['subtareas']) - 1) ?>
                  <?= boton_accion('/plantilla-subtareas/' . $sub['id'] . '/borrar', 'Borrar elemento', 'papelera', '¿Borrar «' . $sub['texto'] . '»?', 'boton-icono boton-icono--peligro') ?>
                </li>
              <?php endforeach; ?>
            </ul>
            <form method="post" action="<?= e(url('/plantilla-tareas/' . $t['id'] . '/subtareas')) ?>" class="formulario nueva-subtarea">
              <?= campo_csrf() ?>
              <div class="campo"><label for="ns-<?= (int) $t['id'] ?>">Nueva subtarea</label>
                <textarea id="ns-<?= (int) $t['id'] ?>" name="texto" rows="1" placeholder="Una por línea; ✱ al final para marcarla"></textarea></div>
              <label class="interruptor"><input type="checkbox" name="genera_documento" value="1"><span>✱ Genera documento</span></label>
              <button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Añadir</span></button>
            </form>

            <h3>Datos de la tarea</h3>
            <?= $formTarea($t, '/plantilla-tareas/' . $t['id'], 't' . $t['id']) ?>
            <div class="acciones">
              <?= boton_accion('/plantilla-tareas/' . $t['id'] . '/duplicar', 'Duplicar tarea', 'copiar') ?>
              <?= boton_accion('/plantilla-tareas/' . $t['id'] . '/borrar', 'Borrar tarea', 'papelera', '¿Borrar la tarea «' . $t['nombre'] . '» y su checklist?', 'boton boton--peligro') ?>
            </div>
          </div>
        </details>
        <?= botones_mover('/plantilla-tareas/' . $t['id'] . '/mover', $t['nombre'], $i === 0, $i === count($tareas) - 1) ?>
      </li>
    <?php endforeach; ?>
  </ol>
</section>

<section class="tarjeta" id="nueva-tarea">
  <h2>Nueva tarea</h2>
  <?= $formTarea(null, '/servicios/' . $s['id'] . '/tareas', 'nueva') ?>
</section>

<section class="tarjeta" id="parametros">
  <h2>Datos que pide el servicio</h2>
  <p class="ayuda">Al crear un proyecto, la app pedirá estos datos (páginas, fotos, duración) y calculará las horas. El valor por defecto es el de referencia.</p>
  <?php if (!$parametros): ?><p class="vacio">Este servicio no pide ningún dato: todas sus horas son fijas.</p><?php endif; ?>
  <ul class="lista">
    <?php foreach ($parametros as $p): ?>
      <li class="lista__fila">
        <details class="editable">
          <summary>
            <span class="lista__titulo"><?= e($p['etiqueta']) ?></span>
            <span class="lista__meta">Por defecto <?= e(numero_corto((float) $p['valor_defecto'])) ?> <?= e($p['unidad']) ?></span>
            <span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span>
          </summary>
          <form method="post" action="<?= e(url('/parametros/' . $p['id'])) ?>" class="formulario formulario--linea">
            <?= campo_csrf() ?>
            <div class="campo"><label for="pe-<?= (int) $p['id'] ?>">Nombre</label><input id="pe-<?= (int) $p['id'] ?>" name="etiqueta" required maxlength="120" value="<?= e($p['etiqueta']) ?>"></div>
            <div class="campo"><label for="pu-<?= (int) $p['id'] ?>">Unidad</label><input id="pu-<?= (int) $p['id'] ?>" name="unidad" maxlength="40" value="<?= e($p['unidad']) ?>"></div>
            <div class="campo"><label for="pv-<?= (int) $p['id'] ?>">Valor por defecto</label><input id="pv-<?= (int) $p['id'] ?>" name="valor_defecto" inputmode="decimal" value="<?= e(numero_corto((float) $p['valor_defecto'])) ?>"></div>
            <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
          </form>
          <div class="acciones"><?= boton_accion('/parametros/' . $p['id'] . '/borrar', 'Borrar dato', 'papelera', '¿Borrar el dato «' . $p['etiqueta'] . '»?', 'boton boton--peligro') ?></div>
        </details>
      </li>
    <?php endforeach; ?>
  </ul>
  <form method="post" action="<?= e(url('/servicios/' . $s['id'] . '/parametros')) ?>" class="formulario formulario--linea">
    <?= campo_csrf() ?>
    <div class="campo"><label for="np-e">Nombre del dato</label><input id="np-e" name="etiqueta" required maxlength="120" placeholder="Páginas interiores"></div>
    <div class="campo"><label for="np-u">Unidad</label><input id="np-u" name="unidad" maxlength="40" placeholder="páginas"></div>
    <div class="campo"><label for="np-v">Valor por defecto</label><input id="np-v" name="valor_defecto" inputmode="decimal" value="1"></div>
    <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Añadir dato</span></button></div>
  </form>
</section>


<section class="tarjeta tarjeta--peligro">
  <h2>Borrar el servicio</h2>
  <p class="ayuda">Se borran su plantilla de tareas y sus checklists. Si solo quieres que deje de aparecer, desactívalo.</p>
  <?= boton_accion('/servicios/' . $s['id'] . '/borrar', 'Borrar servicio', 'papelera', '¿Borrar «' . $s['nombre'] . '» con todas sus tareas? No se puede deshacer.', 'boton boton--peligro') ?>
</section>
