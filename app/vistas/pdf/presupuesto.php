<?php
$fondo = color_valido((string) $plantilla['color_fondo']) ? $plantilla['color_fondo'] : '#FFFFFF';
$validoHasta = (new DateTimeImmutable($p['fecha']))->modify('+' . (int) $p['validez_dias'] . ' days');
$opciones = array_filter($lineas, fn ($l) => (int) $l['opcion']);
$aceptado = ($p['estado'] ?? '') === 'aceptado';
$infoExtra = array_filter([$p['info_concepto'], $p['info_fecha'], $p['info_lugar']], fn ($v) => trim((string) $v) !== '');
$visibles = array_values(array_filter($lineas, fn ($l) => !($aceptado && (int) $l['opcion'] && !(int) $l['elegida'])));
$conDto = (bool) array_filter($visibles, fn ($l) => (float) ($l['descuento_pct'] ?? 0) > 0);
$cantidad = fn ($l) => numero_campo($l['cantidad'] ?? 1) . (($l['unidad'] ?? '') !== '' ? ' ' . $l['unidad'] : '');
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><title><?= e($p['numero']) ?></title>
<style>
@page { margin: 16mm 16mm 18mm; }
html { background: <?= $fondo ?>; }
body { margin: 0; font-size: 9.5pt; line-height: 1.4; background: <?= $fondo ?>; }
<?= $css ?>
p { margin: 0 0 4pt; }
table { border-collapse: collapse; width: 100%; }
td, th { vertical-align: top; padding: 0; }
.cabeza td { vertical-align: bottom; }
.logo { max-height: 22mm; max-width: 70mm; }
.titulo { font-size: 24pt; font-weight: bold; letter-spacing: 1pt; margin: 0; line-height: 1; text-align: right; }
.subtitulo { text-align: right; font-size: 10pt; margin-top: 3pt; }
.numero { text-align: right; font-size: 9pt; margin-top: 6pt; }
.barra { height: 3pt; margin: 8mm 0 6mm; }
.partes td { width: 50%; padding-right: 8mm; font-size: 8.5pt; }
.etq { font-size: 7pt; text-transform: uppercase; letter-spacing: .8pt; font-weight: bold; margin-bottom: 3pt; }
.nombre { font-weight: bold; font-size: 10pt; }
.extra { margin-top: 6mm; padding: 3mm 4mm; font-size: 9pt; }
.lineas { margin-top: 6mm; }
.lineas th { text-align: left; font-size: 7pt; text-transform: uppercase; letter-spacing: .8pt; padding: 0 0 3pt; border-bottom: 1.5pt solid; }
.lineas td { padding: 5pt 0; border-bottom: .5pt solid #CCCCCC; }
.lineas .precio { text-align: right; white-space: nowrap; width: 28mm; }
.lineas .cant { text-align: right; white-space: nowrap; width: 20mm; padding-right: 4mm; }
.lineas .dto { text-align: right; white-space: nowrap; width: 14mm; padding-right: 4mm; }
.lineas .unit { text-align: right; white-space: nowrap; width: 24mm; padding-right: 4mm; }
.lineas th.cant, .lineas th.dto, .lineas th.unit, .lineas th.precio { text-align: right; }
.texto { margin-top: 6mm; }
.desc { font-weight: bold; }
.notas { font-size: 8pt; margin-top: 2pt; color: #555555; }
.serv { font-size: 7pt; text-transform: uppercase; letter-spacing: .5pt; color: #777777; }
.opcion { font-size: 7pt; font-weight: bold; text-transform: uppercase; padding: 1pt 4pt; border: .8pt solid; border-radius: 3pt; }
.no-suma { color: #777777; }
.totales { margin-top: 3mm; }
.totales td { padding: 3pt 0; text-align: right; }
.totales .importe { width: 32mm; white-space: nowrap; }
.total td { font-size: 12pt; font-weight: bold; padding-top: 5pt; }
.iva { font-size: 8pt; text-align: right; margin-top: 2pt; }
.bloque { margin-top: 7mm; }
.pie { margin-top: 8mm; padding-top: 4mm; border-top: .8pt solid #BBBBBB; font-size: 8pt; }
.pie td { padding: 1.5pt 8pt 1.5pt 0; }
.pie .clave { width: 32mm; font-weight: bold; }
</style></head>
<body>
<table class="cabeza"><tr>
  <td><?php if ($logo): ?><img class="logo" src="<?= $logo ?>" alt=""><?php else: ?><span class="tit nombre"><?= e($perfil['nombre_comercial'] ?? '') ?></span><?php endif; ?></td>
  <td>
    <p class="titulo tit">PRESUPUESTO</p>
    <p class="subtitulo principal">Propuesta de servicios</p>
    <p class="numero">Nº <strong><?= e($p['numero']) ?></strong> · <?= e(fecha($p['fecha'])) ?></p>
  </td>
</tr></table>
<div class="barra fondo-principal"></div>

<table class="partes"><tr>
  <td>
    <div class="etq principal">De</div>
    <div class="nombre"><?= e($perfil['razon_social'] ?: ($perfil['nombre_comercial'] ?? '')) ?></div>
    <?php if (!empty($perfil['nif'])): ?><div>NIF <?= e($perfil['nif']) ?></div><?php endif; ?>
    <?php if (!empty($perfil['direccion'])): ?><div><?= nl2br(e($perfil['direccion'])) ?></div><?php endif; ?>
    <div><?= e(implode(' · ', array_filter([$perfil['telefono'] ?? '', $perfil['correo'] ?? '', $perfil['web'] ?? '']))) ?></div>
  </td>
  <td>
    <div class="etq principal">Para</div>
    <div class="nombre"><?= e(($cliente['razon_social'] ?? '') ?: ($cliente['nombre_comercial'] ?? '')) ?></div>
    <?php if (!empty($cliente['razon_social']) && $cliente['razon_social'] !== $cliente['nombre_comercial']): ?><div><?= e($cliente['nombre_comercial']) ?></div><?php endif; ?>
    <?php if (!empty($cliente['nif'])): ?><div>NIF <?= e($cliente['nif']) ?></div><?php endif; ?>
    <?php if (direccion_completa($cliente) !== ''): ?><div><?= nl2br(e(direccion_completa($cliente))) ?></div><?php endif; ?>
  </td>
</tr></table>

<?php if ($infoExtra): ?>
  <div class="extra fondo-secundario"><?= e(implode('  ·  ', $infoExtra)) ?></div>
<?php endif; ?>

<?php if ((int) ($p['mostrar_inicio'] ?? 0) && trim((string) ($p['texto_inicio'] ?? '')) !== ''): ?>
  <div class="texto"><?= parrafos($p['texto_inicio']) ?></div>
<?php endif; ?>

<table class="lineas">
  <thead><tr>
    <th class="borde-principal">Concepto</th>
    <th class="cant borde-principal">Cantidad</th>
    <th class="unit borde-principal">Precio</th>
    <?php if ($conDto): ?><th class="dto borde-principal">Dto.</th><?php endif; ?>
    <th class="precio borde-principal">Total</th>
  </tr></thead>
  <tbody>
  <?php foreach ($visibles as $l): $op = (int) $l['opcion']; $suma = !$op || (int) $l['elegida']; ?>
    <tr>
      <td>
        <div class="desc"><?= e($l['descripcion'] ?: $l['servicio_nombre']) ?></div>
        <?php if (trim((string) $l['notas']) !== ''): ?><div class="notas"><?= nl2br(e($l['notas'])) ?></div><?php endif; ?>
      </td>
      <td class="cant"><?= e($cantidad($l)) ?></td>
      <td class="unit"><?= e(euros((float) $l['precio'])) ?></td>
      <?php if ($conDto): ?><td class="dto"><?= (float) ($l['descuento_pct'] ?? 0) > 0 ? e(numero_campo($l['descuento_pct'])) . ' %' : '' ?></td><?php endif; ?>
      <td class="precio<?= $suma ? '' : ' no-suma' ?>"><?= e(euros(importe_linea($l))) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<?php if ($opciones && !$aceptado): ?>
  <p class="notas">Las opciones son alternativas: no se suman hasta elegir una.</p>
<?php endif; ?>

<?php if ((int) $p['mostrar_total'] || $calc['parcial'] > 0 || $calc['fijo'] > 0): ?>
<table class="totales">
  <?php if ($calc['parcial'] > 0 || $calc['fijo'] > 0): ?>
    <?php if ((int) $p['mostrar_total']): ?><tr><td>Subtotal</td><td class="importe"><?= e(euros($calc['subtotal'])) ?></td></tr><?php endif; ?>
    <?php if ($calc['parcial'] > 0): ?><tr><td>Descuento del <?= e(numero_campo($p['descuento_pct'])) ?> %</td><td class="importe">– <?= e(euros($calc['parcial'])) ?></td></tr><?php endif; ?>
    <?php if ($calc['fijo'] > 0): ?><tr><td><?= e($p['descuento_concepto'] ?: 'Descuento') ?></td><td class="importe">– <?= e(euros($calc['fijo'])) ?></td></tr><?php endif; ?>
  <?php endif; ?>
  <?php if ((int) $p['mostrar_total']): ?>
    <tr class="total"><td class="tit">Total</td><td class="importe tit"><?= e(euros($calc['total'])) ?></td></tr>
  <?php endif; ?>
</table>
<?php endif; ?>
<p class="iva">I.V.A. no incluido</p>

<?php if ((int) ($p['mostrar_final'] ?? 1) && trim((string) $p['observaciones']) !== ''): ?>
  <div class="bloque"><?= parrafos($p['observaciones']) ?></div>
<?php endif; ?>

<div class="pie">
  <table>
    <tr><td class="clave principal">Forma de pago</td><td><?= e(texto_plan_pago($p, $calc['total'])) ?></td></tr>
    <tr><td class="clave principal">Validez</td><td>Hasta el <?= e(fecha($validoHasta)) ?> (<?= (int) $p['validez_dias'] ?> días).</td></tr>
    <?php if ($cuenta): ?><tr><td class="clave principal">Cuenta</td><td><?= e(formatear_iban($cuenta['iban'])) ?></td></tr><?php endif; ?>
    <tr><td class="clave principal">Impuestos</td><td>I.V.A. no incluido.</td></tr>
  </table>
</div>
</body></html>
