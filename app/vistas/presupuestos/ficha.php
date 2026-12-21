<?php
unset($clientes[""]);
$det = detalle_plan($p);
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

<?php if ($editable):
/** Una fila de la tabla de conceptos. $k: clave del campo (id de la línea o __i__ en la plantilla). */
$filaLinea = function (array $l, string $k) use ($catalogoPorId): string {
    $n = 'lineas[' . $k . ']';
    $sid = $l['servicio_id'] ? (int) $l['servicio_id'] : 0;
    $serv = $catalogoPorId[$sid] ?? null;
    $calc = (int) $l['calculadora'] === 1;
    ob_start(); ?>
    <tr class="linea" data-linea>
      <td class="linea__asa">
        <button class="asa" type="button" data-asa draggable="true" aria-label="Mover la línea (flechas arriba y abajo)" title="Arrastra para ordenar"><?= icono('asa') ?></button>
        <input type="hidden" name="<?= $n ?>[id]" value="<?= (int) ($l['id'] ?? 0) ?>">
        <input type="hidden" name="<?= $n ?>[servicio_id]" value="<?= $sid ?: '' ?>" data-servicio>
      </td>
      <td class="linea__concepto">
        <p class="linea__ficha" data-ficha<?= $sid ? '' : ' hidden' ?>>
          <span data-ficha-texto><?= $sid ? e(($serv && $serv['codigo'] !== '' ? '@' . $serv['codigo'] . ' · ' : '') . ($serv['nombre'] ?? $l['servicio_nombre']) . ($serv && !$serv['tareas'] ? ' · solo venta' : '')) : '' ?></span>
          <button class="linea__desligar" type="button" data-desligar aria-label="Quitar el servicio y dejar la línea libre" title="Dejar como línea libre"><?= icono('cerrar') ?></button>
        </p>
        <div class="linea__buscador">
          <input name="<?= $n ?>[descripcion]" value="<?= e((string) $l['descripcion']) ?>" maxlength="255" data-concepto autocomplete="off" aria-label="Concepto" placeholder="Concepto, o @ para buscar un servicio" role="combobox" aria-autocomplete="list" aria-expanded="false">
        </div>
        <textarea name="<?= $n ?>[notas]" rows="1" maxlength="2000" data-crece aria-label="Descripción" placeholder="Descripción (opcional)"><?= e((string) $l['notas']) ?></textarea>
        <div class="linea__calc" data-solo-calc<?= $calc ? '' : ' hidden' ?>>
          <label>Personas <input name="<?= $n ?>[personas]" value="<?= e(numero_campo($l['personas'] ?? 1)) ?>" inputmode="decimal" data-personas></label>
          <span aria-hidden="true">×</span>
          <label>Horas <input name="<?= $n ?>[horas]" value="<?= e(numero_campo($l['horas'])) ?>" inputmode="decimal" data-horas></label>
          <span aria-hidden="true">×</span>
          <label>€/hora <input name="<?= $n ?>[precio_hora]" value="<?= e(numero_campo($l['precio_hora'])) ?>" inputmode="decimal" data-precio-hora></label>
        </div>
      </td>
      <td class="num" data-etiqueta="Cantidad"><input class="linea__num" name="<?= $n ?>[cantidad]" value="<?= e(numero_campo($l['cantidad'] ?? 1)) ?>" inputmode="decimal" data-cantidad aria-label="Cantidad"></td>
      <td data-etiqueta="Unidad"><input class="linea__unidad" name="<?= $n ?>[unidad]" value="<?= e((string) ($l['unidad'] ?? '')) ?>" maxlength="30" list="unidades-venta" data-unidad aria-label="Unidad"></td>
      <td class="num" data-etiqueta="Precio"><input class="linea__num linea__precio" name="<?= $n ?>[precio]" value="<?= e(numero_campo($l['precio'])) ?>" inputmode="decimal" data-precio aria-label="Precio (€)"<?= $calc ? ' readonly' : '' ?>></td>
      <td class="num" data-etiqueta="Dto. %"><input class="linea__num linea__dto" name="<?= $n ?>[descuento_pct]" value="<?= (float) ($l['descuento_pct'] ?? 0) ? e(numero_campo($l['descuento_pct'])) : '' ?>" inputmode="decimal" data-descuento aria-label="Descuento (%)" placeholder="0"></td>
      <td class="num linea__total"><strong data-importe><?= e(euros(importe_linea($l))) ?></strong></td>
      <td class="linea__acciones">
        <label class="linea__boton" title="Calculadora: personas × horas × €/hora"><input type="checkbox" name="<?= $n ?>[calculadora]" value="1" data-calculadora<?= $calc ? ' checked' : '' ?>><?= icono('calculadora') ?><span class="sr">Calculadora</span></label>
        <button class="linea__boton linea__boton--peligro" type="submit" name="accion" value="eliminar-<?= (int) ($l['id'] ?? 0) ?>" data-quitar aria-label="Quitar la línea" title="Quitar la línea"><?= icono('papelera') ?></button>
      </td>
    </tr>
    <?php return (string) ob_get_clean();
};
$vacia = ['id' => 0, 'servicio_id' => null, 'servicio_nombre' => '', 'descripcion' => '', 'notas' => '', 'calculadora' => 0, 'personas' => 1,
    'horas' => null, 'precio_hora' => $precioHora, 'precio' => 0, 'cantidad' => 1, 'unidad' => '', 'descuento_pct' => 0];
?>
<form method="post" action="<?= e(url('/presupuestos/' . $p['id'])) ?>" class="formulario" data-presupuesto>
  <?= campo_csrf() ?>
  <input type="hidden" name="lineas_enviadas" value="1">
  <script type="application/json" data-catalogo><?= json_encode(array_values($catalogo), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <datalist id="unidades-venta"><?php foreach (UNIDADES_VENTA as $u): ?><option value="<?= e($u) ?>"><?php endforeach; ?></datalist>

  <section class="tarjeta formulario">
    <h2>Datos</h2>
    <div class="rejilla">
      <div class="campo"><label for="pr-c">Cliente</label><select id="pr-c" name="cliente_id"><?= opciones($clientes, $p['cliente_id']) ?></select></div>
      <?= campo('fecha', 'Fecha', $p['fecha'], $errores, 'date', 'required data-fecha') ?>
      <div class="campo"><label for="pr-vence">Vencimiento</label><input id="pr-vence" type="date" name="vencimiento" value="<?= e(valor_anterior('vencimiento', vencimiento_presupuesto($p))) ?>" required data-vence>
        <small class="ayuda">Validez: <span data-validez><?= (int) $p['validez_dias'] ?></span> días.</small>
        <?php if (!empty($errores['vencimiento'])): ?><small class="error"><?= e($errores['vencimiento']) ?></small><?php endif; ?></div>
      <div class="campo"><label for="pr-pl">Plantilla del PDF</label><select id="pr-pl" name="plantilla_id"><option value="">Sin plantilla</option><?= opciones($plantillas, $p['plantilla_id'] ?? '') ?></select></div>
      <div class="campo"><label for="pr-cu">Cuenta bancaria</label><select id="pr-cu" name="cuenta_id"><option value="">No mostrar cuenta</option><?= opciones($cuentas, $p['cuenta_id'] ?? '') ?></select></div>
    </div>
    <details class="desplegable"<?= array_filter([$p['info_concepto'], $p['info_fecha'], $p['info_lugar']]) ? ' open' : '' ?>>
      <summary>Información extra <small class="ayuda">sale en una línea bajo los datos</small></summary>
      <div class="rejilla">
        <?= campo('info_concepto', 'Concepto', $p['info_concepto'], $errores, 'text', 'maxlength="190" placeholder="Por ejemplo, Feria del Vino"') ?>
        <?= campo('info_fecha', 'Fecha', $p['info_fecha'], $errores, 'text', 'maxlength="80" placeholder="Por ejemplo, 14 y 15 de marzo"') ?>
        <?= campo('info_lugar', 'Lugar', $p['info_lugar'], $errores, 'text', 'maxlength="190"') ?>
      </div>
    </details>
  </section>

  <section class="tarjeta formulario">
    <div class="tarjeta__cabeza">
      <h2>Texto al inicio</h2>
      <label class="interruptor"><input type="checkbox" name="mostrar_inicio" value="1" data-mostrar="inicio"<?= (int) $p['mostrar_inicio'] ? ' checked' : '' ?>><span>Mostrar en el PDF</span></label>
    </div>
    <div class="campo" data-texto="inicio"><label for="pr-ini" class="sr">Texto al inicio</label><textarea id="pr-ini" name="texto_inicio" rows="3" placeholder="Aclaraciones antes de los conceptos"><?= e((string) $p['texto_inicio']) ?></textarea></div>
  </section>

  <section class="tarjeta" id="lineas">
    <h2>Conceptos</h2>
    <?php if (!empty($errores['lineas'])): ?><p class="error"><?= e($errores['lineas']) ?></p><?php endif; ?>
    <div class="tabla__desliza">
      <table class="tabla-lineas">
        <thead>
          <tr>
            <th scope="col" class="linea__asa"><span class="sr">Orden</span></th>
            <th scope="col">Concepto</th>
            <th scope="col" class="num">Cantidad</th>
            <th scope="col">Unidad</th>
            <th scope="col" class="num">Precio</th>
            <th scope="col" class="num">Dto. %</th>
            <th scope="col" class="num">Total</th>
            <th scope="col"><span class="sr">Acciones</span></th>
          </tr>
        </thead>
        <tbody data-lineas>
          <?php foreach ($lineas as $l): ?><?= $filaLinea($l, (string) (int) $l['id']) ?><?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <template data-plantilla-linea><?= $filaLinea($vacia, '__i__') ?></template>
    <p class="vacio" data-sin-lineas<?= $lineas ? ' hidden' : '' ?>>Sin conceptos. Añade una línea y escribe @ para elegir un servicio, o escribe un concepto libre.</p>
    <div class="lineas__pie">
      <button class="boton boton--borde" type="submit" name="accion" value="agregar" data-anadir-linea><?= icono('mas') ?><span>Añadir línea</span></button>
      <dl class="totales-pres" data-totales>
        <dt>Subtotal</dt><dd data-subtotal><?= e(euros($calc['subtotal'])) ?></dd>
        <dt><label for="pr-dp">Descuento general (%)</label></dt><dd><input id="pr-dp" name="descuento_pct" value="<?= (float) $p['descuento_pct'] ? e(numero_campo($p['descuento_pct'])) : '' ?>" inputmode="decimal" placeholder="0" class="linea__num" data-dto-general></dd>
        <dt><input name="descuento_concepto" value="<?= e((string) $p['descuento_concepto']) ?>" maxlength="190" placeholder="Otro descuento (concepto)" aria-label="Concepto del descuento en euros"></dt>
        <dd><input name="descuento_importe" value="<?= (float) $p['descuento_importe'] ? e(numero_campo($p['descuento_importe'])) : '' ?>" inputmode="decimal" placeholder="0 €" class="linea__num" aria-label="Importe que se resta (€)" data-dto-fijo></dd>
        <dt class="totales-pres__total">Total</dt><dd class="totales-pres__total"><strong data-total><?= e(euros($calc['total'])) ?></strong></dd>
        <dt></dt><dd class="ayuda">I.V.A. no incluido</dd>
      </dl>
    </div>
    <?php foreach (['descuento_pct', 'descuento_importe'] as $k): ?><?php if (!empty($errores[$k])): ?><p class="error"><?= e($errores[$k]) ?></p><?php endif; ?><?php endforeach; ?>
    <label class="interruptor"><input type="checkbox" name="ocultar_total" value="1"<?= (int) $p['mostrar_total'] ? '' : ' checked' ?>><span>No mostrar totales en el PDF (cada concepto sale con su importe, sin suma ni total)</span></label>
  </section>

  <section class="tarjeta formulario">
    <div class="tarjeta__cabeza">
      <h2>Mensaje al final</h2>
      <label class="interruptor"><input type="checkbox" name="mostrar_final" value="1" data-mostrar="final"<?= (int) $p['mostrar_final'] ? ' checked' : '' ?>><span>Mostrar en el PDF</span></label>
    </div>
    <div class="campo" data-texto="final"><label for="pr-ob" class="sr">Mensaje al final</label><textarea id="pr-ob" name="observaciones" rows="3" placeholder="Condiciones, plazos, lo que no incluye…"><?= e((string) $p['observaciones']) ?></textarea></div>
  </section>

  <section class="tarjeta formulario" data-plan>
    <h2>Forma de pago</h2>
    <fieldset class="campo">
      <legend class="sr">Forma de pago</legend>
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
    <p class="ayuda">En el PDF: «<?= e(texto_plan_pago($p, $calc['total'])) ?>» y «I.V.A. no incluido».</p>
  </section>

  <section class="tarjeta formulario">
    <h2>Categorización</h2>
    <p class="ayuda">No sale en el PDF. Sirve para ordenar los presupuestos y para preparar el proyecto al aceptarlo.</p>
    <div class="rejilla">
      <div class="campo"><label for="pr-tp">Tipo de proyecto principal</label><select id="pr-tp" name="tipo_proyecto_id"><option value="">Sin indicar</option><?= opciones($tiposProyecto, $p['tipo_proyecto_id'] ?? '') ?></select></div>
      <div class="campo"><label for="pr-pr">Asignar a un proyecto ya creado</label><select id="pr-pr" name="proyecto_id"><option value="">Ninguno (se crea al aceptar)</option><?= opciones($proyectos, $p['proyecto_id'] ?? '') ?></select></div>
      <div class="campo"><label for="pr-et">Etiquetas</label><input id="pr-et" name="etiquetas" maxlength="500" value="<?= e((string) $p['etiquetas']) ?>" placeholder="Separadas por comas" list="etiquetas-presupuesto">
        <datalist id="etiquetas-presupuesto"><?php foreach ($etiquetasUsadas as $t): ?><option value="<?= e($t) ?>"><?php endforeach; ?></datalist></div>
    </div>
    <div class="campo"><label for="pr-ni">Nota interna</label><textarea id="pr-ni" name="nota_interna" rows="2" placeholder="Solo para ti"><?= e((string) $p['nota_interna']) ?></textarea></div>
  </section>

  <div class="acciones acciones--fijas">
    <span class="acciones__total">Total <strong data-total><?= e(euros($calc['total'])) ?></strong> + IVA</span>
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
  <h2>Conceptos</h2>
  <?php if ((int) $p['mostrar_inicio'] && trim((string) $p['texto_inicio']) !== ''): ?><div class="texto-doc"><?= parrafos($p['texto_inicio']) ?></div><?php endif; ?>
  <div class="tabla__desliza">
    <table class="tabla tabla-lineas tabla-lineas--lectura">
      <thead><tr><th scope="col">Concepto</th><th scope="col" class="num">Cantidad</th><th scope="col" class="num">Precio</th><th scope="col" class="num">Dto.</th><th scope="col" class="num">Total</th></tr></thead>
      <tbody>
        <?php foreach ($lineas as $l): $cuenta = !(int) $l['opcion'] || (int) $l['elegida']; ?>
          <tr<?= $cuenta ? '' : ' class="inactivo"' ?>>
            <td><strong><?= e($l['descripcion'] ?: $l['servicio_nombre']) ?></strong><?= (int) $l['opcion'] ? ' <span class="ayuda">opción' . ((int) $l['elegida'] ? ' elegida' : '') . '</span>' : '' ?>
              <?php if ($l['servicio_id']): ?><span class="tabla__sub"><?= e($l['servicio_nombre']) ?></span><?php else: ?><span class="tabla__sub">Línea libre</span><?php endif; ?>
              <?php if (trim((string) $l['notas']) !== ''): ?><span class="tabla__sub"><?= nl2br(e($l['notas'])) ?></span><?php endif; ?></td>
            <td class="num nowrap"><?= e(numero_campo($l['cantidad'])) ?><?= $l['unidad'] !== '' ? ' ' . e($l['unidad']) : '' ?></td>
            <td class="num nowrap"><?= e(euros((float) $l['precio'])) ?></td>
            <td class="num nowrap"><?= (float) $l['descuento_pct'] ? e(numero_campo($l['descuento_pct'])) . ' %' : '' ?></td>
            <td class="num nowrap"><strong><?= e(euros(importe_linea($l))) ?></strong></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <dl class="datos totales-pres">
    <dt>Subtotal</dt><dd><?= e(euros($calc['subtotal'])) ?></dd>
    <?php if ($calc['parcial'] > 0): ?><dt>Descuento del <?= e(numero_campo($p['descuento_pct'])) ?> %</dt><dd>– <?= e(euros($calc['parcial'])) ?></dd><?php endif; ?>
    <?php if ($calc['fijo'] > 0): ?><dt><?= e($p['descuento_concepto'] ?: 'Descuento') ?></dt><dd>– <?= e(euros($calc['fijo'])) ?></dd><?php endif; ?>
    <dt><strong>Total</strong></dt><dd><strong><?= e(euros($calc['total'])) ?></strong> + IVA</dd>
  </dl>
  <?php if ((int) $p['mostrar_final'] && trim((string) $p['observaciones']) !== ''): ?><div class="texto-doc"><?= parrafos($p['observaciones']) ?></div><?php endif; ?>
  <p class="ayuda">Forma de pago: <?= e(texto_plan_pago($p, $calc['total'])) ?> Vence el <?= e(fecha(vencimiento_presupuesto($p))) ?>.</p>
</section>
<?php if (trim((string) $p['nota_interna']) !== '' || $p['etiquetas'] !== '' || $p['tipo_proyecto_id']): ?>
<section class="tarjeta">
  <h2>Categorización</h2>
  <dl class="datos">
    <?php if ($p['tipo_proyecto_id']): ?><dt>Tipo de proyecto</dt><dd><?= e($tiposProyecto[$p['tipo_proyecto_id']] ?? '') ?></dd><?php endif; ?>
    <?php if ($p['etiquetas'] !== ''): ?><dt>Etiquetas</dt><dd><?= etiquetas_html($p['etiquetas']) ?></dd><?php endif; ?>
    <?php if (trim((string) $p['nota_interna']) !== ''): ?><dt>Nota interna</dt><dd><?= nl2br(e($p['nota_interna'])) ?></dd><?php endif; ?>
  </dl>
</section>
<?php endif; ?>
<section class="tarjeta">
  <h2>Más</h2>
  <div class="acciones">
    <?php if ($p['estado'] === 'aceptado' && $proyecto && $pendientesProyecto): ?>
      <a class="boton boton--principal" href="<?= e(url('/presupuestos/' . $p['id'] . '/al-proyecto')) ?>"><?= icono('carpeta') ?><span>Añadir sus servicios al proyecto</span></a>
    <?php endif; ?>
    <?= boton_accion('/presupuestos/' . $p['id'] . '/duplicar', 'Duplicar como nuevo borrador', 'copiar', '', 'boton boton--borde') ?>
  </div>
</section>
<?php endif; ?>
