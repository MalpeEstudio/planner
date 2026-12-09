<?php require __DIR__ . '/../documentos/_pestanas.php'; ?>
<header class="cabecera">
  <div>
    <h1>Plantillas de documento</h1>
    <p class="subtitulo">Logo, colores, fondo y tipografía de presupuestos y propuestas, con sus Términos y condiciones. Puedes tener tantas como quieras.</p>
  </div>
</header>

<section class="tarjeta">
  <?php if (!$plantillas): ?>
    <p class="vacio">Aún no hay ninguna plantilla. Sin plantilla, los documentos salen en blanco y negro con Helvetica.</p>
  <?php endif; ?>
  <ul class="lista">
    <?php foreach ($plantillas as $p): ?>
      <li class="lista__fila<?= $p['archivada'] ? ' inactivo' : '' ?>">
        <span class="muestras-color" aria-hidden="true">
          <?php foreach (['color_principal', 'color_secundario', 'color_texto', 'color_fondo'] as $c): ?><?= muestra_color($p[$c]) ?><?php endforeach; ?>
        </span>
        <a class="lista__crece" href="<?= e(url('/plantillas/' . $p['id'])) ?>">
          <span class="lista__titulo"><?= e($p['nombre']) ?><?= $p['archivada'] ? ' · archivada' : '' ?></span>
          <span class="lista__meta"><?= (int) $p['n_condiciones'] ?> cláusulas · <?= $p['logo'] ? 'logo versión ' . (int) $p['logo'] : 'sin logo' ?> · usada en <?= (int) $p['usos'] ?> documentos</span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
  <form method="post" action="<?= e(url('/plantillas')) ?>" class="formulario formulario--linea">
    <?= campo_csrf() ?>
    <?= campo('nombre', 'Nombre de la plantilla nueva', '', $errores, 'text', 'required maxlength="120" placeholder="Por ejemplo, Malpe verde"') ?>
    <div class="acciones"><button class="boton boton--principal" type="submit"><?= icono('mas') ?><span>Crear plantilla</span></button></div>
  </form>
</section>

<section class="tarjeta" id="tipografias">
  <h2>Tipografías</h2>
  <p class="ayuda">De serie hay Helvetica, Times, DejaVu Sans y DejaVu Serif. Puedes subir otras en formato <strong>.ttf</strong> (normal y, si la tienes, negrita). Comprueba que su licencia permite incrustarla en PDF.</p>
  <?php if ($fuentes): ?>
    <ul class="lista">
      <?php foreach ($fuentes as $f): ?>
        <li class="lista__fila">
          <span class="lista__crece"><span class="lista__titulo"><?= e($f['nombre']) ?></span><span class="lista__meta"><?= $f['negrita'] ? 'Normal y negrita' : 'Solo normal (la negrita se simula con la normal)' ?></span></span>
          <?= boton_accion('/fuentes/' . $f['id'] . '/borrar', 'Borrar «' . $f['nombre'] . '»', 'papelera', '¿Borrar la tipografía «' . $f['nombre'] . '»?', 'boton-icono boton-icono--peligro') ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <form method="post" action="<?= e(url('/fuentes')) ?>" enctype="multipart/form-data" class="formulario formulario--linea">
    <?= campo_csrf() ?>
    <?= campo('nombre', 'Nombre', '', [], 'text', 'required maxlength="80" placeholder="Por ejemplo, Montserrat"') ?>
    <div class="campo"><label for="f-normal">Archivo normal (.ttf)</label><input id="f-normal" type="file" name="normal" accept=".ttf,font/ttf" required></div>
    <div class="campo"><label for="f-negrita">Archivo negrita (.ttf, opcional)</label><input id="f-negrita" type="file" name="negrita" accept=".ttf,font/ttf"></div>
    <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Subir tipografía</span></button></div>
  </form>
</section>
