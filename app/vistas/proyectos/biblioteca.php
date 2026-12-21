<?php
$totalTareas = 0;
foreach ($servicios as $lista) {
    foreach ($lista as $s) {
        $totalTareas += $s['n_tareas'];
    }
}
?>
<p class="miga"><a href="<?= e(url('/proyectos/' . $p['id'] . '#lista')) ?>"><?= icono('izquierda') ?><?= e($p['nombre']) ?></a></p>
<header class="cabecera">
  <div>
    <h1>Biblioteca de tareas</h1>
    <p class="subtitulo">Todas las tareas de todas las plantillas (<?= $totalTareas ?>), con su tiempo y su checklist. Marca las que quieras y cambia las horas si hace falta.</p>
  </div>
</header>

<form method="post" action="<?= e(url('/proyectos/' . $p['id'] . '/biblioteca')) ?>" class="formulario" data-biblioteca>
  <?= campo_csrf() ?>
  <section class="tarjeta">
    <div class="biblioteca__barra">
      <div class="campo"><label for="bib-buscar">Buscar</label><input id="bib-buscar" type="search" placeholder="Reunión, maquetación, fotos…" data-biblioteca-buscar autocomplete="off"></div>
      <div class="campo"><label for="bib-bloque">Añadir en</label><select id="bib-bloque" name="bloque"><?= opciones($bloques, $bloque ?? '') ?></select></div>
    </div>
    <?php if (!$totalTareas): ?><p class="vacio">Aún no hay tareas en ninguna plantilla. Puedes escribir tareas nuevas abajo.</p><?php endif; ?>
    <?php foreach ($tipos as $tid => $t): $lista = array_filter($servicios[$tid] ?? [], fn ($s) => $s['n_tareas'] > 0); if (!$lista) { continue; } ?>
      <div class="biblioteca__tipo" data-biblioteca-grupo>
        <h2 class="biblioteca__titulo"><?= icono_tipo_html($t) ?><?= e($t['nombre']) ?></h2>
        <?php foreach ($lista as $s): ?>
          <div class="biblioteca__servicio" data-biblioteca-grupo>
            <h3><?= e($s['nombre']) ?> <small class="lista__meta"><?= $s['n_tareas'] ?> tareas · <?= e(formato_horas($s['minutos'])) ?></small></h3>
            <ul class="biblioteca__tareas">
              <?php foreach ($s['tareas'] as $pt): $idc = 'bt-' . (int) $pt['id']; ?>
                <li class="biblioteca__tarea" data-biblioteca-item data-texto="<?= e(mb_strtolower($pt['nombre'] . ' ' . $s['nombre'] . ' ' . $pt['tipo_nombre'])) ?>">
                  <input type="checkbox" id="<?= $idc ?>" name="tareas[]" value="<?= (int) $pt['id'] ?>">
                  <label for="<?= $idc ?>" class="biblioteca__nombre">
                    <span class="lista__titulo"><?= e($pt['nombre']) ?></span>
                    <span class="lista__meta">
                      <span class="tipo-mini"><?= icono($pt['tipo_icono'] ?: 'tarea', 'icono icono--mini') ?><?= e($pt['tipo_nombre']) ?></span>
                      <?php if ($pt['subtareas']): ?> · <?= count($pt['subtareas']) ?> en checklist<?php endif; ?>
                      <?php if (!empty($pt['parametro_clave'])): ?> · <?= e(explicar_horas_plantilla($pt)) ?><?php endif; ?>
                    </span>
                  </label>
                  <span class="biblioteca__horas">
                    <label class="sr" for="<?= $idc ?>-h">Horas de «<?= e($pt['nombre']) ?>»</label>
                    <input id="<?= $idc ?>-h" name="horas[<?= (int) $pt['id'] ?>]" inputmode="decimal" value="<?= e(horas_campo($pt['minutos_defecto'])) ?>" size="4"> h
                  </span>
                  <?php if ($pt['subtareas']): ?>
                    <details class="biblioteca__checklist">
                      <summary>Checklist</summary>
                      <ul><?php foreach ($pt['subtareas'] as $st): ?><li><?= e($st['texto']) ?></li><?php endforeach; ?></ul>
                    </details>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
    <p class="vacio" data-biblioteca-vacio hidden>Ninguna tarea coincide.</p>
  </section>

  <section class="tarjeta" id="nuevas">
    <h2>Tareas nuevas</h2>
    <p class="ayuda">Para lo que no está en ninguna plantilla. Las filas vacías no se guardan; sin horas, cuenta 1 h.</p>
    <div class="nuevas-tareas">
      <?php for ($i = 0; $i < 3; $i++): ?>
        <div class="nueva-tarea">
          <div class="campo"><label for="nn-<?= $i ?>">Nombre</label><input id="nn-<?= $i ?>" name="nuevas[<?= $i ?>][nombre]" maxlength="190"></div>
          <div class="campo"><label for="nh-<?= $i ?>">Horas</label><input id="nh-<?= $i ?>" name="nuevas[<?= $i ?>][horas]" inputmode="decimal" placeholder="1,5" size="4"></div>
          <div class="campo"><label for="nt-<?= $i ?>">Tipo</label><select id="nt-<?= $i ?>" name="nuevas[<?= $i ?>][tipo]"><?= opciones($tiposTarea, '') ?></select></div>
        </div>
      <?php endfor; ?>
    </div>
  </section>

  <div class="acciones acciones--fijas">
    <span class="acciones__total" data-biblioteca-total>Nada marcado</span>
    <a class="boton boton--borde biblioteca__cancelar" href="<?= e(url('/proyectos/' . $p['id'] . '#lista')) ?>"><?= $nuevo ? 'Dejarlo vacío por ahora' : 'Cancelar' ?></a>
    <button class="boton boton--principal" type="submit">Añadir al proyecto</button>
  </div>
</form>
