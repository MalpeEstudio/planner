<?php
/** Biblioteca de formularios (fase 8). Variables: $formularios, $tipos. */
$camposFormulario = function (array $f, string $pre) use ($tipos): string {
    $html = '<div class="rejilla">'
        . '<div class="campo"><label for="' . $pre . '-n">Nombre</label><input id="' . $pre . '-n" name="nombre" required maxlength="190" value="' . e($f['nombre'] ?? '') . '" placeholder="Briefing de logotipo"></div>'
        . '<div class="campo"><label for="' . $pre . '-t">Se sugiere en</label><select id="' . $pre . '-t" name="tipo_proyecto_id">' . opciones($tipos, (string) ($f['tipo_proyecto_id'] ?? '')) . '</select></div>'
        . '</div>'
        . '<div class="campo"><label for="' . $pre . '-e">Enlace del formulario</label><input id="' . $pre . '-e" name="enlace" type="url" required maxlength="1000" value="' . e($f['enlace'] ?? '') . '" placeholder="https://acrobat.adobe.com/…"></div>'
        . '<div class="campo"><label for="' . $pre . '-d">Descripción (opcional)</label><textarea id="' . $pre . '-d" name="descripcion" rows="2" maxlength="2000" placeholder="Para qué sirve y cuándo se envía">' . e($f['descripcion'] ?? '') . '</textarea></div>';
    return $html;
};
?>
<header class="cabecera">
  <div>
    <h1>Formularios</h1>
    <p class="subtitulo">Los formularios que ya tienes hechos (briefings, cuestionarios…) en Adobe o en otra herramienta. Aquí se guarda su enlace; en cada proyecto eliges cuáles usar, copias el enlace o lo envías por correo, y guardas la respuesta en Archivos.</p>
  </div>
</header>

<section class="tarjeta">
  <?php if (!$formularios): ?><p class="vacio">Todavía no hay formularios. Añade el primero abajo pegando su enlace.</p><?php endif; ?>
  <ul class="lista">
    <?php foreach ($formularios as $i => $f): ?>
      <li class="lista__fila" id="formulario-<?= (int) $f['id'] ?>">
        <details class="editable">
          <summary>
            <span class="tipo-icono"><?= icono('formulario') ?></span>
            <span class="lista__crece">
              <span class="lista__titulo"><?= e($f['nombre']) ?></span>
              <span class="lista__meta"><?= e($f['tipo_nombre'] ? 'Se sugiere en ' . $f['tipo_nombre'] : 'Cualquier proyecto') ?><?= (int) $f['usos'] ? ' · en ' . (int) $f['usos'] . ' proyecto' . ((int) $f['usos'] === 1 ? '' : 's') : '' ?><?= $f['descripcion'] ? ' · ' . e(mb_strimwidth($f['descripcion'], 0, 90, '…')) : '' ?></span>
            </span>
            <span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span>
          </summary>
          <form method="post" action="<?= e(url('/formularios/' . $f['id'])) ?>" class="formulario">
            <?= campo_csrf() ?>
            <?= $camposFormulario($f, 'f' . $f['id']) ?>
            <p class="ayuda">Si cambias el enlace, los proyectos que aún no lo han enviado pasan a usar el nuevo.</p>
            <div class="acciones">
              <button class="boton boton--principal" type="submit">Guardar</button>
              <a class="boton boton--borde" href="<?= e($f['enlace']) ?>" target="_blank" rel="noopener noreferrer"><?= icono('abrir') ?><span>Abrir</span></a>
            </div>
          </form>
          <div class="acciones"><?= boton_accion('/formularios/' . $f['id'] . '/borrar', 'Quitar de la biblioteca', 'papelera', '¿Quitar «' . $f['nombre'] . '» de la biblioteca? Los proyectos que lo tienen lo conservan.', 'boton boton--peligro') ?></div>
        </details>
        <button type="button" class="boton boton--texto" data-copiar="<?= e($f['enlace']) ?>"><?= icono('copiar') ?><span>Copiar enlace</span></button>
        <?= botones_mover('/formularios/' . $f['id'] . '/mover', $f['nombre'], $i === 0, $i === count($formularios) - 1) ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<form method="post" action="<?= e(url('/formularios')) ?>" class="tarjeta formulario" id="nuevo">
  <?= campo_csrf() ?>
  <h2>Nuevo formulario</h2>
  <?= $camposFormulario([], 'nf') ?>
  <p class="ayuda">Pega el mismo enlace que mandarías al cliente para rellenar el formulario (el de compartir en Adobe).</p>
  <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Añadir a la biblioteca</span></button></div>
</form>
