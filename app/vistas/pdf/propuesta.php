<?php
// Las páginas llegan ya dibujadas desde documento_propuesta() según el diseño de la plantilla.
$n = count($hojas);
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><title><?= e($propuesta['nombre']) ?></title>
<style>
@page { margin: 0; }
body { margin: 0; font-size: 13pt; line-height: 1.35; }
<?= $css ?>
p { margin: 0 0 .6em; }
table { border-collapse: collapse; }
td { vertical-align: top; padding: 0; }
.pagina { position: relative; width: 960pt; height: 540pt; overflow: hidden; page-break-after: always; }
.pagina.ultima { page-break-after: auto; }
.el { position: absolute; overflow: hidden; }
.in { width: 100%; }
.vt { width: 100%; }
/* Contenido con estructura: los tamaños van en em, relativos al tamaño del hueco. */
.rejilla { width: 100%; }
.rejilla td { padding: 0 1.05em 1.05em 0; }
.tarjeta { padding: 0; }
.tarjeta .tit { font-size: 1.15em; font-weight: bold; margin-bottom: .45em; }
.tarjeta .corrido { margin: 0 0 .6em; }
ul { margin: 0 0 .6em; padding-left: 1.1em; }
ol { margin: 0 0 .6em; padding-left: 1.4em; }
li { margin-bottom: .3em; }
.nota { font-size: .8em; color: #666666; margin-top: .6em; }
.precios { width: 100%; }
.precios td { padding: .5em 0; border-bottom: .6pt solid #CCCCCC; font-size: .92em; }
.precios .grupo td { border-bottom-width: 1.2pt; padding-top: 1.4em; font-weight: bold; font-size: .77em; text-transform: uppercase; letter-spacing: 1pt; }
.precios .importe { text-align: right; white-space: nowrap; width: 30%; font-weight: bold; }
.unidad { font-weight: normal; font-size: .83em; color: #666666; }
.iva { font-size: .77em; color: #666666; margin-top: .8em; }
.linea { width: 100%; }
.linea td { padding-right: 1.05em; }
.raya { height: 3pt; margin-bottom: 1.05em; }
.fase-fecha { font-size: .8em; font-weight: bold; margin-bottom: .3em; }
.fase-nombre { font-size: 1.15em; font-weight: bold; margin-bottom: .45em; }
.fase-texto { font-size: .85em; }
.clausulas { width: 100%; }
.clausulas td { width: 50%; }
.clausulas td.izq { padding-right: 2.7em; }
.clausula { margin-bottom: .85em; }
.clausula--ultima { margin-bottom: 0; }
.imgs { width: 100%; }
.imgs td { text-align: center; vertical-align: middle; padding: 0 0 8pt 0; }
.imgs td.sep { padding-right: 8pt; }
.pie-img { font-size: .73em; color: #666666; margin-top: .3em; }
</style></head>
<body>
<?php foreach ($hojas as $i => $h): ?>
<div class="pagina<?= $i === $n - 1 ? ' ultima' : '' ?>" style="background-color:<?= e($h['color']) ?>">
<?= $h['html'] ?>
</div>
<?php endforeach; ?>
<?php if (!$hojas): ?><div class="pagina ultima"><div class="el" style="left:64pt;top:56pt;width:832pt;height:100pt"><p>Esta propuesta aún no tiene páginas.</p></div></div><?php endif; ?>
</body></html>
