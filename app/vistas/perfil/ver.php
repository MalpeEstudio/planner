<header class="cabecera">
  <div>
    <h1>Perfil de empresa</h1>
    <p class="subtitulo">De aquí salen los datos de presupuestos y propuestas.</p>
  </div>
</header>

<form method="post" action="<?= e(url('/perfil')) ?>" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <h2>Datos para los documentos</h2>
  <div class="rejilla">
    <?= campo('nombre_comercial', 'Nombre comercial', $p['nombre_comercial'], $errores, 'text', 'maxlength="190"') ?>
    <?= campo('razon_social', 'Razón social', $p['razon_social'], $errores, 'text', 'maxlength="190"') ?>
    <?= campo('nif', 'NIF/CIF', $p['nif'], $errores, 'text', 'maxlength="30" autocapitalize="characters"') ?>
    <?= campo('telefono', 'Teléfono', $p['telefono'], $errores, 'tel', 'maxlength="40"') ?>
    <?= campo('correo', 'Correo', $p['correo'], $errores, 'email', 'maxlength="190"') ?>
    <?= campo('web', 'Web', $p['web'], $errores, 'text', 'maxlength="190" inputmode="url"') ?>
  </div>
  <?= campo('direccion', 'Dirección fiscal', $p['direccion'], $errores, 'textarea', 'rows="3"') ?>

  <h2>Valores por defecto</h2>
  <div class="rejilla">
    <?= campo('precio_hora', 'Precio por hora (€)', str_replace('.', ',', rtrim(rtrim((string) $p['precio_hora'], '0'), '.')), $errores, 'text', 'inputmode="decimal"', 'Para la calculadora de los presupuestos.') ?>
    <?= campo('validez_dias', 'Validez del presupuesto (días)', $p['validez_dias'], $errores, 'number', 'min="1" max="365"') ?>
    <?= campo('pago_inicial_pct', 'Primer pago (%)', $p['pago_inicial_pct'], $errores, 'number', 'min="0" max="100"', 'Por defecto 40: 40 % al aceptar y 60 % al terminar.') ?>
    <?= campo('pago_inicial_material_pct', 'Primer pago si hay material (%)', $p['pago_inicial_material_pct'], $errores, 'number', 'min="0" max="100"', 'Por defecto 60, cuando hay que comprar material.') ?>
  </div>
  <p class="ayuda">Los importes son siempre sin IVA. El IVA no se guarda ni se muestra.</p>
  <div class="acciones"><button class="boton boton--principal" type="submit">Guardar perfil</button></div>
</form>

<section class="tarjeta" id="logos">
  <h2>Logos</h2>
  <p class="ayuda">Dos versiones. Cada plantilla de documento elegirá cuál usa. PNG, JPG o WebP de hasta 5 MB.</p>
  <div class="logos">
    <?php foreach ([1, 2] as $n): $campoLogo = 'logo' . $n; ?>
      <div class="logo">
        <h3>Versión <?= $n ?></h3>
        <div class="logo__vista">
          <?php if ($p[$campoLogo]): ?>
            <img src="<?= e(url('/archivos/logo/' . $n)) ?>?v=<?= e(substr(md5((string) $p[$campoLogo]), 0, 8)) ?>" alt="Logo versión <?= $n ?>">
          <?php else: ?>
            <span class="ayuda">Sin logo</span>
          <?php endif; ?>
        </div>
        <form method="post" action="<?= e(url('/perfil/logo/' . $n)) ?>" enctype="multipart/form-data" class="logo__subir">
          <?= campo_csrf() ?>
          <label class="campo">
            <span class="sr">Archivo del logo versión <?= $n ?></span>
            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required>
          </label>
          <button class="boton boton--borde" type="submit"><?= $p[$campoLogo] ? 'Cambiar' : 'Subir' ?></button>
        </form>
        <?php if ($p[$campoLogo]): ?>
          <?= boton_accion('/perfil/logo/' . $n . '/borrar', 'Quitar logo', 'papelera', "¿Quitar el logo versión $n?", 'boton boton--texto') ?>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="tarjeta" id="cuentas">
  <h2>Cuentas bancarias</h2>
  <p class="ayuda">Cada presupuesto o plantilla elegirá cuál mostrar. Aquí solo se ve el principio y el final del IBAN; el número completo sale en el documento.</p>
  <?php if (!$cuentas): ?>
    <p class="vacio">Aún no hay cuentas.</p>
  <?php endif; ?>
  <ul class="lista">
    <?php foreach ($cuentas as $i => $c): ?>
      <li class="lista__fila">
        <details class="editable">
          <summary>
            <span class="lista__titulo"><?= e($c['alias']) ?></span>
            <span class="lista__meta"><?= e(iban_oculto($c['iban'])) ?></span>
            <span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span>
          </summary>
          <form method="post" action="<?= e(url('/perfil/cuentas/' . $c['id'])) ?>" class="formulario formulario--linea">
            <?= campo_csrf() ?>
            <?= campo('alias', 'Alias', $c['alias'], [], 'text', 'required maxlength="80"') ?>
            <?= campo('iban', 'IBAN nuevo', '', [], 'text', 'autocomplete="off" placeholder="Vacío para no cambiarlo"') ?>
            <div class="acciones">
              <button class="boton boton--principal" type="submit">Guardar</button>
            </div>
          </form>
          <div class="acciones">
            <?= boton_accion('/perfil/cuentas/' . $c['id'] . '/borrar', 'Borrar cuenta', 'papelera', '¿Borrar la cuenta «' . $c['alias'] . '»?', 'boton boton--peligro') ?>
          </div>
        </details>
        <?= botones_mover('/perfil/cuentas/' . $c['id'] . '/mover', $c['alias'], $i === 0, $i === count($cuentas) - 1) ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <form method="post" action="<?= e(url('/perfil/cuentas')) ?>" class="formulario formulario--linea">
    <?= campo_csrf() ?>
    <?= campo('alias', 'Alias', '', [], 'text', 'required maxlength="80" placeholder="Por ejemplo, Cuenta principal"') ?>
    <?= campo('iban', 'IBAN', '', [], 'text', 'required autocomplete="off" placeholder="ES00 0000 0000 0000 0000 0000"') ?>
    <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Añadir cuenta</span></button></div>
  </form>
</section>
