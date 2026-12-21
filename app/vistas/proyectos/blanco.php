<p class="miga"><a href="<?= e(url('/proyectos/nuevo')) ?>"><?= icono('izquierda') ?>Nuevo proyecto</a></p>
<header class="cabecera">
  <div>
    <h1>Proyecto en blanco</h1>
    <p class="subtitulo">Solo los datos. Al guardar pasas a la biblioteca para añadirle tareas.</p>
  </div>
</header>

<form method="post" action="<?= e(url('/proyectos/blanco')) ?>" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <div class="rejilla">
    <?= campo('nombre', 'Nombre del proyecto', '', $errores, 'text', 'required maxlength="190" autofocus') ?>
    <div class="campo"><label for="pb-c">Cliente</label>
      <select id="pb-c" name="cliente_id"><?= opciones($clientes, $cliente) ?></select>
    </div>
    <div class="campo"><label for="pb-t">Tipo</label>
      <select id="pb-t" name="tipo_proyecto_id" required><?= opciones(['' => 'Elige el tipo'] + $tipos, valor_anterior('tipo_proyecto_id', '')) ?></select>
      <?php if (isset($errores['tipo_proyecto_id'])): ?><small class="error"><?= e($errores['tipo_proyecto_id']) ?></small><?php endif; ?>
    </div>
    <?= campo('fecha_inicio', 'Fecha de inicio', date('Y-m-d'), $errores, 'date') ?>
    <?= campo('fecha_entrega', 'Fecha de entrega', '', $errores, 'date') ?>
  </div>
  <div class="acciones"><button class="boton boton--principal" type="submit">Crear y elegir tareas</button></div>
</form>
