<?php
$seccion ??= '';
$navegacion = [
    ['hoy', '/', 'Hoy', 'casa'],
    ['servicios', '/servicios', 'Servicios', 'capas'],
    ['perfil', '/perfil', 'Perfil de empresa', 'edificio'],
    ['tipos', '/tipos-tarea', 'Tipos de tarea', 'etiqueta'],
    ['ajustes', '/ajustes', 'Ajustes', 'ajustes'],
];
// Con los mensajes breves apagados solo se muestran los de error.
$avisos = array_filter(tomar_avisos(), fn ($a) => ajuste_bool('mensajes_breves') || $a['tipo'] === 'error');
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow, noarchive">
<meta name="theme-color" content="#F6F5F2">
<title><?= e($titulo ?? '') ?> · Planner</title>
<link rel="stylesheet" href="<?= e(url('/assets/app.css')) ?>?v=<?= VERSION_APP ?>">
<script src="<?= e(url('/assets/app.js')) ?>?v=<?= VERSION_APP ?>" defer></script>
</head>
<body data-confeti="<?= ajuste_bool('confeti') ? '1' : '0' ?>">
<a class="saltar" href="#contenido">Saltar al contenido</a>
<div class="marco">
  <nav class="lateral" aria-label="Principal">
    <div class="marca">Planner</div>
    <?php foreach ($navegacion as [$clave, $ruta, $texto, $ico]): ?>
      <a href="<?= e(url($ruta)) ?>" class="lateral__enlace<?= $seccion === $clave ? ' activo' : '' ?>"<?= $seccion === $clave ? ' aria-current="page"' : '' ?>><?= icono($ico) ?><span><?= e($texto) ?></span></a>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('/salir')) ?>" class="lateral__salir">
      <?= campo_csrf() ?>
      <button type="submit" class="lateral__enlace"><?= icono('salir') ?><span>Salir</span></button>
    </form>
  </nav>

  <main id="contenido" class="contenido">
    <?= $contenido ?>
  </main>
</div>

<nav class="barra-movil" aria-label="Acciones rápidas">
  <button type="button" class="barra-movil__boton" data-proximamente="Las llamadas llegan con la fase 2 (proyectos y tareas).">
    <?= icono('telefono') ?><span>Llamada</span>
  </button>
  <button type="button" class="barra-movil__boton" data-proximamente="Las tareas llegan con la fase 2 (proyectos y tareas).">
    <?= icono('tarea') ?><span>Tarea</span>
  </button>
  <button type="button" class="barra-movil__boton" data-abrir="hoja-mas" aria-haspopup="dialog">
    <?= icono('puntos') ?><span>Más</span>
  </button>
</nav>

<div class="hoja" id="hoja-mas" role="dialog" aria-modal="true" aria-labelledby="hoja-mas-titulo" hidden>
  <div class="hoja__fondo" data-cerrar></div>
  <section class="hoja__panel">
    <div class="hoja__asa" aria-hidden="true"></div>
    <h2 id="hoja-mas-titulo">Más</h2>
    <?php foreach ($navegacion as [$clave, $ruta, $texto, $ico]): ?>
      <a class="hoja__opcion" href="<?= e(url($ruta)) ?>"><?= icono($ico) ?><span><?= e($texto) ?></span></a>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('/salir')) ?>">
      <?= campo_csrf() ?>
      <button type="submit" class="hoja__opcion"><?= icono('salir') ?><span>Salir</span></button>
    </form>
    <button type="button" class="boton boton--suave boton--ancho" data-cerrar>Cerrar</button>
  </section>
</div>

<div class="mensajes" aria-live="polite">
  <?php foreach ($avisos as $a): ?>
    <div class="mensaje mensaje--<?= e($a['tipo']) ?>" role="status"><?= e($a['texto']) ?></div>
  <?php endforeach; ?>
</div>
</body>
</html>
