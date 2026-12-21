<?php
// Campos del contacto, en «Nuevo contacto» y en la pestaña Datos de la ficha. $c: contacto o [] si es nuevo.
$v = fn (string $k, string $def = '') => (string) ($c[$k] ?? $def);
$tipo = (string) valor_anterior('tipo_contacto', $v('tipo_contacto', 'cliente'));
$persona = (string) valor_anterior('persona', $v('persona', '0'));
$recurrente = (string) valor_anterior('recurrente', $v('recurrente', '0'));
?>
<div class="rejilla">
  <div class="campo"><span>Tipo</span>
    <div class="segmentos">
      <?php foreach (TIPOS_CONTACTO as $clave => $texto): ?>
        <label><input type="radio" name="tipo_contacto" value="<?= e($clave) ?>"<?= $tipo === $clave ? ' checked' : '' ?>><span><?= e($texto) ?></span></label>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="campo"><span>Es</span>
    <div class="segmentos">
      <label><input type="radio" name="persona" value="0"<?= $persona !== '1' ? ' checked' : '' ?>><span>Empresa</span></label>
      <label><input type="radio" name="persona" value="1"<?= $persona === '1' ? ' checked' : '' ?>><span>Persona</span></label>
    </div>
  </div>
  <div class="campo"><span>Cliente</span>
    <div class="segmentos">
      <label><input type="radio" name="recurrente" value="0"<?= $recurrente !== '1' ? ' checked' : '' ?>><span>Nuevo</span></label>
      <label><input type="radio" name="recurrente" value="1"<?= $recurrente === '1' ? ' checked' : '' ?>><span>Recurrente</span></label>
    </div>
  </div>
</div>
<div class="rejilla">
  <?= campo('nombre_comercial', 'Nombre', $v('nombre_comercial'), $errores, 'text', 'required maxlength="190"' . ($c ? '' : ' autofocus')) ?>
  <?= campo('razon_social', 'Razón social', $v('razon_social'), $errores, 'text', 'maxlength="190"') ?>
  <?= campo('nif', 'NIF/CIF', $v('nif'), $errores, 'text', 'maxlength="30" autocapitalize="characters"') ?>
  <?= campo('correo', 'Email', $v('correo'), $errores, 'email', 'maxlength="190"') ?>
  <?= campo('telefono', 'Teléfono', $v('telefono'), $errores, 'tel', 'maxlength="40"') ?>
  <?= campo('movil', 'Móvil', $v('movil'), $errores, 'tel', 'maxlength="40"', 'Para WhatsApp') ?>
  <?= campo('web', 'Web', $v('web'), $errores, 'text', 'maxlength="190" inputmode="url"') ?>
  <?= campo('etiquetas', 'Etiquetas', $v('etiquetas'), $errores, 'text', 'maxlength="500" list="etiquetas-contacto"', 'Separadas por comas') ?>
</div>
<datalist id="etiquetas-contacto"><?php foreach ($etiquetas ?? [] as $t): ?><option value="<?= e($t) ?>"><?php endforeach; ?></datalist>
<h3>Dirección</h3>
<?= campo('direccion', 'Calle', $v('direccion'), $errores, 'textarea', 'rows="2"') ?>
<div class="rejilla">
  <?= campo('codigo_postal', 'Código postal', $v('codigo_postal'), $errores, 'text', 'maxlength="20" inputmode="numeric"') ?>
  <?= campo('poblacion', 'Población', $v('poblacion'), $errores, 'text', 'maxlength="120"') ?>
  <?= campo('provincia', 'Provincia', $v('provincia'), $errores, 'text', 'maxlength="120"') ?>
  <?= campo('pais', 'País', $v('pais', $c ? '' : 'España'), $errores, 'text', 'maxlength="120"') ?>
</div>
