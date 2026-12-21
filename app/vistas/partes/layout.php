<?php
$seccion ??= '';
$menu = menu_principal();
$aqui = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$rutaAqui = (string) (parse_url($aqui, PHP_URL_PATH) ?? '/');
$base = rtrim((string) config('ruta_base', ''), '/');
if ($base !== '' && str_starts_with($rutaAqui, $base)) {
    $rutaAqui = substr($rutaAqui, strlen($base)) ?: '/';
}
$seccionMenu = seccion_menu($seccion, $rutaAqui);
try {
    $arbol = usuaria_actual() ? arbol_proyectos() : [];
} catch (Throwable) {
    $arbol = []; // p. ej. con la base de datos sin actualizar
}
$proyectoAqui = preg_match('#^/proyectos/(\d+)#', $rutaAqui, $m) ? (int) $m[1] : (int) ($proyectoActual ?? 0);
$tipoAqui = $rutaAqui === '/proyectos' ? (int) ($_GET['tipo'] ?? 0) : 0;
$enlaceMenu = static function (array $item) use ($seccionMenu, $tipoAqui): string {
    [$clave, $ruta, $texto, $ico] = $item;
    $activo = $seccionMenu === $clave && !($clave === 'proyectos' && $tipoAqui);
    return '<a href="' . e(url($ruta)) . '" class="lateral__enlace' . ($activo ? ' activo' : '') . '"' . ($activo ? ' aria-current="page"' : '') . '>'
        . icono($ico) . '<span>' . e($texto) . '</span></a>';
};
// Con los mensajes breves apagados solo se muestran los de error.
try {
    $enCurso = usuaria_actual() ? tarea_en_curso() : null;
} catch (Throwable) {
    $enCurso = null; // p. ej. con la base de datos sin actualizar
}
$todos = tomar_avisos();
$celebrar = ajuste_bool('confeti') && in_array('celebrar', array_column($todos, 'tipo'), true);
$avisos = array_filter($todos, fn ($a) => ajuste_bool('mensajes_breves') || $a['tipo'] === 'error');
// «celebrar» se muestra como un mensaje de éxito; el confeti es aparte y depende de su propio ajuste.
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow, noarchive">
<meta name="theme-color" content="#F6F5F2">
<meta name="csrf" content="<?= e(token_csrf()) ?>">
<title><?= e($titulo ?? '') ?> · Planner</title>
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(url('/icono/32')) ?>?v=<?= version_icono() ?>">
<link rel="apple-touch-icon" href="<?= e(url('/icono/180')) ?>?v=<?= version_icono() ?>">
<link rel="manifest" href="<?= e(url('/manifest.webmanifest')) ?>">
<meta name="apple-mobile-web-app-title" content="Planner">
<link rel="stylesheet" href="<?= e(url('/assets/app.css')) ?>?v=<?= VERSION_APP ?>">
<?php if (!empty($cssFuentes)): ?><link rel="stylesheet" href="<?= e(url('/fuentes.css')) ?>"><?php endif; ?>
<script src="<?= e(url('/assets/app.js')) ?>?v=<?= VERSION_APP ?>" defer></script>
</head>
<body<?= $celebrar ? ' data-celebrar="1"' : '' ?>>
<a class="saltar" href="#contenido">Saltar al contenido</a>
<div class="marco">
  <nav class="lateral" aria-label="Principal">
    <div class="marca">Planner</div>
    <?php foreach ($menu as $grupo => $items): ?>
      <?php if ($grupo === ''): ?>
        <?php foreach ($items as $item): ?><?= $enlaceMenu($item) ?><?php endforeach; ?>
      <?php else: ?>
        <details class="lateral__grupo" data-grupo-menu="<?= e($grupo) ?>" open>
          <summary class="lateral__titulo"><span><?= e($grupo) ?></span><?= icono('abajo', 'icono icono--mini') ?></summary>
          <?php foreach ($items as $item): ?><?= $enlaceMenu($item) ?><?php endforeach; ?>
          <?php if ($grupo === 'Proyectos'): ?>
            <?php foreach ($arbol as $tipo): if (!$tipo['proyectos'] && $tipo['clave'] === 'propio') { continue; }
              $abierto = $tipoAqui === $tipo['id'] || in_array($proyectoAqui, array_column($tipo['proyectos'], 'id'), true); ?>
              <details class="arbol" data-grupo-menu="tipo-<?= (int) $tipo['id'] ?>"<?= $abierto ? ' open data-forzar' : '' ?>>
                <summary class="arbol__tipo<?= $tipoAqui === $tipo['id'] ? ' activo' : '' ?>">
                  <?= icono('derecha', 'icono icono--mini arbol__flecha') ?>
                  <a href="<?= e(url('/proyectos?tipo=' . $tipo['id'])) ?>"<?= $tipoAqui === $tipo['id'] ? ' aria-current="page"' : '' ?>><?= e($tipo['nombre']) ?></a>
                  <span class="arbol__cuenta" title="Proyectos activos"><?= count($tipo['proyectos']) ?></span>
                </summary>
                <?php if (!$tipo['proyectos']): ?><span class="arbol__vacio">Sin proyectos activos</span><?php endif; ?>
                <?php foreach ($tipo['proyectos'] as $pr): ?>
                  <a class="arbol__proyecto<?= $proyectoAqui === $pr['id'] ? ' activo' : '' ?>" href="<?= e(url('/proyectos/' . $pr['id'])) ?>"<?= $proyectoAqui === $pr['id'] ? ' aria-current="page"' : '' ?>>
                    <span><?= e($pr['nombre']) ?></span><?php if ($pr['pendientes']): ?><span class="arbol__cuenta" title="Tareas por hacer"><?= $pr['pendientes'] ?></span><?php endif; ?>
                  </a>
                <?php endforeach; ?>
              </details>
            <?php endforeach; ?>
          <?php endif; ?>
        </details>
      <?php endif; ?>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('/salir')) ?>" class="lateral__salir">
      <?= campo_csrf() ?>
      <button type="submit" class="lateral__enlace"><?= icono('salir') ?><span>Salir</span></button>
    </form>
  </nav>

  <main id="contenido" class="contenido<?= !empty($ancho) ? ' contenido--ancho' : '' ?>">
    <?php if ($enCurso): $seg = segundos_reales((int) $enCurso['id']); ?>
    <div class="barra-curso" role="region" aria-label="Tarea en curso">
      <a class="barra-curso__tarea" href="<?= e(url('/tareas/' . $enCurso['id'])) ?>">
        <span class="barra-curso__punto" aria-hidden="true"></span>
        <span class="barra-curso__nombre"><?= e($enCurso['nombre']) ?></span>
        <span class="barra-curso__proyecto"><?= e(($enCurso['cliente_nombre'] ? $enCurso['cliente_nombre'] . ' · ' : '') . $enCurso['proyecto_nombre']) ?></span>
      </a>
      <span class="barra-curso__reloj"><span data-cronometro="<?= $seg ?>"><?= e(reloj($seg)) ?></span><?= (int) $enCurso['minutos_estimados'] ? ' <span class="barra-curso__de">de ' . e(formato_horas((int) $enCurso['minutos_estimados'])) . '</span>' : '' ?></span>
      <?= boton_accion('/tareas/' . $enCurso['id'] . '/estado', 'Pausar', 'pausa', '', 'boton boton--suave boton--mini', ['estado' => 'por_hacer', 'volver' => $aqui]) ?>
      <?= boton_accion('/tareas/' . $enCurso['id'] . '/estado', 'Finalizar', 'check', '', 'boton boton--principal boton--mini', ['estado' => 'hecha', 'volver' => $aqui]) ?>
    </div>
    <?php endif; ?>
    <?= $contenido ?>
  </main>
</div>

<nav class="barra-movil" aria-label="Acciones rápidas">
  <a class="barra-movil__boton" href="<?= e(url('/llamadas/nueva')) ?>">
    <?= icono('telefono') ?><span>Llamada</span>
  </a>
  <a class="barra-movil__boton" href="<?= e(url('/tareas/nueva')) ?>">
    <?= icono('tarea') ?><span>Tarea</span>
  </a>
  <button type="button" class="barra-movil__boton" data-abrir="hoja-mas" aria-haspopup="dialog">
    <?= icono('puntos') ?><span>Más</span>
  </button>
</nav>

<div class="hoja" id="hoja-mas" role="dialog" aria-modal="true" aria-labelledby="hoja-mas-titulo" hidden>
  <div class="hoja__fondo" data-cerrar></div>
  <section class="hoja__panel">
    <div class="hoja__asa" aria-hidden="true"></div>
    <h2 id="hoja-mas-titulo">Más</h2>
    <?php foreach ($menu as $grupo => $items): ?>
      <?php if ($grupo !== ''): ?><p class="hoja__grupo"><?= e($grupo) ?></p><?php endif; ?>
      <?php foreach ($items as [$clave, $ruta, $texto, $ico]): ?>
        <a class="hoja__opcion<?= $clave === 'gantt' ? ' hoja__opcion--escritorio' : '' ?>" href="<?= e(url($ruta)) ?>"><?= icono($ico) ?><span><?= e($texto) ?></span></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('/salir')) ?>">
      <?= campo_csrf() ?>
      <button type="submit" class="hoja__opcion"><?= icono('salir') ?><span>Salir</span></button>
    </form>
    <button type="button" class="boton boton--suave boton--ancho" data-cerrar>Cerrar</button>
  </section>
</div>

<div class="panel" id="panel-lateral" hidden>
  <div class="panel__fondo" data-panel-cerrar></div>
  <aside class="panel__caja" role="dialog" aria-modal="true" aria-label="Vista rápida" tabindex="-1">
    <button type="button" class="boton-icono panel__cerrar" data-panel-cerrar aria-label="Cerrar" title="Cerrar (Esc)"><?= icono('cerrar') ?></button>
    <div class="panel__contenido" aria-live="polite"></div>
  </aside>
</div>

<div class="mensajes" aria-live="polite">
  <?php foreach ($avisos as $a): ?>
    <div class="mensaje mensaje--<?= e($a['tipo']) ?>" role="status"><?= e($a['texto']) ?></div>
  <?php endforeach; ?>
</div>
</body>
</html>
