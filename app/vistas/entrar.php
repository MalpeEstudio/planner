<h1>Entrar</h1>
<?php if (!empty($errores['general'])): ?><p class="error" role="alert"><?= e($errores['general']) ?></p><?php endif; ?>
<form method="post" action="<?= e(url('/entrar')) ?>" class="formulario">
  <?= campo_csrf() ?>
  <label class="campo">
    <span>Usuario</span>
    <input name="usuario" autocomplete="username" autocapitalize="none" required value="<?= e(valor_anterior('usuario')) ?>" autofocus>
  </label>
  <label class="campo">
    <span>Contraseña</span>
    <input type="password" name="clave" autocomplete="current-password" required>
  </label>
  <button class="boton boton--principal boton--ancho" type="submit">Entrar</button>
</form>
