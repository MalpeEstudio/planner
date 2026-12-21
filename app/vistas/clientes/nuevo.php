<p class="miga"><a href="<?= e(url('/clientes')) ?>"><?= icono('izquierda') ?>Contactos</a></p>
<header class="cabecera">
  <h1>Nuevo contacto</h1>
  <a class="boton boton--borde" href="<?= e(url('/clientes/importar')) ?>"><?= icono('documento') ?><span>Importar CSV</span></a>
</header>

<form method="post" action="<?= e(url('/clientes')) ?>" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <h2>Datos</h2>
  <?php $c = []; require __DIR__ . '/_datos.php'; ?>
  <h2>Persona de contacto <small class="ayuda">(opcional; luego puedes añadir más)</small></h2>
  <div class="rejilla">
    <?= campo('contacto_nombre', 'Nombre', '', $errores, 'text', 'maxlength="190"') ?>
    <?= campo('contacto_cargo', 'Cargo', '', $errores, 'text', 'maxlength="120"') ?>
    <?= campo('contacto_telefono', 'Teléfono', '', $errores, 'tel', 'maxlength="40"') ?>
    <?= campo('contacto_correo', 'Correo', '', $errores, 'email', 'maxlength="190"') ?>
  </div>
  <?= campo('notas', 'Notas', '', $errores, 'textarea', 'rows="3"') ?>
  <div class="acciones"><button class="boton boton--principal" type="submit">Crear contacto</button></div>
</form>
