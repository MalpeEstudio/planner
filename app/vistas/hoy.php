<header class="cabecera">
  <div>
    <h1><?= e(fecha_larga($hoy)) ?></h1>
    <p class="subtitulo">
      <?php if ($tramos): ?>
        Jornada <?= e(implode(' y ', array_map(fn ($t) => hora($t['inicio']) . '–' . hora($t['fin']), $tramos))) ?> · <?= e(formato_horas($minutosHoy)) ?>
      <?php else: ?>
        Hoy no es día laborable según tu horario.
      <?php endif; ?>
      <?php if ($hechasHoy): ?> · <?= $hechasHoy ?> <?= $hechasHoy === 1 ? 'tarea hecha' : 'tareas hechas' ?> hoy<?php endif; ?>
    </p>
  </div>
  <div class="acciones">
    <a class="boton boton--borde" href="<?= e(url('/llamadas/nueva')) ?>"><?= icono('telefono') ?><span>Llamada</span></a>
    <a class="boton boton--principal" href="<?= e(url('/tareas/nueva')) ?>"><?= icono('mas') ?><span>Tarea</span></a>
  </div>
</header>

<?php if ($perfilVacio): ?>
<section class="tarjeta tarjeta--aviso">
  <h2>Primer paso: el perfil de empresa</h2>
  <p>Los presupuestos y propuestas tomarán de ahí el nombre, el NIF, los logos y las cuentas bancarias.</p>
  <p><a class="boton boton--principal" href="<?= e(url('/perfil')) ?>">Completar el perfil</a></p>
</section>
<?php endif; ?>

<?php
$bloques = [
    ['En curso', $enCurso, ''],
    ['Atrasadas', $atrasadas, 'tarjeta--atrasadas'],
    ['Para hoy', $deHoy, ''],
];
$vacio = !$enCurso && !$atrasadas && !$deHoy;
?>
<?php foreach ($bloques as [$titulo, $lista, $clase]): if (!$lista) continue; ?>
<section class="tarjeta <?= $clase ?>">
  <h2><?= e($titulo) ?> <span class="contador"><?= count($lista) ?></span></h2>
  <ul class="tareas-lista">
    <?php foreach ($lista as $t): ?>
      <?php $volver = '/'; $conProyecto = true; $mover = null; include __DIR__ . '/partes/tarea_fila.php'; ?>
    <?php endforeach; ?>
  </ul>
</section>
<?php endforeach; ?>

<?php if ($vacio): ?>
<section class="tarjeta">
  <h2>Nada con fecha para hoy</h2>
  <?php if ($hayProyectos): ?>
    <p>No tienes tareas atrasadas, en curso ni fechadas hoy. Revisa tus <a href="<?= e(url('/proyectos')) ?>">proyectos</a> para elegir qué hacer.</p>
  <?php else: ?>
    <p>Empieza dando de alta un <a href="<?= e(url('/clientes/nuevo')) ?>">cliente</a> y creando un <a href="<?= e(url('/proyectos/nuevo')) ?>">proyecto</a> a partir de sus servicios.</p>
  <?php endif; ?>
  <p class="ayuda">El plan del día por horas, el cronómetro y el calendario llegan en la fase 3.</p>
</section>
<?php endif; ?>

<?php if ($entregas): ?>
<section class="tarjeta">
  <h2>Entregas en los próximos 14 días</h2>
  <ul class="lista">
    <?php foreach ($entregas as $p): $tarde = $p['fecha_entrega'] < $hoyIso; ?>
      <li class="lista__fila">
        <a class="lista__crece" href="<?= e(url('/proyectos/' . $p['id'])) ?>">
          <span class="lista__titulo"><?= e(($p['cliente_nombre'] ? $p['cliente_nombre'] . ' · ' : '') . $p['nombre']) ?></span>
          <span class="lista__meta"><?= e(nombre_estado_proyecto($p['estado'])) ?></span>
        </a>
        <span class="<?= $tarde ? 'atrasada' : 'lista__meta' ?>"><?= $tarde ? 'Pasada: ' : '' ?><?= e(fecha($p['fecha_entrega'])) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
