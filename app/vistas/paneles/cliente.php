<?php
$principal = $contactos[0] ?? null;
$telefono = '';
$correo = '';
foreach ($contactos as $k) {
    $telefono = $telefono ?: (string) $k['telefono'];
    $correo = $correo ?: (string) $k['correo'];
}
$web = $c['web'] ?: (string) ($redes[0]['enlace'] ?? '');
?>
<header class="panel__cabeza">
  <?= avatar_html($c['nombre_comercial']) ?>
  <div>
    <h2 class="panel__titulo"><a href="<?= e(url('/clientes/' . $c['id'])) ?>"><?= e($c['nombre_comercial']) ?></a></h2>
    <p class="panel__sub">
      <span class="estado <?= (int) $c['recurrente'] ? 'estado--recurrente' : 'estado--nuevo' ?>"><?= (int) $c['recurrente'] ? 'Recurrente' : 'Nuevo' ?></span>
      <?php if ((int) $c['archivado']): ?><span class="estado estado--apagado">Archivado</span><?php endif; ?>
      <?= $c['nif'] !== '' ? 'NIF ' . e($c['nif']) : '' ?>
    </p>
  </div>
</header>

<nav class="accesos" aria-label="Accesos directos">
  <?= acceso_directo('Email', 'correo', $correo !== '' ? 'mailto:' . $correo : '', 'Ningún contacto tiene correo') ?>
  <?= acceso_directo('Llamar', 'telefono', $telefono !== '' ? 'tel:' . preg_replace('/[^\d+]/', '', $telefono) : '', 'Ningún contacto tiene teléfono') ?>
  <?= acceso_directo('WhatsApp', 'chat', $telefono !== '' ? enlace_whatsapp($telefono) : '', 'Ningún contacto tiene teléfono') ?>
  <?= acceso_directo('Web', 'globo', enlace_web($web), 'Sin web') ?>
  <?= acceso_directo('Mapa', 'mapa', enlace_mapa((string) $c['direccion']), 'Sin dirección') ?>
</nav>

<section class="panel__bloque">
  <h3>Crear nuevo</h3>
  <div class="panel__crear">
    <a class="boton boton--borde boton--mini" href="<?= e(url('/presupuestos/nuevo?cliente=' . $c['id'])) ?>"><?= icono('documento') ?><span>Presupuesto</span></a>
    <a class="boton boton--borde boton--mini" href="<?= e(url('/propuestas/nueva?cliente=' . $c['id'])) ?>"><?= icono('pantalla') ?><span>Propuesta</span></a>
    <a class="boton boton--borde boton--mini" href="<?= e(url('/proyectos/nuevo?cliente=' . $c['id'])) ?>"><?= icono('carpeta') ?><span>Proyecto</span></a>
    <a class="boton boton--borde boton--mini" href="<?= e(url('/clientes/' . $c['id'] . '#notas')) ?>"><?= icono('lapiz') ?><span>Nota</span></a>
  </div>
</section>

<section class="panel__bloque">
  <h3>Resumen</h3>
  <dl class="panel__cifras">
    <div><dt>Aceptado en <?= date('Y') ?></dt><dd><?= e(euros($aceptadoAnio)) ?></dd></div>
    <div><dt>Enviado sin respuesta</dt><dd><?= e(euros($pendiente)) ?></dd></div>
    <div><dt>Horas en <?= date('Y') ?></dt><dd><?= e($minutosAnio ? formato_horas($minutosAnio) : '0 h') ?></dd></div>
    <div><dt>Proyectos activos</dt><dd><?= count($activos) ?> <small>de <?= $nProyectos ?></small></dd></div>
  </dl>
  <p class="ayuda">Importes sin IVA, de los presupuestos. Facturas y cobros llegarán más adelante.</p>
</section>

<?php if ($c['direccion']): ?>
<section class="panel__bloque">
  <h3>Dirección</h3>
  <p class="panel__texto"><?= nl2br(e($c['direccion'])) ?></p>
</section>
<?php endif; ?>

<section class="panel__bloque">
  <h3>Personas de contacto</h3>
  <?php if (!$contactos): ?><p class="vacio">Sin contactos. <a href="<?= e(url('/clientes/' . $c['id'] . '#contactos')) ?>">Añadir</a></p><?php endif; ?>
  <ul class="panel__lista">
    <?php foreach ($contactos as $k): ?>
      <li>
        <strong><?= e($k['nombre']) ?></strong><?= $k['cargo'] !== '' ? ' <span class="ayuda">· ' . e($k['cargo']) . '</span>' : '' ?>
        <span class="enlaces-contacto">
          <?php if ($k['telefono'] !== ''): ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $k['telefono'])) ?>"><?= e($k['telefono']) ?></a><?php endif; ?>
          <?php if ($k['correo'] !== ''): ?><a href="mailto:<?= e($k['correo']) ?>"><?= e($k['correo']) ?></a><?php endif; ?>
        </span>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<?php if ($activos): ?>
<section class="panel__bloque">
  <h3>Proyectos activos</h3>
  <ul class="panel__lista">
    <?php foreach ($activos as $p): ?>
      <li class="panel__fila"><a href="<?= e(url('/proyectos/' . $p['id'])) ?>"><?= e($p['nombre']) ?></a>
        <span class="estado estado--proyecto estado--<?= e($p['estado']) ?>"><?= e(nombre_estado_proyecto($p['estado'])) ?></span></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<?php if ($presupuestos): ?>
<section class="panel__bloque">
  <h3>Últimos presupuestos</h3>
  <ul class="panel__lista">
    <?php foreach ($presupuestos as $pr): ?>
      <li class="panel__fila"><a href="<?= e(url('/presupuestos/' . $pr['id'])) ?>"><?= e($pr['numero']) ?><?= $pr['info_concepto'] !== '' ? ' · ' . e($pr['info_concepto']) : '' ?></a>
        <span class="estado estado--doc-<?= e($pr['estado']) ?>"><?= e(ESTADOS_DOC[$pr['estado']] ?? $pr['estado']) ?></span></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<div class="panel__pie">
  <a class="boton boton--principal" href="<?= e(url('/clientes/' . $c['id'])) ?>"><?= icono('abrir') ?><span>Abrir ficha completa</span></a>
  <?php if ($nNotas): ?><a class="boton boton--texto" href="<?= e(url('/clientes/' . $c['id'] . '#notas')) ?>"><?= $nNotas ?> nota<?= $nNotas === 1 ? '' : 's' ?></a><?php endif; ?>
</div>
