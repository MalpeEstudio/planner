<p class="miga"><a href="<?= e(url('/proyectos/nuevo')) ?>"><?= icono('izquierda') ?>Volver al paso 1</a></p>
<header class="cabecera">
  <div>
    <h1><?= e($datos['nombre']) ?></h1>
    <p class="subtitulo">Paso 2 de 2: qué incluye. Desmarca lo que no entre. Si cambias páginas, fotos o duración, pulsa «Recalcular horas».</p>
  </div>
</header>

<form method="post" action="<?= e(url('/proyectos')) ?>" class="formulario">
  <?= campo_csrf() ?>
  <input type="hidden" name="paso" value="2">
  <?php foreach (['nombre', 'cliente_id', 'fecha_inicio', 'fecha_entrega', 'estado'] as $k): ?>
    <input type="hidden" name="<?= $k ?>" value="<?= e((string) $datos[$k]) ?>">
  <?php endforeach; ?>
  <?php if ($origen): ?><input type="hidden" name="origen_tipo" value="<?= e($origen['tipo']) ?>"><input type="hidden" name="origen_id" value="<?= (int) $origen['id'] ?>"><?php endif; ?>
  <?php foreach ($datos['servicios'] as $sid): ?><input type="hidden" name="servicios[]" value="<?= (int) $sid ?>"><?php endforeach; ?>

  <?php foreach ($bloques as $sid => $b): ?>
    <?php require __DIR__ . '/_bloque_servicio.php'; ?>
  <?php endforeach; ?>

  <?php require __DIR__ . '/_libres.php'; ?>

  <section class="tarjeta formulario">
    <h2>Tipo principal del proyecto</h2>
    <div class="campo"><label for="tp">Tipo</label><select id="tp" name="tipo_proyecto_id"><?= opciones($tipos, $tipoPrincipal) ?></select></div>
    <p>Total: <strong><?= e(formato_horas(array_sum(array_column($bloques, 'minutos')) + array_sum(array_map(fn ($d) => $d['crear'] ? (int) $d['minutos'] : 0, $libres)))) ?></strong></p>
  </section>

  <div class="acciones acciones--fijas">
    <button class="boton boton--borde" type="submit" formaction="<?= e(url('/proyectos/nuevo')) ?>">Recalcular horas</button>
    <button class="boton boton--principal" type="submit">Crear proyecto y tareas</button>
  </div>
</form>
