<?php
/** Campos de venta del servicio (catálogo de presupuestos). Espera $s (o null en uno nuevo). */
$sv = $s ?? ['codigo' => '', 'precio' => null, 'unidad' => '', 'descripcion_comercial' => '', 'etiquetas' => ''];
$pre = isset($s['id']) ? 'sv' : 'ns';
?>
<div class="rejilla rejilla--venta">
  <div class="campo"><label for="<?= $pre ?>-codigo">Código</label><input id="<?= $pre ?>-codigo" name="codigo" maxlength="30" value="<?= e((string) $sv['codigo']) ?>" placeholder="WEB" autocomplete="off">
    <small class="ayuda">En el presupuesto, escribe @ y el código.</small></div>
  <div class="campo"><label for="<?= $pre ?>-precio">Precio (€, sin IVA)</label><input id="<?= $pre ?>-precio" name="precio" inputmode="decimal" value="<?= e(numero_campo($sv['precio'])) ?>" placeholder="Vacío = sin precio fijo">
    <small class="ayuda">Se puede cambiar en cada presupuesto.</small></div>
  <div class="campo"><label for="<?= $pre ?>-unidad">Unidad</label><input id="<?= $pre ?>-unidad" name="unidad" maxlength="30" value="<?= e((string) $sv['unidad']) ?>" list="unidades-venta" placeholder="ud">
    <datalist id="unidades-venta"><?php foreach (UNIDADES_VENTA as $u): ?><option value="<?= e($u) ?>"><?php endforeach; ?></datalist></div>
</div>
<?php if (isset($s['id'])): ?>
<div class="campo"><label for="<?= $pre ?>-com">Descripción comercial</label><textarea id="<?= $pre ?>-com" name="descripcion_comercial" rows="3"><?= e((string) $sv['descripcion_comercial']) ?></textarea>
  <small class="ayuda">Es el texto que se copia en la línea del presupuesto al elegir el servicio.</small></div>
<div class="campo"><label for="<?= $pre ?>-et">Etiquetas</label><input id="<?= $pre ?>-et" name="etiquetas" maxlength="500" value="<?= e((string) $sv['etiquetas']) ?>" placeholder="Separadas por comas"></div>
<?php endif; ?>
