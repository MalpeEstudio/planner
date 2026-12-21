<?php
$extra = $cliente ? '&cliente=' . (int) $cliente : '';
?>
<p class="miga"><a href="<?= e(url('/proyectos')) ?>"><?= icono('izquierda') ?>Proyectos</a></p>
<header class="cabecera">
  <div>
    <h1>Nuevo proyecto</h1>
    <p class="subtitulo">Empieza eligiendo el tipo. Podrás combinar servicios de varios tipos en el mismo proyecto.</p>
  </div>
</header>

<div class="elegir-tipo">
  <?php foreach ($tipos as $id => $t): $lista = $servicios[$id] ?? [];
    $conTareas = array_filter($lista, fn ($s) => $s['n_tareas'] > 0); ?>
    <article class="tipo-tarjeta">
      <a class="tipo-tarjeta__cabeza" href="<?= e(url('/proyectos/nuevo?tipo=' . $id . $extra)) ?>">
        <?= icono_tipo_html($t, 'grande') ?>
        <span>
          <span class="tipo-tarjeta__nombre"><?= e($t['nombre']) ?></span>
          <span class="lista__meta"><?= count($lista) ?> servicio<?= count($lista) === 1 ? '' : 's' ?> · <?= array_sum(array_column($lista, 'n_tareas')) ?> tareas</span>
        </span>
      </a>
      <?php if ($lista): ?>
        <ul class="tipo-tarjeta__servicios">
          <?php foreach ($lista as $s): ?>
            <li>
              <span><?= e($s['nombre']) ?></span>
              <span class="lista__meta nowrap"><?= $s['n_tareas'] ? $s['n_tareas'] . ' tareas · ' . e(formato_horas($s['minutos'])) : 'Solo venta' ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="vacio">Sin servicios todavía.</p>
      <?php endif; ?>
      <a class="boton boton--borde tipo-tarjeta__boton" href="<?= e(url('/proyectos/nuevo?tipo=' . $id . $extra)) ?>">Elegir <?= e(mb_strtolower($t['nombre'])) ?></a>
    </article>
  <?php endforeach; ?>

  <article class="tipo-tarjeta tipo-tarjeta--blanco">
    <a class="tipo-tarjeta__cabeza" href="<?= e(url('/proyectos/nuevo?blanco=1' . $extra)) ?>">
      <span class="tipo-cuadro tipo-cuadro--grande tipo-cuadro--blanco" aria-hidden="true"><?= icono('mas') ?></span>
      <span>
        <span class="tipo-tarjeta__nombre">Proyecto en blanco</span>
        <span class="lista__meta">Sin servicios</span>
      </span>
    </a>
    <p class="ayuda">Se crea vacío. Después eliges tareas de la biblioteca (todas las de todas las plantillas, con su tiempo y su checklist) o escribes las tuyas.</p>
    <a class="boton boton--borde tipo-tarjeta__boton" href="<?= e(url('/proyectos/nuevo?blanco=1' . $extra)) ?>">Empezar en blanco</a>
  </article>
</div>
