<?php
$fondoColor = color_valido((string) $plantilla['color_fondo']) ? $plantilla['color_fondo'] : '#FFFFFF';
$principal = color_valido((string) $plantilla['color_principal']) ? $plantilla['color_principal'] : '#000000';
$total = count($paginas);
$nombreCliente = ($cliente['nombre_comercial'] ?? '') ?: ($cliente['razon_social'] ?? '');
$empresa = $perfil['nombre_comercial'] ?? '';
// Las condiciones pueden ocupar varias páginas: se despliegan aquí.
$desplegadas = [];
foreach ($paginas as $pg) {
    if ($pg['tipo'] === 'condiciones') {
        $trozos = columnas_condiciones($condiciones) ?: [[[]]];
        foreach ($trozos as $i => $cols) {
            $desplegadas[] = ['tipo' => 'condiciones', 'd' => $pg['d'] + ['_cols' => $cols, '_sigue' => $i > 0]];
        }
    } else {
        $desplegadas[] = $pg;
    }
}
$n = count($desplegadas);
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><title><?= e($propuesta['nombre']) ?></title>
<style>
@page { margin: 0; }
body { margin: 0; font-size: 13pt; line-height: 1.4; }
<?= $css ?>
p { margin: 0 0 8pt; }
table { border-collapse: collapse; }
td { vertical-align: top; padding: 0; }
.pagina { position: relative; width: 960pt; height: 540pt; overflow: hidden; page-break-after: always; background: <?= $fondoColor ?>; }
.pagina.ultima { page-break-after: auto; }
.pagina.fondo-principal { background: <?= $principal ?>; }
.fondo-img { position: absolute; left: 0; top: 0; width: 960pt; height: 540pt; }
.caja { position: absolute; left: 64pt; right: 64pt; top: 56pt; bottom: 64pt; }
.pie { position: absolute; left: 64pt; right: 64pt; bottom: 24pt; font-size: 8.5pt; color: #888888; }
.pie .num { position: absolute; right: 0; top: 0; }
h2 { font-size: 26pt; margin: 0 0 22pt; line-height: 1.15; }
.etq { font-size: 9pt; text-transform: uppercase; letter-spacing: 1.2pt; font-weight: bold; }
/* Portada y cierre */
.llena { color: <?= $fondoColor ?>; }
.llena h1, .llena h2, .llena .tit { color: <?= $fondoColor ?>; }
.portada-logo { position: absolute; left: 64pt; top: 52pt; max-height: 60pt; max-width: 240pt; }
.portada-titulo { position: absolute; left: 64pt; right: 200pt; top: 190pt; }
.portada-titulo h1 { font-size: 44pt; line-height: 1.08; margin: 0 0 14pt; }
.portada-titulo p { font-size: 16pt; }
.portada-datos { position: absolute; left: 64pt; bottom: 52pt; font-size: 12pt; }
/* Separador */
.sep { position: absolute; left: 64pt; right: 64pt; top: 170pt; }
.sep-num { font-size: 60pt; font-weight: bold; line-height: 1; margin-bottom: 12pt; }
.sep h2 { font-size: 40pt; margin: 0 0 10pt; }
/* Rejillas */
.rejilla { width: 100%; }
.rejilla td { padding: 0 14pt 14pt 0; }
.tarjeta { padding: 16pt 18pt; }
.tarjeta .tit { font-size: 15pt; font-weight: bold; margin-bottom: 6pt; }
.texto-libre { width: 640pt; font-size: 13pt; }
ul { margin: 0 0 8pt; padding-left: 14pt; }
li { margin-bottom: 4pt; }
.nota { font-size: 10.5pt; color: #666666; margin-top: 8pt; }
/* Precios */
.precios { width: 100%; }
.precios td { padding: 6pt 0; border-bottom: .6pt solid #CCCCCC; font-size: 12pt; }
.precios .grupo td { border-bottom: 1.2pt solid <?= $principal ?>; padding-top: 14pt; font-weight: bold; font-size: 10pt; text-transform: uppercase; letter-spacing: 1pt; }
.precios .importe { text-align: right; white-space: nowrap; width: 200pt; font-weight: bold; }
.unidad { font-weight: normal; font-size: 10pt; color: #666666; }
.iva { font-size: 10pt; color: #666666; margin-top: 10pt; }
/* Línea de tiempo */
.linea { width: 100%; margin-top: 30pt; }
.linea td { padding-right: 14pt; }
.raya { height: 3pt; margin-bottom: 14pt; }
.fase-fecha { font-size: 10.5pt; font-weight: bold; margin-bottom: 4pt; }
.fase-nombre { font-size: 15pt; font-weight: bold; margin-bottom: 6pt; }
.fase-texto { font-size: 11pt; }
/* Condiciones */
.clausulas { width: 100%; }
.clausulas td { width: 50%; padding-right: 26pt; font-size: 9.5pt; line-height: 1.35; }
.clausula { margin-bottom: 8pt; }
.clausula b { margin-right: 4pt; }
/* Imágenes */
.imgs { width: 100%; }
.imgs td { text-align: center; vertical-align: middle; padding: 0 8pt 8pt 0; }
.pie-img { font-size: 9.5pt; color: #666666; margin-top: 4pt; }
/* Cierre */
.cierre { position: absolute; left: 64pt; right: 64pt; top: 150pt; }
.cierre h2 { font-size: 46pt; }
.contacto { font-size: 13pt; line-height: 1.7; }
</style></head>
<body>
<?php foreach ($desplegadas as $i => $pg): $d = $pg['d']; $tipo = $pg['tipo']; $ultima = $i === $n - 1; $llena = in_array($tipo, ['portada', 'separador', 'cierre'], true); ?>
<div class="pagina<?= $ultima ? ' ultima' : '' ?><?= $llena ? ' fondo-principal llena' : '' ?>">
  <?php if ($fondoImagen && !$llena): ?><img class="fondo-img" src="<?= $fondoImagen ?>" alt=""><?php endif; ?>

  <?php if ($tipo === 'portada'): ?>
    <?php if ($logo): ?><img class="portada-logo" src="<?= $logo ?>" alt=""><?php endif; ?>
    <div class="portada-titulo">
      <h1 class="tit"><?= e($d['titulo']) ?></h1>
      <?php if ($d['subtitulo'] !== ''): ?><p><?= e($d['subtitulo']) ?></p><?php endif; ?>
    </div>
    <div class="portada-datos"><strong>Para <?= e($nombreCliente) ?></strong><br><?= e(fecha_larga(new DateTimeImmutable($propuesta['fecha'])) . ' de ' . substr($propuesta['fecha'], 0, 4)) ?> · <?= e($empresa) ?></div>

  <?php elseif ($tipo === 'separador'): ?>
    <div class="sep">
      <?php if ($d['numero'] !== ''): ?><div class="sep-num tit"><?= e($d['numero']) ?></div><?php endif; ?>
      <h2 class="tit"><?= e($d['titulo']) ?></h2>
      <?php if ($d['subtitulo'] !== ''): ?><p><?= e($d['subtitulo']) ?></p><?php endif; ?>
    </div>

  <?php elseif ($tipo === 'cierre'): ?>
    <div class="cierre">
      <h2 class="tit"><?= e($d['titulo']) ?></h2>
      <?php if ($d['texto'] !== ''): ?><?= parrafos($d['texto']) ?><?php endif; ?>
      <div class="contacto">
        <strong><?= e($empresa) ?></strong><br>
        <?= e(implode('  ·  ', array_filter([$perfil['telefono'] ?? '', $perfil['correo'] ?? '', $perfil['web'] ?? '']))) ?>
        <?php if (!empty($perfil['direccion'])): ?><br><?= e(str_replace("\n", ', ', trim($perfil['direccion']))) ?><?php endif; ?>
      </div>
    </div>
    <?php if ($logo): ?><img class="portada-logo" src="<?= $logo ?>" alt=""><?php endif; ?>

  <?php else: ?>
    <div class="caja">
    <?php if ($tipo === 'servicios'): $items = $d['items']; $porFila = count($items) > 4 ? 3 : 2; ?>
      <h2 class="tit"><?= e(TITULO_SERVICIOS) ?></h2>
      <table class="rejilla">
        <?php foreach (array_chunk($items, $porFila) as $fila): ?>
          <tr><?php foreach ($fila as $it): ?><td width="<?= round(100 / $porFila) ?>%"><div class="tarjeta fondo-secundario"><div class="tit"><?= e($it['nombre']) ?></div><?php if ($it['texto'] !== ''): ?><div><?= nl2br(e($it['texto'])) ?></div><?php endif; ?></div></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
      </table>

    <?php elseif ($tipo === 'texto'): ?>
      <?php if ($d['titulo'] !== ''): ?><h2 class="tit"><?= e($d['titulo']) ?></h2><?php endif; ?>
      <div class="texto-libre"><?= parrafos($d['texto']) ?></div>

    <?php elseif ($tipo === 'columnas'): $cols = $d['columnas']; ?>
      <?php if ($d['titulo'] !== ''): ?><h2 class="tit"><?= e($d['titulo']) ?></h2><?php endif; ?>
      <table class="rejilla"><tr>
        <?php foreach ($cols as $c): ?>
          <td width="<?= round(100 / max(1, count($cols))) ?>%"><div class="tarjeta fondo-secundario">
            <?php if ($c['titulo'] !== ''): ?><div class="tit"><?= e($c['titulo']) ?></div><?php endif; ?>
            <?php if ($c['items']): ?><ul><?php foreach ($c['items'] as $li): ?><li><?= e($li) ?></li><?php endforeach; ?></ul><?php endif; ?>
            <?php if ($c['nota'] !== ''): ?><div class="nota"><?= nl2br(e($c['nota'])) ?></div><?php endif; ?>
          </div></td>
        <?php endforeach; ?>
      </tr></table>

    <?php elseif ($tipo === 'imagenes'):
        $imgs = array_values(array_filter($d['imagenes'], fn ($im) => isset($imagenes[(int) $im['id']])));
        $cuantas = count($imgs);
        $altoCaja = ($d['titulo'] !== '' ? 330 : 380);
        [$porFila, $w, $h] = match (true) {
            $cuantas <= 1 => [1, 832, $altoCaja],
            $cuantas === 2 => [2, 408, $altoCaja],
            $cuantas === 3 => [3, 268, $altoCaja],
            default => [2, 408, $altoCaja / 2 - 22],
        };
    ?>
      <?php if ($d['titulo'] !== ''): ?><h2 class="tit"><?= e($d['titulo']) ?></h2><?php endif; ?>
      <table class="imgs">
        <?php foreach (array_chunk($imgs, $porFila) as $fila): ?>
          <tr><?php foreach ($fila as $im): $ruta = $imagenes[(int) $im['id']]; [$iw, $ih] = encajar_imagen($ruta, $w, $h - ($im['pie'] !== '' ? 18 : 0)); ?>
            <td width="<?= $w ?>"><img src="<?= imagen_data_uri($ruta) ?>" width="<?= $iw ?>pt" height="<?= $ih ?>pt" alt=""><?php if ($im['pie'] !== ''): ?><div class="pie-img"><?= e($im['pie']) ?></div><?php endif; ?></td>
          <?php endforeach; ?></tr>
        <?php endforeach; ?>
      </table>

    <?php elseif ($tipo === 'precios'): $grupoActual = null; ?>
      <h2 class="tit"><?= e($d['titulo'] ?: 'Precios') ?></h2>
      <table class="precios">
        <?php foreach ($d['filas'] as $f): ?>
          <?php if (($f['grupo'] ?? '') !== '' && $f['grupo'] !== $grupoActual): $grupoActual = $f['grupo']; ?>
            <tr class="grupo"><td colspan="2" class="principal"><?= e($f['grupo']) ?></td></tr>
          <?php endif; ?>
          <tr>
            <td><?= e($f['concepto']) ?></td>
            <td class="importe"><?= $f['precio'] === null ? '' : e(euros((float) $f['precio'])) ?> <span class="unidad"><?= e(UNIDADES_PRECIO[$f['unidad']] ?? '') ?></span></td>
          </tr>
        <?php endforeach; ?>
      </table>
      <?php if (($d['nota'] ?? '') !== ''): ?><p class="nota"><?= nl2br(e($d['nota'])) ?></p><?php endif; ?>
      <p class="iva">I.V.A. no incluido.</p>

    <?php elseif ($tipo === 'linea_tiempo'): $fases = $d['fases']; ?>
      <h2 class="tit"><?= e($d['titulo'] ?: 'Línea de tiempo') ?></h2>
      <table class="linea"><tr>
        <?php foreach ($fases as $f): ?>
          <td width="<?= round(100 / max(1, count($fases))) ?>%">
            <div class="raya fondo-principal"></div>
            <?php if ($f['fecha'] !== ''): ?><div class="fase-fecha principal"><?= e($f['fecha']) ?></div><?php endif; ?>
            <div class="fase-nombre"><?= e($f['nombre']) ?></div>
            <?php if ($f['texto'] !== ''): ?><div class="fase-texto"><?= nl2br(e($f['texto'])) ?></div><?php endif; ?>
          </td>
        <?php endforeach; ?>
      </tr></table>

    <?php elseif ($tipo === 'condiciones'): ?>
      <h2 class="tit"><?= e($d['titulo']) ?><?= !empty($d['_sigue']) ? ' (continuación)' : '' ?></h2>
      <?php if (!$condiciones): ?><p class="nota">Esta propuesta no tiene cláusulas.</p><?php endif; ?>
      <table class="clausulas"><tr>
        <?php foreach ($d['_cols'] as $col): ?>
          <td><?php foreach ($col as [$num, $texto]): ?><div class="clausula"><b class="principal"><?= $num ?>.</b><?= nl2br(e($texto)) ?></div><?php endforeach; ?></td>
        <?php endforeach; ?>
      </tr></table>
    <?php endif; ?>
    </div>
    <div class="pie"><?= e($empresa) ?><?= $nombreCliente !== '' ? ' · Propuesta para ' . e($nombreCliente) : '' ?><span class="num"><?= $i + 1 ?> / <?= $n ?></span></div>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$desplegadas): ?><div class="pagina ultima"><div class="caja"><p>Esta propuesta aún no tiene páginas.</p></div></div><?php endif; ?>
</body></html>
