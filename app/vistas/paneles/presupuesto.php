<?php $vence = (new DateTimeImmutable($p['fecha']))->modify('+' . (int) $p['validez_dias'] . ' days')->format('Y-m-d'); ?>
<header class="panel__cabeza">
  <?= avatar_html($p['cliente_nombre']) ?>
  <div>
    <h2 class="panel__titulo"><a href="<?= e(url('/presupuestos/' . $p['id'])) ?>"><?= e($p['numero']) ?></a></h2>
    <p class="panel__sub">
      <span class="estado estado--doc-<?= e($p['estado']) ?>"><?= e(ESTADOS_DOC[$p['estado']] ?? $p['estado']) ?></span>
      <a href="<?= e(url('/clientes/' . $p['cliente_id'])) ?>"><?= e($p['cliente_nombre']) ?></a>
    </p>
  </div>
</header>

<section class="panel__bloque">
  <dl class="panel__cifras">
    <div><dt>Fecha</dt><dd><?= e(fecha($p['fecha'])) ?></dd></div>
    <div><dt>Vence</dt><dd class="<?= in_array($p['estado'], ['borrador', 'enviado'], true) && $vence < date('Y-m-d') ? 'atrasada' : '' ?>"><?= e(fecha($vence)) ?></dd></div>
    <div><dt>Total (sin IVA)</dt><dd><?= e(euros($calc['total'])) ?></dd></div>
    <div><dt>Proyecto</dt><dd><?= $proyecto ? '<a href="' . e(url('/proyectos/' . $proyecto['id'])) . '">' . e($proyecto['nombre']) . '</a>' : '—' ?></dd></div>
  </dl>
  <?php if ($p['info_concepto'] !== ''): ?><p class="panel__texto"><?= e($p['info_concepto']) ?></p><?php endif; ?>
</section>

<section class="panel__bloque">
  <h3>Conceptos</h3>
  <?php if (!$lineas): ?><p class="vacio">Sin servicios todavía.</p><?php endif; ?>
  <ul class="panel__lista">
    <?php foreach ($lineas as $l): ?>
      <li class="panel__fila"><span><?= e($l['descripcion'] !== '' ? $l['descripcion'] : $l['servicio_nombre']) ?><?= (int) $l['opcion'] ? ' <span class="ayuda">(opción)</span>' : '' ?></span>
        <span class="ayuda"><?= e(euros(importe_linea($l))) ?></span></li>
    <?php endforeach; ?>
  </ul>
</section>

<div class="panel__pie">
  <a class="boton boton--principal" href="<?= e(url('/presupuestos/' . $p['id'])) ?>"><?= icono('abrir') ?><span>Abrir presupuesto</span></a>
  <a class="boton boton--borde" href="<?= e(url('/presupuestos/' . $p['id'] . '/pdf')) ?>" target="_blank" rel="noopener"><?= icono('ojo') ?><span>Ver PDF</span></a>
</div>
