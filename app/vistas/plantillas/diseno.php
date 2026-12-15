<?php
$id = (int) $p['id'];
$otros = array_filter(array_map(fn ($t) => $t[0], TIPOS_PAGINA), fn ($k) => $k !== $tipo, ARRAY_FILTER_USE_KEY);
$campoV = '<input type="hidden" name="tipo" value="' . e($tipo) . '"><input type="hidden" name="v" value="' . $variante . '">';
$nombreTipo = TIPOS_PAGINA[$tipo][0];
$varias = count($variantes) > 1;
?>
<p class="miga"><a href="<?= e(url('/plantillas/' . $id)) ?>"><?= icono('izquierda') ?><?= e($p['nombre']) ?></a></p>
<header class="cabecera">
  <div>
    <h1>Diseño de páginas</h1>
    <p class="subtitulo">Lo que diseñes aquí es fijo para todas las propuestas con esta plantilla. En cada propuesta solo se rellena el contenido de los huecos.</p>
  </div>
  <div class="acciones">
    <a class="boton boton--borde" href="<?= e(url('/plantillas/' . $id . '/diseno/pdf?tipo=' . $tipo . '&v=' . $variante)) ?>" target="_blank" rel="noopener"><?= icono('ojo') ?><span>Ver PDF de muestra</span></a>
  </div>
</header>

<nav class="pestanas pestanas--diseno" aria-label="Tipo de página">
  <?php foreach (TIPOS_PAGINA as $clave => [$nombre]): ?>
    <a class="pestana<?= $clave === $tipo ? ' activa' : '' ?>" href="<?= e(url('/plantillas/' . $id . '/diseno?tipo=' . $clave)) ?>"<?= $clave === $tipo ? ' aria-current="page"' : '' ?>>
      <?= e($nombre) ?><?php if (!empty($guardados[$clave])): ?> <span class="marca-propio" title="Con diseño propio<?= $guardados[$clave] > 1 ? ': ' . $guardados[$clave] . ' diseños' : '' ?>">●<?= $guardados[$clave] > 1 ? $guardados[$clave] : '' ?></span><?php endif; ?>
    </a>
  <?php endforeach; ?>
</nav>

<div class="variantes" aria-label="Diseños de «<?= e($nombreTipo) ?>»">
  <span class="variantes__etiqueta">Diseños de «<?= e($nombreTipo) ?>»:</span>
  <?php foreach ($variantes as $n => $nombreV): ?>
    <a class="variante<?= $n === $variante ? ' activa' : '' ?>" href="<?= e(url(ruta_diseno($id, $tipo, '', $n))) ?>"<?= $n === $variante ? ' aria-current="page"' : '' ?>><?= e($nombreV) ?></a>
  <?php endforeach; ?>
  <?php if (count($variantes) < MAX_VARIANTES): ?>
    <form method="post" action="<?= e(url('/plantillas/' . $id . '/diseno/variante')) ?>" class="variantes__nueva" data-form-variante>
      <?= campo_csrf() ?><?= $campoV ?>
      <input type="hidden" name="diseno" value="" data-campo-diseno>
      <button class="boton boton--borde boton--mini" type="submit"><?= icono('mas') ?><span>Otro diseño (copia de este)</span></button>
    </form>
  <?php endif; ?>
  <p class="ayuda">Con varios diseños de un mismo tipo, en cada página de la propuesta eliges cuál usar.</p>
</div>

<noscript><p class="aviso-fijo aviso-fijo--error">El editor de diseño necesita JavaScript.</p></noscript>

<div class="disenador" data-disenador>
  <div class="disenador__zona">
    <div class="disenador__barra" role="toolbar" aria-label="Añadir elementos">
      <span class="disenador__etiqueta">Añadir:</span>
      <label class="sr" for="nuevo-hueco">Hueco de contenido</label>
      <select id="nuevo-hueco" data-nuevo-hueco></select>
      <button type="button" class="boton boton--borde boton--mini" data-anadir="hueco"><?= icono('mas') ?><span>Hueco</span></button>
      <button type="button" class="boton boton--borde boton--mini" data-anadir="texto"><?= icono('mas') ?><span>Texto fijo</span></button>
      <button type="button" class="boton boton--borde boton--mini" data-anadir="forma"><?= icono('mas') ?><span>Forma</span></button>
      <button type="button" class="boton boton--borde boton--mini" data-anadir="imagen-hueco" title="Un sitio para una imagen que pondrás en cada propuesta"><?= icono('mas') ?><span>Imagen de la propuesta</span></button>
      <button type="button" class="boton boton--borde boton--mini" data-anadir="imagen" title="Una imagen subida a la plantilla, igual en todas las propuestas"><?= icono('mas') ?><span>Imagen fija</span></button>
      <button type="button" class="boton boton--borde boton--mini" data-anadir="logo"><?= icono('mas') ?><span>Logo</span></button>
    </div>
    <div class="lienzo-marco">
      <div class="lienzo" data-lienzo tabindex="0" aria-label="Lienzo de la página <?= e(TIPOS_PAGINA[$tipo][0]) ?>"></div>
    </div>
    <p class="ayuda">Pulsa un elemento para elegirlo. Arrástralo para moverlo y usa la esquina de abajo a la derecha para cambiar su tamaño (con Mayús, sin deformar). Con las flechas se mueve 1 pt (con Mayús, 10). Supr lo borra. El lienzo es una vista aproximada: el resultado exacto está en «Ver PDF de muestra» después de guardar.</p>
    <h2 class="disenador__subtitulo">Elementos <small class="ayuda">el de arriba se ve por encima</small></h2>
    <ol class="capas" data-capas></ol>
  </div>
  <aside class="disenador__panel tarjeta" data-panel aria-live="polite"></aside>
</div>

<form method="post" action="<?= e(url('/plantillas/' . $id . '/diseno')) ?>" class="disenador__guardar" data-form-diseno>
  <?= campo_csrf() ?>
  <?= $campoV ?>
  <input type="hidden" name="diseno" value="" data-campo-diseno>
  <?php if ($varias || $variante > 1): ?>
    <div class="campo campo--en-linea"><label for="nombre-variante">Nombre de este diseño</label><input id="nombre-variante" type="text" name="nombre_variante" maxlength="80" value="<?= e($nombreVariante) ?>" placeholder="<?= e(nombre_variante($variante)) ?>"></div>
  <?php endif; ?>
  <button class="boton boton--principal" type="submit"><?= icono('check') ?><span>Guardar <?= $varias ? '«' . e($variantes[$variante]) . '» de ' : 'diseño de ' ?>«<?= e($nombreTipo) ?>»</span></button>
  <span class="ayuda" data-sin-guardar hidden>Hay cambios sin guardar.</span>
</form>

<section class="tarjeta" id="imagenes">
  <h2>Imágenes de la plantilla <span class="contador"><?= count($imagenes) ?></span></h2>
  <p class="ayuda">Sirven para todas las páginas: como fondo de una página o como imagen fija (por ejemplo, una textura o una foto de portada). PNG, JPG o WebP; para un fondo, mejor 1920 × 1080.</p>
  <?php if ($imagenes): ?>
    <ul class="imagenes-plantilla">
      <?php foreach ($imagenes as $im): ?>
        <li>
          <img src="<?= e(url('/plantilla-imagenes/' . $im['id'])) ?>" alt="" loading="lazy">
          <span><?= e($im['nombre'] ?: 'Imagen ' . $im['id']) ?></span>
          <?= boton_accion('/plantilla-imagenes/' . $im['id'] . '/borrar', 'Borrar', 'papelera', '¿Borrar esta imagen? Se quitará de los diseños que la usen. Los cambios sin guardar del diseño se pierden.', 'boton boton--texto', ['tipo' => $tipo, 'v' => $variante]) ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <form method="post" action="<?= e(url('/plantillas/' . $id . '/imagenes')) ?>" enctype="multipart/form-data" class="formulario formulario--linea" data-form-imagen>
    <?= campo_csrf() ?><?= $campoV ?>
    <input type="hidden" name="diseno" value="" data-campo-diseno>
    <input type="hidden" name="cambios" value="" data-campo-cambios>
    <div class="campo"><label for="img-nueva">Imagen</label><input id="img-nueva" type="file" name="imagen" accept="image/png,image/jpeg,image/webp" required></div>
    <div class="campo"><label for="img-nombre">Nombre <small class="ayuda">opcional</small></label><input id="img-nombre" type="text" name="nombre" maxlength="190"></div>
    <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Subir imagen</span></button></div>
  </form>
  <p class="ayuda">Al subir una imagen se guardan antes los cambios del diseño. Para una imagen distinta en cada propuesta (una foto del cliente, por ejemplo) no la subas aquí: usa «Imagen de la propuesta» y súbela en la página de la propuesta.</p>
</section>

<section class="tarjeta">
  <h2>Más</h2>
  <form method="post" action="<?= e(url('/plantillas/' . $id . '/diseno/copiar')) ?>" class="formulario formulario--linea" data-confirmar="Se cambiará el fondo y los elementos fijos de esta página por los de la otra. Los huecos de contenido se mantienen. ¿Seguir?">
    <?= campo_csrf() ?><?= $campoV ?>
    <div class="campo"><label for="copiar-desde">Copiar fondo y elementos fijos de</label><select id="copiar-desde" name="desde"><?= opciones($otros, '') ?></select></div>
    <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('copiar') ?><span>Copiar</span></button></div>
  </form>
  <div class="acciones">
    <?php if ($variante > 1): ?>
      <?= boton_accion('/plantillas/' . $id . '/diseno/restablecer', 'Borrar «' . $variantes[$variante] . '»', 'papelera', '¿Borrar «' . $variantes[$variante] . '» de «' . $nombreTipo . '»? Las páginas de propuesta que lo usan pasan al diseño 1.', 'boton boton--peligro', ['tipo' => $tipo, 'v' => $variante]) ?>
    <?php else: ?>
      <?= boton_accion('/plantillas/' . $id . '/diseno/restablecer', 'Volver al diseño de serie', 'papelera', '¿Borrar el diseño' . ($varias ? ' 1' : '') . ' de «' . $nombreTipo . '» y volver al de serie?', 'boton boton--peligro', ['tipo' => $tipo, 'v' => 1]) ?>
    <?php endif; ?>
  </div>
</section>

<script type="application/json" id="datos-disenador"><?= json_encode($datosEditor, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= e(url('/assets/disenador.js')) ?>?v=<?= VERSION_APP ?>" defer></script>
