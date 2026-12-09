<h1>Instalar</h1>
<?php if ($errorBd): ?>
  <p class="error" role="alert"><?= e($errorBd) ?></p>
<?php else: ?>
  <p class="ayuda">Crea la base de datos de la app y tu acceso. Solo se puede hacer una vez: después esta página deja de estar disponible.</p>
  <form method="post" action="<?= e(url('/instalar')) ?>" class="formulario">
    <?= campo_csrf() ?>
    <label class="campo">
      <span>Usuario</span>
      <input name="usuario" autocomplete="username" autocapitalize="none" required value="<?= e(valor_anterior('usuario')) ?>">
      <?php if (!empty($errores['usuario'])): ?><small class="error"><?= e($errores['usuario']) ?></small><?php endif; ?>
    </label>
    <label class="campo">
      <span>Contraseña</span>
      <input type="password" name="clave" autocomplete="new-password" required minlength="12">
      <small class="ayuda">Al menos 12 caracteres y tres de estos: minúsculas, mayúsculas, números y símbolos. Vale también una frase de 20 caracteres o más.</small>
      <?php if (!empty($errores['clave'])): ?><small class="error"><?= e($errores['clave']) ?></small><?php endif; ?>
    </label>
    <label class="campo">
      <span>Repite la contraseña</span>
      <input type="password" name="clave2" autocomplete="new-password" required>
      <?php if (!empty($errores['clave2'])): ?><small class="error"><?= e($errores['clave2']) ?></small><?php endif; ?>
    </label>
    <button class="boton boton--principal boton--ancho" type="submit">Instalar</button>
  </form>
<?php endif; ?>
