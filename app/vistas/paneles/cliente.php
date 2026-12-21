<?php
$medios = medios_contacto($c, $contactos);
$web = $c['web'] ?: (string) ($redes[0]['enlace'] ?? '');
$direccion = direccion_completa($c);
$proyectoLlamada = $activos[0]['id'] ?? null;
?>
<header class="panel__cabeza">
  <?= avatar_html($c['nombre_comercial']) ?>
  <div>
    <h2 class="panel__titulo"><a href="<?= e(url('/clientes/' . $c['id'])) ?>"><?= e($c['nombre_comercial']) ?></a></h2>
    <p class="panel__sub">
      <span class="estado estado--contacto-<?= e($c['tipo_contacto']) ?>"><?= e(TIPOS_CONTACTO[$c['tipo_contacto']] ?? 'Cliente') ?></span>
      <span class="estado estado--apagado"><?= (int) $c['persona'] ? 'Persona' : 'Empresa' ?></span>
      <?php if ((int) $c['archivado']): ?><span class="estado estado--apagado">Archivado</span><?php endif; ?>
      <?= $c['nif'] !== '' ? 'NIF ' . e($c['nif']) : '' ?>
    </p>
    <?php if ($c['etiquetas'] !== ''): ?><p class="etiquetas-contacto"><?= etiquetas_html($c['etiquetas']) ?></p><?php endif; ?>
  </div>
</header>

<nav class="accesos" aria-label="Accesos directos">
  <?= acceso_directo('Email', 'correo', $medios['correo'] !== '' ? 'mailto:' . $medios['correo'] : '', 'Sin email') ?>
  <?= acceso_directo('Llamar', 'telefono', $medios['telefono'] !== '' ? 'tel:' . preg_replace('/[^\d+]/', '', $medios['telefono']) : '', 'Sin teléfono') ?>
  <?= acceso_directo('WhatsApp', 'chat', $medios['movil'] !== '' ? enlace_whatsapp($medios['movil']) : '', 'Sin móvil') ?>
  <?= acceso_directo('Web', 'globo', enlace_web($web), 'Sin web') ?>
  <?= acceso_directo('Mapa', 'mapa', enlace_mapa(str_replace("\n", ', ', $direccion)), 'Sin dirección') ?>
</nav>

<section class="panel__bloque">
  <h3>Crear nuevo</h3>
  <div class="panel__crear">
    <a class="boton boton--borde boton--mini" href="<?= e(url('/clientes/' . $c['id'] . '#notas')) ?>"><?= icono('lapiz') ?><span>Nota</span></a>
    <?php if ($c['tipo_contacto'] === 'cliente'): ?>
      <a class="boton boton--borde boton--mini" href="<?= e(url('/presupuestos/nuevo?cliente=' . $c['id'])) ?>"><?= icono('documento') ?><span>Presupuesto</span></a>
      <a class="boton boton--borde boton--mini" href="<?= e(url('/propuestas/nueva?cliente=' . $c['id'])) ?>"><?= icono('pantalla') ?><span>Propuesta</span></a>
      <a class="boton boton--borde boton--mini" href="<?= e(url('/proyectos/nuevo?cliente=' . $c['id'])) ?>"><?= icono('carpeta') ?><span>Proyecto</span></a>
      <?php if ($proyectoLlamada): ?>
        <a class="boton boton--borde boton--mini" href="<?= e(url('/llamadas/nueva?proyecto=' . $proyectoLlamada)) ?>"><?= icono('telefono') ?><span>Llamada</span></a>
      <?php endif; ?>
    <?php endif; ?>
  </div>
  <?php if ($c['tipo_contacto'] === 'cliente' && !$proyectoLlamada): ?><p class="ayuda">Las llamadas se apuntan en un proyecto: este contacto no tiene ninguno activo.</p><?php endif; ?>
</section>

<?php if ($c['tipo_contacto'] === 'cliente'): ?>
<section class="panel__bloque">
  <h3>Resumen</h3>
  <dl class="panel__cifras">
    <div><dt>Aceptado en <?= date('Y') ?></dt><dd><?= e(euros($resumen['aceptado_anio'])) ?></dd></div>
    <div><dt>Enviado sin respuesta</dt><dd><?= e(euros($resumen['pendiente'])) ?></dd></div>
    <div><dt>Horas en <?= date('Y') ?></dt><dd><?= e($resumen['minutos_anio'] ? formato_horas($resumen['minutos_anio']) : '0 h') ?></dd></div>
    <div><dt>Proyectos activos</dt><dd><?= count($activos) ?> <small>de <?= $nProyectos ?></small></dd></div>
  </dl>
  <p class="ayuda">Importes sin IVA, de los presupuestos. Facturas y cobros llegarán más adelante.</p>
</section>
<?php endif; ?>

<?php if ($direccion !== '' || $medios['correo'] !== '' || $medios['telefono'] !== ''): ?>
<section class="panel__bloque">
  <h3>Datos de contacto</h3>
  <ul class="panel__lista">
    <?php if ($c['correo'] !== ''): ?><li><a href="mailto:<?= e($c['correo']) ?>"><?= e($c['correo']) ?></a></li><?php endif; ?>
    <?php if ($c['telefono'] !== ''): ?><li>Teléfono <a href="tel:<?= e(preg_replace('/[^\d+]/', '', $c['telefono'])) ?>"><?= e($c['telefono']) ?></a></li><?php endif; ?>
    <?php if ($c['movil'] !== ''): ?><li>Móvil <a href="tel:<?= e(preg_replace('/[^\d+]/', '', $c['movil'])) ?>"><?= e($c['movil']) ?></a></li><?php endif; ?>
    <?php if ($direccion !== ''): ?><li class="panel__texto"><?= nl2br(e($direccion)) ?></li><?php endif; ?>
  </ul>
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
