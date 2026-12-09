<p class="miga"><a href="<?= e(url('/clientes')) ?>"><?= icono('izquierda') ?>Clientes</a></p>
<header class="cabecera"><h1>Nuevo cliente</h1></header>

<form method="post" action="<?= e(url('/clientes')) ?>" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <h2>Datos</h2>
  <div class="rejilla">
    <?= campo('nombre_comercial', 'Nombre comercial', '', $errores, 'text', 'required maxlength="190" autofocus') ?>
    <?= campo('razon_social', 'Razón social', '', $errores, 'text', 'maxlength="190"') ?>
    <?= campo('nif', 'NIF/CIF', '', $errores, 'text', 'maxlength="30" autocapitalize="characters"') ?>
    <?= campo('web', 'Web', '', $errores, 'text', 'maxlength="190" inputmode="url"') ?>
  </div>
  <?= campo('direccion', 'Dirección fiscal', '', $errores, 'textarea', 'rows="2"') ?>
  <div class="campo"><span>Cliente</span>
    <div class="segmentos">
      <label><input type="radio" name="recurrente" value="0"<?= valor_anterior('recurrente', '0') === '0' ? ' checked' : '' ?>><span>Nuevo</span></label>
      <label><input type="radio" name="recurrente" value="1"<?= valor_anterior('recurrente', '0') === '1' ? ' checked' : '' ?>><span>Recurrente</span></label>
    </div>
  </div>
  <h2>Persona de contacto <small class="ayuda">(opcional; luego puedes añadir más)</small></h2>
  <div class="rejilla">
    <?= campo('contacto_nombre', 'Nombre', '', $errores, 'text', 'maxlength="190"') ?>
    <?= campo('contacto_cargo', 'Cargo', '', $errores, 'text', 'maxlength="120"') ?>
    <?= campo('contacto_telefono', 'Teléfono', '', $errores, 'tel', 'maxlength="40"') ?>
    <?= campo('contacto_correo', 'Correo', '', $errores, 'email', 'maxlength="190"') ?>
  </div>
  <?= campo('notas', 'Notas', '', $errores, 'textarea', 'rows="3"') ?>
  <div class="acciones"><button class="boton boton--principal" type="submit">Crear cliente</button></div>
</form>
