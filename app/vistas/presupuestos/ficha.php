<?php
unset($clientes[""]);
$det = detalle_plan($p);
$opcionesServicio = function (?int $actual, string $nombreActual, bool $nuevo = false) use ($servicios): string {
    $html = '';
    $esta = false;
    foreach ($servicios as $tipo => $lista) {
        $html .= '<optgroup label="' . e($tipo) . '">';
        foreach ($lista as $id => $nombre) {
            $sel = (int) $id === (int) $actual;
            $esta = $esta || $sel;
            $html .= '<option value="' . (int) $id . '"' . ($sel ? ' selected' : '') . '>' . e($nombre) . '</option>';
        }
        $html .= '</optgroup>';
    }
    if ($nuevo) {
        return $html;
    }
    if ($actual && !$esta) {
        $html = '<option value="' . (int) $actual . '" selected>' . e($nombreActual) . ' (ya no está activo)</option>' . $html;
    } elseif (!$actual) {
        $html = '<option value="" selected>' . e($nombreActual ?: 'Servicio borrado: elige otro') . '</option>' . $html;
    }
    return $html;
};
$volver = '/presupuestos/' . $p['id'];
?>
<p class="miga"><a href="<?= e(url('/presupuestos')) ?>"><?= icono('izquierda') ?>Presupuestos</a></p>
<header class="cabecera">
  <div>
    <h1><?= e($p['numero']) ?> <span class="estado estado--doc-<?= e($p['estado']) ?>"><?= e(ESTADOS_DOC[$p['estado']]) ?></span></h1>
    <p class="subtitulo">
      <a href="<?= e(url('/clientes/' . $p['cliente_id'])) ?>"><?= e($p['cliente_nombre']) ?></a> · <?= e(fecha($p['fecha'])) ?>
      <?php if ($proyecto): ?> · proyecto <a href="<?= e(url('/proyectos/' . $proyecto['id'])) ?>"><?= e($proyecto['nombre']) ?></a><?php endif; ?>
      <?php if ($documento): ?> · <a href="<?= e(url('/documentos/' . $documento['id'] . '/descargar')) ?>">PDF guardado el <?= e(fecha(substr($documento['subido'], 0, 10))) ?></a><?php endif; ?>
    </p>
  </div>
  <div class="acciones">
    <a class="boton boton--borde" href="<?= e(url('/presupuestos/' . $p['id'] . '/pdf')) ?>" target="_blank" rel="noopener"><?= icono('ojo') ?><span>Ver PDF</span></a>
    <?= boton_accion('/presupuestos/' . $p['id'] . '/guardar-pdf', 'Guardar PDF en el cliente', 'descargar', '', 'boton boton--borde') ?>
  </div>
</header>

<section class="tarjeta estado-doc">
  <h2>Estado</h2>
  <div class="acciones">
    <?php if ($p['estado'] === 'borrador'): ?>
      <?= boton_accion('/presupuestos/' . $p['id'] . '/estado', 'Marcar como enviado', 'correo', '', 'boton boton--principal', ['estado' => 'enviado']) ?>
      <a class="boton boton--borde" href="<?= e(url('/presupuestos/' . $p['id'] . '/aceptar')) ?>"><?= icono('check') ?><span>Aceptado</span></a>
    <?php elseif ($p['estado'] === 'enviado'): ?>
      <a class="boton boton--principal" href="<?= e(url('/presupuestos/' . $p['id'] . '/aceptar')) ?>"><?= icono('check') ?><span>Aceptado</span></a>
      <?= boton_accion('/presupuestos/' . $p['id'] . '/estado', 'Rechazado', 'cerrar', '¿Marcar el presupuesto como rechazado?', 'boton boton--borde', ['estado' => 'rechazado']) ?>
      <?= boton_accion('/presupuestos/' . $p['id'] . '/estado', 'Volver a borrador para editar', 'lapiz', '', 'boton boton--texto', ['estado' => 'borrador']) ?>
    <?php elseif ($p['estado'] === 'rechazado'): ?>
      <?= boton_accion('/presupuestos/' . $p['id'] . '/estado', 'Volver a enviado', 'deshacer', '', 'boton boton--borde', ['estado' => 'enviado']) ?>
      <?= boton_accion('/presupuestos/' . $p['id'] . '/estado', 'Volver a borrador', 'lapiz', '', 'boton boton--texto', ['estado' => 'borrador']) ?>
    <?php else: ?>
      <?php if (!$proyecto): ?><a class="boton boton--principal" href="<?= e(url('/proyectos/nuevo?presupuesto=' . $p['id'])) ?>"><?= icono('carpeta') ?><span>Crear el proyecto</span></a><?php endif; ?>
      <?= boton_accion('/presupuestos/' . $p['id'] . '/estado', 'Deshacer la aceptación', 'deshacer', '¿Deshacer la aceptación? Vuelve a «Enviado» y se olvidan las opciones elegidas.', 'boton boton--texto', ['estado' => 'enviado']) ?>
    <?php endif; ?>
  </div>
  <p class="ayuda">
    <?= match ($p['estado']) {
        'borrador' => 'Al marcarlo como enviado se guarda su PDF en los documentos del cliente y deja de poder editarse.',
        'enviado' => 'Cuando el cliente responda, márcalo como aceptado o rechazado.',
        'aceptado' => 'Aceptado el ' . fecha(substr((string) $p['aceptado_en'], 0, 10)) . '.',
        default => 'Rechazado.',
    } ?>
  </p>
</section>

<?php if ($editable): ?>
<form method="post" action="<?= e(url('/presupuestos/' . $p['id'])) ?>" class="formulario" data-presupuesto>
  <?= campo_csrf() ?>
  <section class="tarjeta formulario">
    <h2>Datos</h2>
    <div class="rejilla">
      <div class="campo"><label for="pr-c">Cliente</label><select id="pr-c" name="cliente_id"><?= opciones($clientes, $p['cliente_id']) ?></select></div>
      <div class="campo"><label for="pr-pr">Proyecto ya creado <small class="ayuda">opcional</small></label><select id="pr-pr" name="proyecto_id"><option value="">Ninguno (se crea al aceptar)</option><?= opciones($proyectos, $p['proyecto_id'] ?? '') ?></select></div>
      <?= campo('fecha', 'Fecha', $p['fecha'], $errores, 'date', 'required') ?>
      <div class="campo"><label for="pr-pl">Plantilla</label><select id="pr-pl" name="plantilla_id"><option value="">Sin plantilla</option><?= opciones($plantillas, $p['plantilla_id'] ?? '') ?></select></div>
      <div class="campo"><label for="pr-cu">Cuenta bancaria</label><select id="pr-cu" name="cuenta_id"><option value="">No mostrar cuenta</option><?= opciones($cuentas, $p['cuenta_id'] ?? '') ?></select></div>
    </div>
    <fieldset class="campo">
      <legend>Información extra <small class="ayuda">opcional; sale en una línea bajo los datos</small></legend>
      <div class="rejilla">
        <?= campo('info_concepto', 'Concepto', $p['info_concepto'], $errores, 'text', 'maxlength="190" placeholder="Por ejemplo, Feria del Vino"') ?>
        <?= campo('info_fecha', 'Fecha', $p['info_fecha'], $errores, 'text', 'maxlength="80" placeholder="Por ejemplo, 14 y 15 de marzo"') ?>
        <?= campo('info_lugar', 'Lugar', $p['info_lugar'], $errores, 'text', 'maxlength="190"') ?>
      </div>
    </fieldset>
  </section>

  <section class="tarjeta" id="lineas">
    <h2>Servicios</h2>
    <?php if (!empty($errores['lineas'])): ?><p class="error"><?= e($errores['lineas']) ?></p><?php endif; ?>
    <?php if (!$lineas): ?><p class="vacio">Añade el primer servicio abajo.</p><?php endif; ?>
    <ol class="lineas-pres">
      <?php foreach ($lineas as $i => $l): $n = 'lineas[' . $i . ']'; $lid = (int) $l['id']; ?>
        <li class="linea-pres<?= (int) $l['opcion'] ? ' linea-pres--opcion' : '' ?>" data-linea>
          <input type="hidden" name="<?= $n ?>[id]" value="<?= $lid ?>">
          <div class="linea-pres__cabeza">
            <div class="campo"><label for="l<?= $lid ?>s">Servicio</label><select id="l<?= $lid ?>s" name="<?= $n ?>[servicio_id]" required><?= $opcionesServicio($l['servicio_id'] ? (int) $l['servicio_id'] : null, $l['servicio_nombre']) ?></select></div>
            <label class="interruptor"><input type="checkbox" name="<?= $n ?>[opcion]" value="1"<?= (int) $l['opcion'] ? ' checked' : '' ?>><span>Es una opción</span></label>
            <div class="linea-pres__mover">
              <button class="boton-icono" type="submit" name="accion" value="subir-<?= $lid ?>" aria-label="Subir" title="Subir"<?= $i === 0 ? ' disabled' : '' ?>><?= icono('arriba') ?></button>
              <button class="boton-icono" type="submit" name="accion" value="bajar-<?= $lid ?>" aria-label="Bajar" title="Bajar"<?= $i === count($lineas) - 1 ? ' disabled' : '' ?>><?= icono('abajo') ?></button>
              <button class="boton-icono boton-icono--peligro" type="submit" name="accion" value="eliminar-<?= $lid ?>" aria-label="Eliminar servicio" title="Eliminar servicio" data-confirmar-boton="¿Quitar este servicio del presupuesto?"><?= icono('papelera') ?></button>
            </div>
          </div>
          <div class="rejilla">
            <?= campo($n . '[descripcion]', 'Descripción', $l['descripcion'], [], 'text', 'maxlength="255"') ?>
          </div>
          <?= campo($n . '[notas]', 'Notas del servicio (opcional)', (string) $l['notas'], [], 'textarea', 'rows="2"') ?>
          <div class="precio-pres">
            <label class="interruptor"><input type="checkbox" name="<?= $n ?>[calculadora]" value="1" data-calculadora<?= (int) $l['calculadora'] ? ' checked' : '' ?>><span>Calculadora: personas × horas × €/hora</span></label>
            <div class="precio-pres__campos">
              <span data-solo-calc><?= campo($n . '[personas]', 'Personas', numero_campo($l['personas'] ?? 1), [], 'text', 'inputmode="decimal" data-personas class="corto"') ?></span>
              <span data-solo-calc><?= campo($n . '[horas]', 'Horas', numero_campo($l['horas']), [], 'text', 'inputmode="decimal" data-horas') ?></span>
              <span data-solo-calc><?= campo($n . '[precio_hora]', '€/hora', numero_campo($l['precio_hora']), [], 'text', 'inputmode="decimal" data-precio-hora') ?></span>
              <span data-solo-manual><?= campo($n . '[precio]', 'Precio (€, sin IVA)', numero_campo($l['precio']), [], 'text', 'inputmode="decimal" data-precio') ?></span>
              <?= campo($n . '[cantidad]', 'Cantidad (×)', numero_campo($l['cantidad']), [], 'text', 'inputmode="decimal" data-cantidad') ?>
              <p class="precio-pres__total">Importe: <strong data-importe><?= e(euros(importe_linea($l))) ?></strong></p>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
    <div class="anadir-linea">
      <div class="campo"><label for="nuevo-s">Servicio</label><select id="nuevo-s" name="nuevo_servicio_id"><option value="">Elige…</option><?= $opcionesServicio(null, '', true) ?></select>
        <?php if (!empty($errores['nuevo_servicio_id'])): ?><small class="error"><?= e($errores['nuevo_servicio_id']) ?></small><?php endif; ?></div>
      <button class="boton boton--borde" type="submit" name="accion" value="agregar"><?= icono('mas') ?><span>Agregar servicio</span></button>
    </div>
    <p class="ayuda">Varias líneas del mismo servicio marcadas como «opción» son alternativas: no se suman hasta que se elige una al aceptar.</p>
  </section>

  <section class="tarjeta formulario">
    <h2>Descuento y total</h2>
    <div class="rejilla">
      <?= campo('descuento_pct', 'Descuento parcial (% sobre todos los servicios)', numero_campo($p['descuento_pct']), $errores, 'text', 'inputmode="decimal" placeholder="0"') ?>
      <?= campo('descuento_concepto', 'Descuento total: concepto', $p['descuento_concepto'], $errores, 'text', 'maxlength="190" placeholder="Por ejemplo, Patrocinio del evento"') ?>
      <?= campo('descuento_importe', 'Descuento total: importe que se resta (€)', numero_campo($p['descuento_importe']), $errores, 'text', 'inputmode="decimal" placeholder="0"') ?>
    </div>
    <label class="interruptor"><input type="checkbox" name="mostrar_total" value="1"<?= (int) $p['mostrar_total'] ? ' checked' : '' ?>><span>Totales: sumar los servicios y mostrar el total</span></label>
    <dl class="datos totales-pres">
      <dt>Suma de servicios</dt><dd><?= e(euros($calc['subtotal'])) ?></dd>
      <?php if ($calc['parcial'] > 0): ?><dt>Descuento parcial</dt><dd>– <?= e(euros($calc['parcial'])) ?></dd><?php endif; ?>
      <?php if ($calc['fijo'] > 0): ?><dt>Descuento total</dt><dd>– <?= e(euros($calc['fijo'])) ?></dd><?php endif; ?>
      <dt><strong>Total</strong></dt><dd><strong><?= e(euros($calc['total'])) ?></strong> + IVA<?= (int) $p['mostrar_total'] ? '' : ' (no sale en el PDF)' ?></dd>
    </dl>
    <p class="ayuda">Las cifras de arriba son las de la última vez que guardaste. <?= $calc['opciones_sin_elegir'] ? 'Las opciones no están sumadas.' : '' ?></p>
  </section>

  <section class="tarjeta formulario">
    <h2>Observaciones</h2>
    <div class="campo"><label for="pr-ob" class="sr">Observaciones</label><textarea id="pr-ob" name="observaciones" rows="4"><?= e((string) $p['observaciones']) ?></textarea></div>
  </section>

  <section class="tarjeta formulario" data-plan>
    <h2>Pago y validez</h2>
    <fieldset class="campo">
      <legend>Forma de pago</legend>
      <div class="segmentos">
        <?php foreach (PLANES_PAGO as $k => $t): ?>
          <label><input type="radio" name="plan_pago" value="<?= $k ?>" data-plan-pago<?= $p['plan_pago'] === $k ? ' checked' : '' ?>><span><?= e($t) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <div data-solo-plan="dos_pagos">
      <?= campo('pago_inicial_pct', 'Porcentaje al aceptar', (string) $p['pago_inicial_pct'], $errores, 'number', 'min="1" max="99"', 'Lo habitual: 40 (y 60 al terminar). Si hay que comprar material, 60 (y 40 al terminar).') ?>
    </div>
    <div data-solo-plan="mensual">
      <?= campo('plan_mensual', 'Importe al mes (€, sin IVA)', numero_campo($det['mensual']), $errores, 'text', 'inputmode="decimal" placeholder="Vacío = el total"', 'Sin fecha de fin; se revisa cada 6 meses.') ?>
    </div>
    <div data-solo-plan="fraccionado" class="formulario">
      <div class="rejilla">
        <?= campo('plan_n', 'Número de pagos', (string) $det['n'], $errores, 'number', 'min="2" max="12" data-plan-n') ?>
        <div class="campo"><label for="pr-modo">Cómo se reparte</label><select id="pr-modo" name="plan_modo" data-plan-modo><?= opciones(MODOS_FRACCIONADO, $det['modo']) ?></select></div>
      </div>
      <ol class="pagos-plan">
        <?php for ($i = 0; $i < 12; $i++): ?>
          <li class="pagos-plan__fila" data-pago="<?= $i ?>">
            <span class="pagos-plan__num"><?= $i + 1 ?>.º</span>
            <span data-solo-valor><?= campo('plan_valor[' . $i . ']', 'Valor (% o €)', numero_campo($det['valores'][$i] ?? ''), [], 'text', 'inputmode="decimal"') ?></span>
            <?= campo('plan_cuando[' . $i . ']', 'Cuándo', $det['cuando'][$i] ?? '', [], 'text', 'maxlength="80" placeholder="Por ejemplo, a la entrega de los diseños"') ?>
          </li>
        <?php endfor; ?>
      </ol>
      <?php if ($avisoPlan): ?><p class="error"><?= e($avisoPlan) ?></p><?php endif; ?>
    </div>
    <div class="rejilla">
      <?= campo('validez_dias', 'Validez (días)', (string) $p['validez_dias'], $errores, 'number', 'min="1" max="365"') ?>
    </div>
    <p class="ayuda">En el PDF: «<?= e(texto_plan_pago($p, $calc['total'])) ?>» y «I.V.A. no incluido».</p>
  </section>

  <div class="acciones acciones--fijas">
    <button class="boton boton--principal" type="submit" name="accion" value="guardar">Guardar presupuesto</button>
  </div>
</form>

<section class="tarjeta">
  <h2>Más</h2>
  <div class="acciones">
    <?= boton_accion('/presupuestos/' . $p['id'] . '/duplicar', 'Duplicar', 'copiar', '', 'boton boton--borde') ?>
    <?= boton_accion('/presupuestos/' . $p['id'] . '/borrar', 'Borrar borrador', 'papelera', '¿Borrar el presupuesto ' . $p['numero'] . '?', 'boton boton--peligro') ?>
  </div>
</section>

<?php else: ?>
<section class="tarjeta">
  <h2>Servicios</h2>
  <ul class="lista">
    <?php foreach ($lineas as $l): $cuenta = !(int) $l['opcion'] || (int) $l['elegida']; ?>
      <li class="lista__fila<?= $cuenta ? '' : ' inactivo' ?>">
        <span class="lista__crece">
          <span class="lista__titulo"><?= e($l['descripcion'] ?: $l['servicio_nombre']) ?><?= (int) $l['opcion'] ? ' · opción' . ((int) $l['elegida'] ? ' elegida' : '') : '' ?></span>
          <span class="lista__meta"><?= e($l['servicio_nombre']) ?><?= (float) $l['cantidad'] != 1.0 ? ' · ' . e(numero_campo($l['cantidad'])) . ' × ' . e(euros((float) $l['precio'])) : '' ?></span>
        </span>
        <strong class="tarea__horas"><?= e(euros(importe_linea($l))) ?></strong>
      </li>
    <?php endforeach; ?>
  </ul>
  <dl class="datos totales-pres">
    <?php if ($calc['parcial'] > 0): ?><dt>Descuento del <?= e(numero_campo($p['descuento_pct'])) ?> %</dt><dd>– <?= e(euros($calc['parcial'])) ?></dd><?php endif; ?>
    <?php if ($calc['fijo'] > 0): ?><dt><?= e($p['descuento_concepto'] ?: 'Descuento') ?></dt><dd>– <?= e(euros($calc['fijo'])) ?></dd><?php endif; ?>
    <dt><strong>Total</strong></dt><dd><strong><?= e(euros($calc['total'])) ?></strong> + IVA</dd>
  </dl>
  <p class="ayuda">Forma de pago: <?= e(texto_plan_pago($p, $calc['total'])) ?> Validez: <?= (int) $p['validez_dias'] ?> días.</p>
</section>
<section class="tarjeta">
  <h2>Más</h2>
  <div class="acciones"><?= boton_accion('/presupuestos/' . $p['id'] . '/duplicar', 'Duplicar como nuevo borrador', 'copiar', '', 'boton boton--borde') ?></div>
</section>
<?php endif; ?>
