<?php $pestanaDoc ??= 'plantillas'; ?>
<nav class="pestanas" aria-label="Presupuestos y propuestas">
  <?php foreach (['presupuestos' => ['/presupuestos', 'Presupuestos'], 'propuestas' => ['/propuestas', 'Propuestas'], 'plantillas' => ['/plantillas', 'Plantillas']] as $k => [$ruta, $texto]): ?>
    <a class="pestana<?= $pestanaDoc === $k ? ' activa' : '' ?>" href="<?= e(url($ruta)) ?>"<?= $pestanaDoc === $k ? ' aria-current="page"' : '' ?>><?= e($texto) ?></a>
  <?php endforeach; ?>
</nav>
