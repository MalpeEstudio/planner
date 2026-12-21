<header class="panel__cabeza">
  <?= avatar_html($s['nombre']) ?>
  <div>
    <h2 class="panel__titulo"><a href="<?= e(url('/servicios/' . $s['id'])) ?>"><?= e($s['nombre']) ?></a></h2>
    <p class="panel__sub"><?= $s['codigo'] !== '' ? '<code>@' . e($s['codigo']) . '</code> · ' : '' ?><?= e($s['tipo_nombre']) ?><?= $tareas ? '' : ' <span class="estado estado--contacto-proveedor">Solo venta</span>' ?><?= (int) $s['activo'] ? '' : ' <span class="estado estado--apagado">Desactivado</span>' ?></p>
  </div>
</header>

<section class="panel__bloque">
  <dl class="panel__cifras">
    <div><dt>Precio</dt><dd><?= $s['precio'] === null ? '—' : e(euros((float) $s['precio'])) . ($s['unidad'] !== '' ? ' / ' . e($s['unidad']) : '') ?></dd></div>
    <div><dt>Horas</dt><dd><?= $tareas ? e(formato_horas($minutos)) : '—' ?></dd></div>
    <div><dt>Tareas</dt><dd><?= count($tareas) ?></dd></div>
  </dl>
  <?php if ($con !== ''): ?><p class="ayuda">Calculado <?= e($con) ?> (valores de referencia).</p><?php endif; ?>
  <?php if (trim((string) $s['descripcion_comercial']) !== ''): ?><p class="panel__texto"><?= nl2br(e($s['descripcion_comercial'])) ?></p><?php endif; ?>
  <?php if ($s['etiquetas'] !== ''): ?><p><?= etiquetas_html($s['etiquetas']) ?></p><?php endif; ?>
  <?php if (!empty($s['descripcion'])): ?><p class="panel__texto ayuda"><?= nl2br(e($s['descripcion'])) ?></p><?php endif; ?>
</section>

<section class="panel__bloque">
  <h3>Tareas de la plantilla</h3>
  <?php if (!$tareas): ?><p class="vacio">Sin tareas: solo se vende. Al aceptar un presupuesto no crea trabajo en el planificador.</p><?php endif; ?>
  <ol class="panel__lista panel__lista--numerada">
    <?php foreach ($tareas as $t): ?>
      <li class="panel__fila"><span><?= e($t['nombre']) ?><?= $t['subtareas'] ? ' <span class="ayuda">· ' . count($t['subtareas']) . ' en checklist</span>' : '' ?></span>
        <span class="ayuda"><?= e(formato_horas(minutos_tarea_plantilla($t, $valores))) ?></span></li>
    <?php endforeach; ?>
  </ol>
</section>

<div class="panel__pie">
  <a class="boton boton--principal" href="<?= e(url('/servicios/' . $s['id'])) ?>"><?= icono('abrir') ?><span>Abrir servicio</span></a>
</div>
