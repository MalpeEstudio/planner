<?php
/** Pestaña Formularios del proyecto (fase 8). Variables: $p, $formularios, $formulariosSugeridos, $correoCliente. */
$clasesEstado = ['pendiente' => 'formulario-estado--pendiente', 'enviado' => 'formulario-estado--enviado', 'recibido' => 'formulario-estado--recibido'];
$volverF = '/proyectos/' . $p['id'] . '#formularios';
?>
<section class="tarjeta">
  <p class="ayuda">Los formularios que el cliente tiene que rellenar para este proyecto. Copia el enlace o envíalo por correo, márcalo como enviado y, cuando llegue la respuesta, súbela: se guarda en Archivos, carpeta «Formularios».</p>
  <?php if (!$formularios): ?><p class="vacio">Este proyecto no tiene formularios todavía.</p><?php endif; ?>
  <ul class="formularios-proyecto">
    <?php foreach ($formularios as $i => $f): ?>
      <li class="formulario-fila" id="pf-<?= (int) $f['id'] ?>">
        <div class="formulario-fila__cabeza">
          <span class="tipo-icono"><?= icono('formulario') ?></span>
          <span class="lista__crece">
            <span class="lista__titulo"><?= e($f['nombre']) ?> <span class="formulario-estado <?= $clasesEstado[$f['estado']] ?? '' ?>"><?= e(ESTADOS_FORMULARIO[$f['estado']] ?? $f['estado']) ?></span></span>
            <span class="lista__meta">
              <?php if ($f['estado'] === 'recibido'): ?>Recibido el <?= e(fecha($f['recibido'])) ?><?php elseif ($f['estado'] === 'enviado'): ?>Enviado el <?= e(fecha($f['enviado'])) ?> · hace <?= (int) dias_desde($f['enviado']) ?> día<?= (int) dias_desde($f['enviado']) === 1 ? '' : 's' ?>, sin respuesta<?php else: ?>Sin enviar<?php endif; ?>
              <?= $f['formulario_id'] ? '' : ' · solo de este proyecto' ?><?= $f['nota'] ? ' · ' . e($f['nota']) : '' ?>
            </span>
            <?php if ($f['documento_id']): ?>
              <a class="formulario-fila__respuesta" href="<?= e(url('/documentos/' . $f['documento_id'] . '/descargar')) ?>"><?= icono('documento', 'icono icono--mini') ?><?= e($f['documento_nombre'] ?? 'Respuesta') ?></a>
            <?php endif; ?>
          </span>
          <?= botones_mover('/proyecto-formularios/' . $f['id'] . '/mover', $f['nombre'], $i === 0, $i === count($formularios) - 1) ?>
        </div>
        <div class="formulario-fila__acciones">
          <button type="button" class="boton boton--borde boton--mini" data-copiar="<?= e($f['enlace']) ?>"><?= icono('copiar') ?><span>Copiar enlace</span></button>
          <a class="boton boton--borde boton--mini" href="<?= e($f['enlace']) ?>" target="_blank" rel="noopener noreferrer"><?= icono('abrir') ?><span>Abrir</span></a>
          <?php if ($correoCliente !== ''): ?>
            <a class="boton boton--borde boton--mini" href="<?= e(enlace_correo_formulario($f, $p, $correoCliente)) ?>"><?= icono('correo') ?><span>Enviar por correo</span></a>
          <?php endif; ?>
          <?php if ($f['estado'] === 'pendiente'): ?>
            <?= boton_accion('/proyecto-formularios/' . $f['id'] . '/estado', 'Marcar enviado', 'check', '', 'boton boton--principal boton--mini', ['estado' => 'enviado', 'volver' => $volverF]) ?>
          <?php elseif ($f['estado'] === 'enviado'): ?>
            <?= boton_accion('/proyecto-formularios/' . $f['id'] . '/estado', 'Marcar recibido', 'check', '', 'boton boton--borde boton--mini', ['estado' => 'recibido', 'volver' => $volverF]) ?>
          <?php endif; ?>
        </div>
        <?php if ($f['estado'] !== 'recibido' || !$f['documento_id']): ?>
          <form method="post" action="<?= e(url('/proyecto-formularios/' . $f['id'] . '/respuesta')) ?>" enctype="multipart/form-data" class="formulario formulario-fila__subir">
            <?= campo_csrf() ?>
            <div class="campo"><label for="pfr-<?= (int) $f['id'] ?>">Respuesta del cliente (PDF u otro archivo)</label><input id="pfr-<?= (int) $f['id'] ?>" type="file" name="archivo[]" required></div>
            <button class="boton boton--borde boton--mini" type="submit"><?= icono('mas') ?><span>Guardar respuesta</span></button>
          </form>
        <?php endif; ?>
        <details class="editable formulario-fila__mas">
          <summary><span class="boton boton--texto"><?= icono('lapiz') ?><span>Editar o quitar</span></span></summary>
          <form method="post" action="<?= e(url('/proyecto-formularios/' . $f['id'])) ?>" class="formulario">
            <?= campo_csrf() ?>
            <div class="rejilla">
              <div class="campo"><label for="pfn-<?= (int) $f['id'] ?>">Nombre</label><input id="pfn-<?= (int) $f['id'] ?>" name="nombre" required maxlength="190" value="<?= e($f['nombre']) ?>"></div>
              <div class="campo"><label for="pfo-<?= (int) $f['id'] ?>">Nota</label><input id="pfo-<?= (int) $f['id'] ?>" name="nota" maxlength="255" value="<?= e($f['nota'] ?? '') ?>" placeholder="Se lo mandé a Ana, no a Luis"></div>
            </div>
            <div class="campo"><label for="pfe-<?= (int) $f['id'] ?>">Enlace</label><input id="pfe-<?= (int) $f['id'] ?>" name="enlace" type="url" required maxlength="1000" value="<?= e($f['enlace']) ?>"></div>
            <div class="acciones">
              <button class="boton boton--principal" type="submit">Guardar</button>
              <?php if ($f['estado'] !== 'pendiente'): ?><?= boton_accion('/proyecto-formularios/' . $f['id'] . '/estado', 'Volver a «Por enviar»', 'deshacer', '', 'boton boton--borde', ['estado' => 'pendiente', 'volver' => $volverF]) ?><?php endif; ?>
              <?= boton_accion('/proyecto-formularios/' . $f['id'] . '/quitar', 'Quitar del proyecto', 'papelera', '¿Quitar «' . $f['nombre'] . '» del proyecto?' . ($f['documento_id'] ? ' La respuesta sigue en Archivos.' : ''), 'boton boton--peligro') ?>
            </div>
          </form>
        </details>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($formularios && $correoCliente === '' && $p['cliente_id']): ?><p class="ayuda">El cliente no tiene correo en su ficha: para «Enviar por correo», añádelo en Contactos.</p><?php endif; ?>
</section>

<form method="post" action="<?= e(url('/proyectos/' . $p['id'] . '/formularios')) ?>" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <h2>Añadir formulario al proyecto</h2>
  <?php if ($formulariosSugeridos): ?>
    <fieldset class="formularios-elegir">
      <legend>De la biblioteca</legend>
      <?php foreach ($formulariosSugeridos as $s): ?>
        <label class="casilla-formulario"><input type="checkbox" name="formularios[]" value="<?= (int) $s['id'] ?>">
          <span><strong><?= e($s['nombre']) ?></strong><?= $s['descripcion'] ? ' · ' . e(mb_strimwidth($s['descripcion'], 0, 100, '…')) : '' ?><?= $s['tipo_nombre'] ? ' <span class="ayuda">(' . e($s['tipo_nombre']) . ')</span>' : '' ?></span></label>
      <?php endforeach; ?>
    </fieldset>
  <?php else: ?>
    <p class="ayuda">No hay más formularios en la <a href="<?= e(url('/formularios')) ?>">biblioteca</a> para este tipo de proyecto.</p>
  <?php endif; ?>
  <details class="bloque__anadir"<?= $formulariosSugeridos ? '' : ' open' ?>>
    <summary><?= icono('mas') ?><span>Uno suelto, solo para este proyecto</span></summary>
    <div class="rejilla">
      <div class="campo"><label for="pfs-n">Nombre</label><input id="pfs-n" name="nombre" maxlength="190"></div>
      <div class="campo"><label for="pfs-e">Enlace</label><input id="pfs-e" name="enlace" type="url" maxlength="1000" placeholder="https://…"></div>
    </div>
  </details>
  <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Añadir al proyecto</span></button></div>
</form>
