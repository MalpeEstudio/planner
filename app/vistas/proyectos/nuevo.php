<p class="miga"><a href="<?= e(url('/proyectos')) ?>"><?= icono('izquierda') ?>Proyectos</a></p>
<header class="cabecera">
  <div>
    <h1>Nuevo proyecto</h1>
    <p class="subtitulo">Paso 1 de 2: datos y servicios. En el paso 2 eliges qué incluye cada servicio.</p>
    <?php if ($origen): ?><p class="aviso-fijo">Desde el <?= e($origen['etiqueta']) ?>: cliente, servicios e importes ya vienen puestos. Revísalos.</p><?php endif; ?>
  </div>
</header>

<form method="post" action="<?= e(url('/proyectos/nuevo')) ?>" class="formulario">
  <?= campo_csrf() ?>
  <?php if ($origen): ?><input type="hidden" name="origen_tipo" value="<?= e($origen['tipo']) ?>"><input type="hidden" name="origen_id" value="<?= (int) $origen['id'] ?>"><?php endif; ?>
  <section class="tarjeta formulario">
    <h2>Datos</h2>
    <div class="rejilla">
      <?= campo('nombre', 'Nombre del proyecto', $origen['nombre'] ?? '', $errores, 'text', 'required maxlength="190" autofocus') ?>
      <div class="campo"><label for="np-c">Cliente</label>
        <select id="np-c" name="cliente_id"><?= opciones($clientes, valor_anterior('cliente_id', $cliente)) ?></select>
        <small class="ayuda"><a href="<?= e(url('/clientes/nuevo')) ?>">¿Cliente nuevo? Créalo antes.</a></small>
      </div>
      <?= campo('fecha_inicio', 'Fecha de inicio', date('Y-m-d'), $errores, 'date') ?>
      <?= campo('fecha_entrega', 'Fecha de entrega', '', $errores, 'date') ?>
      <div class="campo"><label for="np-e">Estado</label>
        <select id="np-e" name="estado"><?= opciones(array_map(fn ($e) => $e['nombre'], array_filter(ESTADOS_PROYECTO, fn ($k) => $k !== 'terminado', ARRAY_FILTER_USE_KEY)), valor_anterior('estado', 'por_empezar')) ?></select>
      </div>
    </div>
  </section>

  <section class="tarjeta">
    <h2>Servicios</h2>
    <?php if (!empty($errores['servicios'])): ?><p class="error"><?= e($errores['servicios']) ?></p><?php endif; ?>
    <?php $marcados = array_map('intval', (array) valor_anterior('servicios', $origen['servicios'] ?? [])); ?>
    <div class="grupos-servicios">
      <?php foreach ($servicios as $tipo => $lista): ?>
        <fieldset class="grupo-servicios">
          <legend><?= e($tipo) ?></legend>
          <?php foreach ($lista as $id => $nombre): ?>
            <label class="interruptor"><input type="checkbox" name="servicios[]" value="<?= (int) $id ?>"<?= in_array((int) $id, $marcados, true) ? ' checked' : '' ?>><span><?= e($nombre) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
      <?php endforeach; ?>
    </div>
  </section>
  <div class="acciones acciones--fijas"><button class="boton boton--principal" type="submit">Siguiente: qué incluye</button></div>
</form>
