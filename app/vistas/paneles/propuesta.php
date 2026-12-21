<header class="panel__cabeza">
  <?= avatar_html($p['cliente_nombre']) ?>
  <div>
    <h2 class="panel__titulo"><a href="<?= e(url('/propuestas/' . $p['id'])) ?>"><?= e($p['nombre']) ?></a></h2>
    <p class="panel__sub">
      <span class="estado estado--doc-<?= e($p['estado']) ?>"><?= e(ESTADO_PROPUESTA[$p['estado']] ?? $p['estado']) ?></span>
      <a href="<?= e(url('/clientes/' . $p['cliente_id'])) ?>"><?= e($p['cliente_nombre']) ?></a>
    </p>
  </div>
</header>

<section class="panel__bloque">
  <dl class="panel__cifras">
    <div><dt>Fecha</dt><dd><?= e(fecha($p['fecha'])) ?></dd></div>
    <div><dt>Páginas</dt><dd><?= count($paginas) ?></dd></div>
    <div><dt>Proyecto</dt><dd><?= $proyecto ? '<a href="' . e(url('/proyectos/' . $proyecto['id'])) . '">' . e($proyecto['nombre']) . '</a>' : '—' ?></dd></div>
  </dl>
</section>

<?php if ($paginas): ?>
<section class="panel__bloque">
  <h3>Páginas</h3>
  <ol class="panel__lista panel__lista--numerada">
    <?php foreach ($paginas as $g): ?><li><?= e(TIPOS_PAGINA[$g['tipo']][0] ?? $g['tipo']) ?></li><?php endforeach; ?>
  </ol>
</section>
<?php endif; ?>

<div class="panel__pie">
  <a class="boton boton--principal" href="<?= e(url('/propuestas/' . $p['id'])) ?>"><?= icono('abrir') ?><span>Abrir propuesta</span></a>
  <a class="boton boton--borde" href="<?= e(url('/propuestas/' . $p['id'] . '/pdf')) ?>" target="_blank" rel="noopener"><?= icono('ojo') ?><span>Ver PDF</span></a>
</div>
