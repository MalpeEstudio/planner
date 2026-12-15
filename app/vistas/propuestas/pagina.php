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
  <?php if (count($variantes) > 1): ?>
    <div class="campo"><label for="pg-diseno">Diseño de la página</label><select id="pg-diseno" name="diseno"><?= opciones($variantes, (int) ($d['diseno'] ?? 1)) ?></select>
      <small class="ayuda">Los diseños de «<?= e(TIPOS_PAGINA[$tipo][0]) ?>» que tiene la plantilla. Guarda y pulsa «Ver esta página» para verlo.</small></div>
  <?php endif; ?>
  <?php if ($tipo === 'portada'): ?>
    <?= campo('titulo', 'Título', $d['titulo'], [], 'text', 'maxlength="190" required') ?>
    <?= campo('subtitulo', 'Subtítulo (opcional)', $d['subtitulo'], [], 'text', 'maxlength="300"') ?>
    <p class="ayuda">El cliente (<?= e($p['cliente_nombre']) ?>) y la fecha salen solos.</p>

  <?php elseif ($tipo === 'separador'): ?>
    <div class="rejilla">
      <?= campo('numero', 'Número (opcional)', $d['numero'], [], 'text', 'maxlength="10" placeholder="01"') ?>
      <?= campo('titulo', 'Título (opcional)', $d['titulo'], [], 'text', 'maxlength="190"') ?>
    </div>
    <?= campo('subtitulo', 'Subtítulo (opcional)', $d['subtitulo'], [], 'text', 'maxlength="300"') ?>

  <?php elseif ($tipo === 'texto'): ?>
    <?= campo('titulo', 'Título (opcional)', $d['titulo'], [], 'text', 'maxlength="190"') ?>
    <?= editor_texto('texto', 'Texto', $d, 10, 'Si es muy largo no cabe: pártelo en dos páginas.') ?>

  <?php elseif ($tipo === 'cierre'): ?>
    <?= campo('titulo', 'Título (opcional)', $d['titulo'], [], 'text', 'maxlength="190"') ?>
    <?= editor_texto('texto', 'Texto (opcional)', $d, 4, 'Los datos de contacto salen de tu perfil.') ?>

  <?php elseif ($tipo === 'condiciones'): ?>
    <?= campo('titulo', 'Título (opcional)', $d['titulo'], [], 'text', 'maxlength="190"') ?>
    <p class="ayuda">Las cláusulas (<?= count($condiciones) ?>) se editan en <a href="<?= e(url('/propuestas/' . $pid . '#condiciones')) ?>">la propuesta</a>. Si no caben, la página se alarga a las que hagan falta.</p>

  <?php elseif ($tipo === 'servicios'): ?>
    <p class="ayuda">Título fijo: «<?= e(TITULO_SERVICIOS) ?>». Enlaza cada punto a un servicio para que se marque al crear el proyecto. Si dejas el nombre vacío, se usa el del servicio.</p>
    <?php $fila = function ($i, array $it) use ($opServ) { $n = 'items[' . $i . ']'; ob_start(); ?>
        <li class="fila-pagina">
          <div class="rejilla">
            <div class="campo"><label for="it<?= $i ?>s">Servicio</label><select id="it<?= $i ?>s" name="<?= $n ?>[servicio_id]"><?= $opServ($it['servicio_id']) ?></select></div>
            <?= campo($n . '[nombre]', 'Nombre', $it['nombre'], [], 'text', 'maxlength="190"') ?>
          </div>
          <?= campo($n . '[texto]', 'Descripción breve', $it['texto'], [], 'textarea', 'rows="2" maxlength="600"') ?>
          <button class="boton boton--texto boton--peq" type="button" data-quitar-fila><?= icono('papelera') ?><span>Quitar</span></button>
        </li>
    <?php return ob_get_clean(); }; ?>
    <?= filas_ampliables($fila, $d['items'], ['servicio_id' => null, 'nombre' => '', 'texto' => ''], 'Añadir servicio', MAX_ITEMS_SERVICIOS) ?>

  <?php elseif ($tipo === 'columnas'): $nFilas = count($d['tabla']); ?>
    <?= campo('titulo', 'Título (opcional)', $d['titulo'], [], 'text', 'maxlength="190"') ?>
    <div class="campo campo--filas-tabla">
      <label for="n-filas">Número de filas</label>
      <select id="n-filas" name="n_filas" data-filas-tabla><?= opciones([1 => '1 fila', 2 => '2 filas', 3 => '3 filas'], $nFilas) ?></select>
    </div>
    <div class="tabla-columnas">
      <?php for ($r = 0; $r < MAX_FILAS_TABLA; $r++): $celdas = $d['tabla'][$r] ?? [CELDA_VACIA]; ?>
        <fieldset class="tabla-columnas__fila" data-tabla-fila="<?= $r ?>"<?= $r >= $nFilas ? ' hidden' : '' ?>>
          <legend>Fila <?= $r + 1 ?></legend>
          <?php $celda = function ($i, array $c) use ($r) { $n = 'tabla[' . $r . '][' . $i . ']'; ob_start(); ?>
            <li class="fila-pagina tabla-columnas__celda">
              <?= campo($n . '[titulo]', 'Título de la columna', $c['titulo'], [], 'text', 'maxlength="190"') ?>
              <div class="campo">
                <label for="fmt-<?= $r ?>-<?= $i ?>">Formato</label>
                <select id="fmt-<?= $r ?>-<?= $i ?>" name="<?= $n ?>[formato]"><?= opciones(FORMATOS_CELDA, $c['formato'] ?? 'lista') ?></select>
              </div>
              <?= campo($n . '[items]', 'Contenido (en lista, una línea por punto)', ($c['formato'] ?? 'lista') === 'texto' ? ($c['texto'] ?? '') : implode("\n", $c['items']), [], 'textarea', 'rows="5"') ?>
              <?= campo($n . '[nota]', 'Nota (opcional)', $c['nota'], [], 'textarea', 'rows="2" maxlength="600"') ?>
              <button class="boton boton--texto boton--peq" type="button" data-quitar-fila><?= icono('papelera') ?><span>Quitar columna</span></button>
            </li>
          <?php return ob_get_clean(); }; ?>
          <?= filas_ampliables($celda, $celdas, CELDA_VACIA, 'Añadir columna', MAX_COLUMNAS) ?>
        </fieldset>
      <?php endfor; ?>
    </div>
    <p class="ayuda">Hasta 3 filas, cada una con 1 a 3 columnas. Las columnas reparten el ancho de su fila y no llevan fondo: solo ordenan los textos. Una columna vacía no sale.</p>

  <?php elseif ($tipo === 'imagenes'): ?>
    <?= campo('titulo', 'Título (opcional)', $d['titulo'], [], 'text', 'maxlength="190"') ?>

  <?php elseif ($tipo === 'precios'): ?>
    <?= campo('titulo', 'Título (opcional)', $d['titulo'], [], 'text', 'maxlength="190"') ?>
    <p class="ayuda">Si dejas el grupo vacío, el concepto va en el mismo grupo que el de arriba. Precios sin IVA. Para crear el proyecto se suman los de «pago único» y «1.er año» de cada servicio enlazado.</p>
    <?php $fila = function ($i, array $f) use ($opServ, $d) { $n = 'filas[' . $i . ']'; $grupoAnterior = is_int($i) && $i > 0 ? ($d['filas'][$i - 1]['grupo'] ?? null) : null; ob_start(); ?>
        <li class="fila-pagina">
          <div class="rejilla rejilla--precios">
            <?= campo($n . '[grupo]', 'Grupo', $f['grupo'] === $grupoAnterior ? '' : $f['grupo'], [], 'text', 'maxlength="120"' . ($grupoAnterior !== null && $f['grupo'] === $grupoAnterior ? ' placeholder="' . e($grupoAnterior) . '"' : '')) ?>
            <?= campo($n . '[concepto]', 'Concepto', $f['concepto'], [], 'text', 'maxlength="300"') ?>
            <?= campo($n . '[precio]', 'Precio (€)', numero_campo($f['precio']), [], 'text', 'inputmode="decimal"') ?>
            <div class="campo"><label for="fu<?= $i ?>">Unidad</label><select id="fu<?= $i ?>" name="<?= $n ?>[unidad]"><?= opciones(UNIDADES_PRECIO, $f['unidad']) ?></select></div>
            <div class="campo"><label for="fs<?= $i ?>">Servicio</label><select id="fs<?= $i ?>" name="<?= $n ?>[servicio_id]"><?= $opServ($f['servicio_id']) ?></select></div>
          </div>
          <button class="boton boton--texto boton--peq" type="button" data-quitar-fila><?= icono('papelera') ?><span>Quitar</span></button>
        </li>
    <?php return ob_get_clean(); }; ?>
    <?= filas_ampliables($fila, $d['filas'], ['grupo' => '', 'concepto' => '', 'precio' => null, 'unidad' => 'unico', 'servicio_id' => null], 'Añadir servicio', MAX_FILAS_PRECIOS) ?>
    <?= campo('nota', 'Nota al pie (opcional)', $d['nota'], [], 'textarea', 'rows="2" maxlength="600"') ?>
    <p class="ayuda">Un concepto sin texto no sale. En el PDF siempre sale «I.V.A. no incluido».</p>

  <?php elseif ($tipo === 'linea_tiempo'): ?>
    <?= campo('titulo', 'Título (opcional)', $d['titulo'], [], 'text', 'maxlength="190"') ?>
    <?php $fila = function ($i, array $f) { $n = 'fases[' . $i . ']'; ob_start(); ?>
        <li class="fila-pagina">
          <div class="rejilla">
            <?= campo($n . '[nombre]', 'Fase', $f['nombre'], [], 'text', 'maxlength="120"') ?>
            <?= campo($n . '[fecha]', 'Fecha o plazo', $f['fecha'], [], 'text', 'maxlength="60" placeholder="Por ejemplo, semana 1-2"') ?>
          </div>
          <?= campo($n . '[texto]', 'Descripción (opcional)', $f['texto'], [], 'text', 'maxlength="300"') ?>
          <button class="boton boton--texto boton--peq" type="button" data-quitar-fila><?= icono('papelera') ?><span>Quitar</span></button>
        </li>
    <?php return ob_get_clean(); }; ?>
    <?= filas_ampliables($fila, $d['fases'], ['nombre' => '', 'fecha' => '', 'texto' => ''], 'Añadir fase', MAX_FASES) ?>
  <?php endif; ?>

  <?php $imgsPagina = $d['imagenes'] ?? []; ?>
  <?php if ($imgsPagina || $tipo === 'imagenes' || $sitiosImagen): ?>
    <h2 class="titulo-seccion">Imágenes de esta página</h2>
    <?php if ($tipo !== 'imagenes'): ?>
      <p class="ayuda"><?= $sitiosImagen
          ? 'Salen donde el diseño de la plantilla tiene sitio: ' . e(implode(', ', array_map(fn ($n) => 'imagen ' . $n, $sitiosImagen))) . '. La 1.ª imagen va en «Imagen 1», la 2.ª en «Imagen 2»...'
          : 'El diseño de esta página no tiene sitio para imágenes, así que no saldrán. Añade «Imagen de la propuesta» en el diseño de la plantilla.' ?></p>
    <?php endif; ?>
    <?php if (!$imgsPagina): ?><p class="vacio">Sin imágenes. Súbelas abajo.</p><?php endif; ?>
    <ol class="imagenes-pagina">
      <?php foreach ($imgsPagina as $i => $im): $n = 'imagenes[' . $i . ']'; ?>
        <li class="fila-pagina">
          <input type="hidden" name="<?= $n ?>[id]" value="<?= (int) $im['id'] ?>">
          <?php if (isset($imagenes[$im['id']])): ?><img class="imagen-pagina" src="<?= e(url('/propuesta-imagenes/' . (int) $im['id'])) ?>" alt="Imagen <?= $i + 1 ?>"><?php endif; ?>
          <?php if ($tipo === 'imagenes'): ?><?= campo($n . '[pie]', 'Pie (opcional)', $im['pie'], [], 'text', 'maxlength="300"') ?><?php else: ?><strong>Imagen <?= $i + 1 ?></strong><input type="hidden" name="<?= $n ?>[pie]" value="<?= e($im['pie']) ?>"><?php endif; ?>
          <label class="interruptor"><input type="checkbox" name="<?= $n ?>[quitar]" value="1"><span>Quitar esta imagen</span></label>
        </li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
  </fieldset>
  <?php if ($editable): ?>
    <div class="acciones acciones--fijas">
      <button class="boton boton--principal" type="submit">Guardar página</button>
      <button class="boton boton--borde" type="submit" name="ir" value="propuesta">Guardar y volver</button>
    </div>
  <?php endif; ?>
</form>

<?php if ($editable && ($tipo === 'imagenes' || $sitiosImagen || $imgsPagina) && count($imgsPagina) < MAX_IMAGENES_PAGINA): ?>
<form method="post" action="<?= e(url('/paginas/' . $gid . '/imagenes')) ?>" enctype="multipart/form-data" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <h2>Subir imagen</h2>
  <p class="ayuda">PNG, JPG o WebP, hasta <?= (int) (MAX_IMAGEN_DOC_BYTES / 1048576) ?> MB. Hasta <?= MAX_IMAGENES_PAGINA ?> por página. Guarda antes los cambios de arriba.</p>
  <div class="rejilla">
    <div class="campo"><label for="pi-a">Archivo</label><input id="pi-a" type="file" name="imagen" accept="image/png,image/jpeg,image/webp" required></div>
    <?php if ($tipo === 'imagenes'): ?><?= campo('pie', 'Pie (opcional)', '', [], 'text', 'maxlength="300"') ?><?php endif; ?>
  </div>
  <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Subir</span></button></div>
</form>
<?php endif; ?>

<nav class="acciones paginacion-paginas" aria-label="Otras páginas">
  <?php if ($anterior): ?><a class="boton boton--texto" href="<?= e(url('/paginas/' . $anterior)) ?>"><?= icono('izquierda') ?><span>Página anterior</span></a><?php endif; ?>
  <?php if ($siguiente): ?><a class="boton boton--texto" href="<?= e(url('/paginas/' . $siguiente)) ?>"><span>Página siguiente</span><?= icono('derecha') ?></a><?php endif; ?>
</nav>
