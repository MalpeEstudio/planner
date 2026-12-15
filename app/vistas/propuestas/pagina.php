<?php
$gid = (int) $pg['id'];
$pid = (int) $p['id'];
$tipo = $pg['tipo'];
$dis = $editable ? '' : ' disabled';
$opServ = fn ($actual) => '<option value="">— Sin enlazar —</option>' . opciones($servicios, $actual ?? '');
?>
<p class="miga"><a href="<?= e(url('/propuestas/' . $pid . '#paginas')) ?>"><?= icono('izquierda') ?><?= e($p['nombre']) ?></a></p>
<header class="cabecera">
  <div>
    <h1><?= e(TIPOS_PAGINA[$tipo][0]) ?></h1>
    <p class="subtitulo">Página <?= $numero ?> de <?= $total ?> · <?= e(TIPOS_PAGINA[$tipo][1]) ?></p>
  </div>
  <div class="acciones">
    <a class="boton boton--borde" href="<?= e(url('/paginas/' . $gid . '/pdf')) ?>" target="_blank" rel="noopener"><?= icono('ojo') ?><span>Ver esta página</span></a>
  </div>
</header>
<?php if (!empty($pg['desborde'])): ?><p class="aviso-desborde">No cabe en el diseño de la plantilla: <strong><?= e($pg['desborde']) ?></strong>. En el PDF sale cortado. Recorta el texto y guarda.</p><?php endif; ?>
<?php if ($faltan): ?><p class="aviso-fijo">El diseño de esta página en la plantilla no tiene sitio para: <?= e(implode(', ', $faltan)) ?>. Eso no saldrá en el PDF<?php if ($plantillaId): ?> (se cambia en <a href="<?= e(url('/plantillas/' . $plantillaId . '/diseno?tipo=' . $tipo)) ?>">el diseño de la plantilla</a>)<?php endif; ?>.</p><?php endif; ?>
<?php if (!$editable): ?><section class="tarjeta tarjeta--aviso"><p>La propuesta no está en borrador: solo se puede ver. Para cambiarla, vuelve a ponerla en borrador.</p></section><?php endif; ?>

<form method="post" action="<?= e(url('/paginas/' . $gid)) ?>" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <fieldset class="sin-borde"<?= $dis ?>>
  <?php if ($tipo === 'portada'): ?>
    <?= campo('titulo', 'Título', $d['titulo'], [], 'text', 'maxlength="190" required') ?>
    <?= campo('subtitulo', 'Subtítulo (opcional)', $d['subtitulo'], [], 'text', 'maxlength="300"') ?>
    <p class="ayuda">El cliente (<?= e($p['cliente_nombre']) ?>) y la fecha salen solos.</p>

  <?php elseif ($tipo === 'separador'): ?>
    <div class="rejilla">
      <?= campo('numero', 'Número (opcional)', $d['numero'], [], 'text', 'maxlength="10" placeholder="01"') ?>
      <?= campo('titulo', 'Título', $d['titulo'], [], 'text', 'maxlength="190"') ?>
    </div>
    <?= campo('subtitulo', 'Subtítulo (opcional)', $d['subtitulo'], [], 'text', 'maxlength="300"') ?>

  <?php elseif ($tipo === 'texto'): ?>
    <?= campo('titulo', 'Título', $d['titulo'], [], 'text', 'maxlength="190"') ?>
    <?= campo('texto', 'Texto', $d['texto'], [], 'textarea', 'rows="10"', 'Deja una línea en blanco para separar párrafos. Si es muy largo no cabe: pártelo en dos páginas.') ?>

  <?php elseif ($tipo === 'cierre'): ?>
    <?= campo('titulo', 'Título', $d['titulo'], [], 'text', 'maxlength="190"') ?>
    <?= campo('texto', 'Texto (opcional)', $d['texto'], [], 'textarea', 'rows="4"', 'Los datos de contacto salen de tu perfil.') ?>

  <?php elseif ($tipo === 'condiciones'): ?>
    <?= campo('titulo', 'Título', $d['titulo'], [], 'text', 'maxlength="190"') ?>
    <p class="ayuda">Las cláusulas (<?= count($condiciones) ?>) se editan en <a href="<?= e(url('/propuestas/' . $pid . '#condiciones')) ?>">la propuesta</a>. Si no caben, la página se alarga a las que hagan falta.</p>

  <?php elseif ($tipo === 'servicios'): ?>
    <p class="ayuda">Título fijo: «<?= e(TITULO_SERVICIOS) ?>». Enlaza cada punto a un servicio para que se marque al crear el proyecto. Si dejas el nombre vacío, se usa el del servicio. Hasta 9.</p>
    <ol class="filas-pagina">
      <?php foreach (array_merge($d['items'], array_fill(0, FILAS_EN_BLANCO, ['servicio_id' => null, 'nombre' => '', 'texto' => ''])) as $i => $it): $n = 'items[' . $i . ']'; ?>
        <li class="fila-pagina">
          <div class="rejilla">
            <div class="campo"><label for="it<?= $i ?>s">Servicio</label><select id="it<?= $i ?>s" name="<?= $n ?>[servicio_id]"><?= $opServ($it['servicio_id']) ?></select></div>
            <?= campo($n . '[nombre]', 'Nombre', $it['nombre'], [], 'text', 'maxlength="190"') ?>
          </div>
          <?= campo($n . '[texto]', 'Descripción breve', $it['texto'], [], 'textarea', 'rows="2" maxlength="600"') ?>
        </li>
      <?php endforeach; ?>
    </ol>
    <p class="ayuda">Para quitar un punto, borra su nombre y deja el servicio sin enlazar. Guarda para tener más filas vacías.</p>

  <?php elseif ($tipo === 'columnas'): ?>
    <?= campo('titulo', 'Título', $d['titulo'], [], 'text', 'maxlength="190"') ?>
    <div class="columnas-pagina">
      <?php for ($i = 0; $i < MAX_COLUMNAS; $i++): $c = $d['columnas'][$i] ?? ['titulo' => '', 'items' => [], 'nota' => '']; $n = 'columnas[' . $i . ']'; ?>
        <fieldset class="fila-pagina">
          <legend>Columna <?= $i + 1 ?></legend>
          <?= campo($n . '[titulo]', 'Título', $c['titulo'], [], 'text', 'maxlength="190"') ?>
          <?= campo($n . '[items]', 'Lista (una línea por punto)', implode("\n", $c['items']), [], 'textarea', 'rows="6"') ?>
          <?= campo($n . '[nota]', 'Nota (opcional)', $c['nota'], [], 'textarea', 'rows="2" maxlength="600"') ?>
        </fieldset>
      <?php endfor; ?>
    </div>
    <p class="ayuda">Una columna vacía no sale. Útil para opciones A/B/C.</p>

  <?php elseif ($tipo === 'imagenes'): ?>
    <?= campo('titulo', 'Título (opcional)', $d['titulo'], [], 'text', 'maxlength="190"') ?>
    <?php if (!$d['imagenes']): ?><p class="vacio">Sin imágenes. Súbelas abajo.</p><?php endif; ?>
    <ol class="imagenes-pagina">
      <?php foreach ($d['imagenes'] as $i => $im): $n = 'imagenes[' . $i . ']'; ?>
        <li class="fila-pagina">
          <input type="hidden" name="<?= $n ?>[id]" value="<?= (int) $im['id'] ?>">
          <?php if (isset($imagenes[$im['id']])): ?><img class="imagen-pagina" src="<?= e(url('/propuesta-imagenes/' . (int) $im['id'])) ?>" alt="Imagen <?= $i + 1 ?>"><?php endif; ?>
          <?= campo($n . '[pie]', 'Pie (opcional)', $im['pie'], [], 'text', 'maxlength="300"') ?>
          <label class="interruptor"><input type="checkbox" name="<?= $n ?>[quitar]" value="1"><span>Quitar esta imagen</span></label>
        </li>
      <?php endforeach; ?>
    </ol>

  <?php elseif ($tipo === 'precios'): ?>
    <?= campo('titulo', 'Título', $d['titulo'], [], 'text', 'maxlength="190"') ?>
    <p class="ayuda">Si dejas el grupo vacío, el concepto va en el mismo grupo que el de arriba. Precios sin IVA. Para crear el proyecto se suman los de «pago único» y «1.er año» de cada servicio enlazado.</p>
    <ol class="filas-pagina">
      <?php foreach (array_merge($d['filas'], array_fill(0, FILAS_EN_BLANCO, ['grupo' => '', 'concepto' => '', 'precio' => null, 'unidad' => 'unico', 'servicio_id' => null])) as $i => $f): $n = 'filas[' . $i . ']'; $grupoAnterior = $i > 0 ? ($d['filas'][$i - 1]['grupo'] ?? null) : null; ?>
        <li class="fila-pagina">
          <div class="rejilla rejilla--precios">
            <?= campo($n . '[grupo]', 'Grupo', $f['grupo'] === $grupoAnterior ? '' : $f['grupo'], [], 'text', 'maxlength="120"' . ($grupoAnterior !== null && $f['grupo'] === $grupoAnterior ? ' placeholder="' . e($grupoAnterior) . '"' : '')) ?>
            <?= campo($n . '[concepto]', 'Concepto', $f['concepto'], [], 'text', 'maxlength="300"') ?>
            <?= campo($n . '[precio]', 'Precio (€)', numero_campo($f['precio']), [], 'text', 'inputmode="decimal"') ?>
            <div class="campo"><label for="fu<?= $i ?>">Unidad</label><select id="fu<?= $i ?>" name="<?= $n ?>[unidad]"><?= opciones(UNIDADES_PRECIO, $f['unidad']) ?></select></div>
            <div class="campo"><label for="fs<?= $i ?>">Servicio</label><select id="fs<?= $i ?>" name="<?= $n ?>[servicio_id]"><?= $opServ($f['servicio_id']) ?></select></div>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
    <?= campo('nota', 'Nota al pie (opcional)', $d['nota'], [], 'textarea', 'rows="2" maxlength="600"') ?>
    <p class="ayuda">Para quitar un concepto, borra su texto. En el PDF siempre sale «I.V.A. no incluido».</p>

  <?php elseif ($tipo === 'linea_tiempo'): ?>
    <?= campo('titulo', 'Título', $d['titulo'], [], 'text', 'maxlength="190"') ?>
    <ol class="filas-pagina">
      <?php foreach (array_merge($d['fases'], array_fill(0, FILAS_EN_BLANCO, ['nombre' => '', 'fecha' => '', 'texto' => ''])) as $i => $f): $n = 'fases[' . $i . ']'; ?>
        <li class="fila-pagina">
          <div class="rejilla">
            <?= campo($n . '[nombre]', 'Fase', $f['nombre'], [], 'text', 'maxlength="120"') ?>
            <?= campo($n . '[fecha]', 'Fecha o plazo', $f['fecha'], [], 'text', 'maxlength="60" placeholder="Por ejemplo, semana 1-2"') ?>
          </div>
          <?= campo($n . '[texto]', 'Descripción (opcional)', $f['texto'], [], 'text', 'maxlength="300"') ?>
        </li>
      <?php endforeach; ?>
    </ol>
    <p class="ayuda">Hasta 8 fases. Para quitar una, borra su nombre.</p>
  <?php endif; ?>
  </fieldset>
  <?php if ($editable): ?>
    <div class="acciones acciones--fijas">
      <button class="boton boton--principal" type="submit">Guardar página</button>
      <button class="boton boton--borde" type="submit" name="ir" value="propuesta">Guardar y volver</button>
    </div>
  <?php endif; ?>
</form>

<?php if ($editable && $tipo === 'imagenes' && count($d['imagenes']) < MAX_IMAGENES_PAGINA): ?>
<form method="post" action="<?= e(url('/paginas/' . $gid . '/imagenes')) ?>" enctype="multipart/form-data" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <h2>Subir imagen</h2>
  <p class="ayuda">PNG, JPG o WebP, hasta <?= (int) (MAX_IMAGEN_DOC_BYTES / 1048576) ?> MB. Hasta <?= MAX_IMAGENES_PAGINA ?> por página. Guarda antes los cambios de arriba.</p>
  <div class="rejilla">
    <div class="campo"><label for="pi-a">Archivo</label><input id="pi-a" type="file" name="imagen" accept="image/png,image/jpeg,image/webp" required></div>
    <?= campo('pie', 'Pie (opcional)', '', [], 'text', 'maxlength="300"') ?>
  </div>
  <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Subir</span></button></div>
</form>
<?php endif; ?>

<nav class="acciones paginacion-paginas" aria-label="Otras páginas">
  <?php if ($anterior): ?><a class="boton boton--texto" href="<?= e(url('/paginas/' . $anterior)) ?>"><?= icono('izquierda') ?><span>Página anterior</span></a><?php endif; ?>
  <?php if ($siguiente): ?><a class="boton boton--texto" href="<?= e(url('/paginas/' . $siguiente)) ?>"><span>Página siguiente</span><?= icono('derecha') ?></a><?php endif; ?>
</nav>
