<?php
// Primero el tipo elegido en «Empieza eligiendo…» (abierto); el resto, plegado.
$orden = $tipoElegido ? [$tipoElegido => $tipos[$tipoElegido]] + $tipos : $tipos;
$marcados = array_map('intval', (array) valor_anterior('servicios', $origen['servicios'] ?? []));
?>
<p class="miga"><a href="<?= e(url($origen ? '/proyectos' : '/proyectos/nuevo')) ?>"><?= icono('izquierda') ?><?= $origen ? 'Proyectos' : 'Empieza eligiendo…' ?></a></p>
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
    <p class="ayuda">Marca los servicios que lleva el proyecto. Puedes mezclar tipos: «Mochilas» puede llevar diseño de logotipo y una web.</p>
    <?php if (!empty($errores['servicios'])): ?><p class="error"><?= e($errores['servicios']) ?></p><?php endif; ?>
    <?php if ($tipoElegido): ?><input type="hidden" name="tipo_elegido" value="<?= (int) $tipoElegido ?>"><?php endif; ?>
    <div class="servicios-tipos">
      <?php foreach ($orden as $tid => $t): $lista = $servicios[$tid] ?? []; if (!$lista) { continue; }
        $abierto = !$tipoElegido || $tid === $tipoElegido || array_intersect(array_keys($lista), $marcados); ?>
        <details class="servicios-tipo"<?= $abierto ? ' open' : '' ?>>
          <summary><?= icono_tipo_html($t) ?><span class="servicios-tipo__nombre"><?= e($t['nombre']) ?></span><span class="lista__meta"><?= count($lista) ?> servicio<?= count($lista) === 1 ? '' : 's' ?></span></summary>
          <ul class="servicios-previa">
            <?php foreach ($lista as $sid => $s): ?>
              <li class="servicio-previa">
                <label class="interruptor"><input type="checkbox" name="servicios[]" value="<?= (int) $sid ?>"<?= in_array((int) $sid, $marcados, true) ? ' checked' : '' ?>><span><?= e($s['nombre']) ?></span></label>
                <span class="lista__meta">
                  <?php if ($s['n_tareas']): ?>
                    <?= $s['n_tareas'] ?> tareas · <?= e(formato_horas($s['minutos'])) ?><?= $s['n_sub'] ? ' · ' . $s['n_sub'] . ' puntos de checklist' : '' ?>
                  <?php else: ?>Solo venta, sin tareas<?php endif; ?>
                  <?= $s['precio'] !== null ? ' · ' . e(euros((float) $s['precio'])) : '' ?>
                </span>
                <?php if ($s['tareas']): ?>
                  <details class="servicio-previa__tareas">
                    <summary>Ver tareas</summary>
                    <ul>
                      <?php foreach ($s['tareas'] as $pt): ?>
                        <li><span class="tipo-mini"><?= icono($pt['tipo_icono'] ?: 'tarea', 'icono icono--mini') ?><?= e($pt['nombre']) ?></span> <span class="lista__meta"><?= e(formato_horas($pt['minutos_defecto'])) ?><?= $pt['subtareas'] ? ' · ' . count($pt['subtareas']) . ' en checklist' : '' ?></span></li>
                      <?php endforeach; ?>
                    </ul>
                  </details>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        </details>
      <?php endforeach; ?>
    </div>
    <p class="ayuda">Las horas son las de la plantilla con los valores por defecto; en el paso 2 se ajustan (páginas, fotos…).</p>
  </section>
  <div class="acciones acciones--fijas"><button class="boton boton--principal" type="submit">Siguiente: qué incluye</button></div>
</form>
