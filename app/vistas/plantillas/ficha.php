<p class="miga"><a href="<?= e(url('/plantillas')) ?>"><?= icono('izquierda') ?>Plantillas</a></p>
<header class="cabecera">
  <div>
    <h1><?= e($p['nombre']) ?></h1>
    <p class="subtitulo"><?= $p['archivada'] ? 'Archivada: no sale al crear documentos nuevos.' : 'Los cambios valen para los documentos que la usan la próxima vez que se genere su PDF.' ?></p>
  </div>
  <div class="acciones">
    <a class="boton boton--borde" href="<?= e(url('/plantillas/' . $p['id'] . '/ejemplo')) ?>" target="_blank" rel="noopener"><?= icono('ojo') ?><span>Ejemplo A4</span></a>
    <a class="boton boton--borde" href="<?= e(url('/plantillas/' . $p['id'] . '/ejemplo?formato=16:9')) ?>" target="_blank" rel="noopener"><?= icono('ojo') ?><span>Ejemplo 16:9</span></a>
  </div>
</header>

<form method="post" action="<?= e(url('/plantillas/' . $p['id'])) ?>" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <h2>Aspecto</h2>
  <div class="rejilla">
    <?= campo('nombre', 'Nombre', $p['nombre'], $errores, 'text', 'required maxlength="120"') ?>
    <div class="campo">
      <label for="logo">Logo</label>
      <select id="logo" name="logo"><?= opciones([1 => 'Versión 1' . ($perfil['logo1'] ?? null ? '' : ' (no subida)'), 2 => 'Versión 2' . ($perfil['logo2'] ?? null ? '' : ' (no subida)'), 0 => 'Sin logo'], valor_anterior('logo', $p['logo'])) ?></select>
      <small class="ayuda">Los logos se suben en <a href="<?= e(url('/perfil#logos')) ?>">Perfil de empresa</a>.</small>
    </div>
    <div class="campo">
      <label for="cuenta">Cuenta bancaria por defecto</label>
      <select id="cuenta" name="cuenta_id"><option value="">Ninguna</option><?= opciones($cuentas, valor_anterior('cuenta_id', $p['cuenta_id'])) ?></select>
      <small class="ayuda">Cada presupuesto puede elegir otra.</small>
    </div>
  </div>
  <div class="rejilla rejilla--colores">
    <?= campo('color_principal', 'Color principal (títulos, barras)', strtolower($p['color_principal']), $errores, 'color') ?>
    <?= campo('color_secundario', 'Color secundario (fondos suaves)', strtolower($p['color_secundario']), $errores, 'color') ?>
    <?= campo('color_texto', 'Color del texto', strtolower($p['color_texto']), $errores, 'color') ?>
    <?= campo('color_fondo', 'Color de fondo', strtolower($p['color_fondo']), $errores, 'color') ?>
  </div>
  <div class="rejilla">
    <div class="campo"><label for="ft">Tipografía de títulos</label><select id="ft" name="fuente_titulos"><?= opciones($fuentes, valor_anterior('fuente_titulos', $p['fuente_titulos'])) ?></select></div>
    <div class="campo"><label for="fx">Tipografía del texto</label><select id="fx" name="fuente_texto"><?= opciones($fuentes, valor_anterior('fuente_texto', $p['fuente_texto'])) ?></select></div>
  </div>
  <p class="ayuda">¿Falta una tipografía? Súbela en <a href="<?= e(url('/plantillas#tipografias')) ?>">Plantillas → Tipografías</a>.</p>
  <div class="acciones"><button class="boton boton--principal" type="submit">Guardar plantilla</button></div>
</form>

<section class="tarjeta" id="diseno">
  <h2>Diseño de páginas de propuesta</h2>
  <p class="ayuda">Diseña a tu forma cada tipo de página: fondo, logo, formas, imágenes, textos fijos y dónde va el contenido. Es fijo para todas las propuestas con esta plantilla; en cada propuesta solo se rellena el contenido. Los presupuestos (A4) no cambian.</p>
  <ul class="disenos-lista">
    <?php foreach (TIPOS_PAGINA as $clave => [$nombre]): ?>
      <li><a href="<?= e(url('/plantillas/' . $p['id'] . '/diseno?tipo=' . $clave)) ?>"><span><?= e($nombre) ?></span><small><?= empty($disenos[$clave]) ? 'De serie' : ($disenos[$clave] > 1 ? $disenos[$clave] . ' diseños' : 'Diseño propio') ?></small></a></li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="tarjeta" id="fondo">
  <h2>Imagen de fondo general <small class="ayuda">opcional</small></h2>
  <p class="ayuda">En el diseño de serie se pone detrás de las páginas de contenido de las propuestas (16:9). En «Diseño de páginas» puedes elegir, página a página, esta imagen, otra o ninguna. Los presupuestos usan solo el color de fondo para que se lean bien al imprimir.</p>
  <?php if ($p['imagen_fondo']): ?>
    <p><img class="fondo-previa" src="<?= e(url('/plantillas/' . $p['id'] . '/fondo')) ?>" alt="Imagen de fondo actual"></p>
    <?= boton_accion('/plantillas/' . $p['id'] . '/fondo/borrar', 'Quitar la imagen', 'papelera', '¿Quitar la imagen de fondo?', 'boton boton--peligro') ?>
  <?php endif; ?>
  <form method="post" action="<?= e(url('/plantillas/' . $p['id'] . '/fondo')) ?>" enctype="multipart/form-data" class="formulario formulario--linea">
    <?= campo_csrf() ?>
    <div class="campo"><label for="fondo-img"><?= $p['imagen_fondo'] ? 'Cambiar la imagen' : 'Imagen' ?> (PNG, JPG o WebP; mejor 1920 × 1080)</label><input id="fondo-img" type="file" name="imagen" accept="image/png,image/jpeg,image/webp" required></div>
    <div class="acciones"><button class="boton boton--borde" type="submit">Subir imagen</button></div>
  </form>
</section>

<section class="tarjeta" id="condiciones">
  <h2>Términos y condiciones <span class="contador"><?= count($condiciones) ?></span></h2>
  <p class="ayuda">Salen en la página «Condiciones» de las propuestas. Cada propuesta copia esta lista al crearse y luego se puede cambiar sin tocar la plantilla.</p>
  <?php if (!$condiciones): ?><p class="vacio">Sin cláusulas todavía.</p><?php endif; ?>
  <ol class="lista clausulas">
    <?php foreach ($condiciones as $i => $c): ?>
      <li class="lista__fila">
        <span class="tarea__num"><?= $i + 1 ?></span>
        <details class="editable">
          <summary><span class="clausula__texto"><?= e($c['texto']) ?></span><span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span></summary>
          <form method="post" action="<?= e(url('/condiciones/' . $c['id'])) ?>" class="formulario">
            <?= campo_csrf() ?>
            <div class="campo"><label for="cl<?= (int) $c['id'] ?>">Texto</label><textarea id="cl<?= (int) $c['id'] ?>" name="texto" rows="4" required><?= e($c['texto']) ?></textarea></div>
            <div class="acciones">
              <button class="boton boton--principal" type="submit">Guardar</button>
            </div>
          </form>
          <div class="acciones"><?= boton_accion('/condiciones/' . $c['id'] . '/borrar', 'Borrar cláusula', 'papelera', '¿Borrar esta cláusula?', 'boton boton--peligro') ?></div>
        </details>
        <?= botones_mover('/condiciones/' . $c['id'] . '/mover', 'cláusula ' . ($i + 1), $i === 0, $i === count($condiciones) - 1) ?>
      </li>
    <?php endforeach; ?>
  </ol>
  <form method="post" action="<?= e(url('/plantillas/' . $p['id'] . '/condiciones')) ?>" class="formulario">
    <?= campo_csrf() ?>
    <div class="campo"><label for="nueva-cl">Cláusula nueva</label><textarea id="nueva-cl" name="texto" rows="3" required placeholder="Por ejemplo: El presupuesto incluye dos rondas de revisiones. Las siguientes se presupuestan aparte."></textarea></div>
    <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Añadir cláusula</span></button></div>
  </form>
</section>

<section class="tarjeta">
  <h2>Más</h2>
  <div class="acciones">
    <?= boton_accion('/plantillas/' . $p['id'] . '/duplicar', 'Duplicar plantilla', 'copiar', '', 'boton boton--borde') ?>
    <?= boton_accion('/plantillas/' . $p['id'] . '/borrar', $p['archivada'] ? 'Recuperar' : 'Borrar plantilla', 'papelera', $p['archivada'] ? '' : '¿Borrar la plantilla? Si algún documento la usa, se archivará en su lugar.', 'boton boton--peligro') ?>
  </div>
</section>
