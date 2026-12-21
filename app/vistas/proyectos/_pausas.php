<?php
/** Resumen · pausas del proyecto. Variables: $p, $servicios, $pausasActivas, $historialPausas. */
$serviciosLibres = array_filter($servicios, fn ($s) => empty($s['pausa_motivo']));
$volverPausas = '/proyectos/' . $p['id'] . '#pausas';
?>
<section class="tarjeta" id="pausas">
  <h2><?= icono('pausa_circulo') ?> Pausas</h2>
  <p class="ayuda">Mientras se espera al cliente, lo pausado sale del reparto y las demás tareas ocupan su hueco. Se pausa un servicio (los demás siguen) o el proyecto entero, nunca una tarea suelta.
    <?= (int) $p['entrega_fija'] ? 'La entrega es fija: el semáforo sigue contando y la app no la mueve.' : 'Al reanudar, si el proyecto ya no llega a su entrega, la app la mueve al día en que el plan lo termina.' ?></p>

  <?php if (!$pausasActivas): ?><p class="vacio">Nada en pausa: todo el proyecto está en el reparto.</p><?php endif; ?>
  <ul class="lista pausas-lista">
    <?php foreach ($pausasActivas as $pa): ?>
      <li class="lista__fila pausa-fila">
        <span class="lista__crece">
          <span class="lista__titulo"><?= $pa['tipo'] === 'proyecto' ? 'Proyecto entero' : e($pa['servicio']['nombre']) ?></span>
          <span class="lista__meta"><?= pausa_html($pa['pausa']) ?> · <?= e(formato_horas($pa['minutos'])) ?> paradas<?= $pa['pausa']['nota'] ? ' · ' . e($pa['pausa']['nota']) : '' ?></span>
        </span>
        <?php if ($pa['pausa']['por_estado']): ?>
          <span class="ayuda">Por el estado «Revisión de cliente»: cámbialo para reanudar.</span>
        <?php else: ?>
          <?= boton_accion(($pa['tipo'] === 'proyecto' ? '/proyectos/' . $p['id'] : '/proyecto-servicios/' . $pa['servicio']['id']) . '/reanudar', 'Reanudar', 'play', '', 'boton boton--principal', ['volver' => $volverPausas]) ?>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>

  <?php if (!$p['pausa_motivo']): ?>
  <details class="bloque__anadir"<?= $pausasActivas ? '' : '' ?>>
    <summary><?= icono('pausa_circulo') ?><span>Poner en pausa</span></summary>
    <form method="post" action="<?= e(url('/proyectos/' . $p['id'] . '/pausa')) ?>" class="formulario formulario--linea">
      <?= campo_csrf() ?>
      <input type="hidden" name="volver" value="<?= e($volverPausas) ?>">
      <div class="campo"><label for="pz-a">Qué se pausa</label>
        <select id="pz-a" name="ambito">
          <option value="proyecto">Proyecto entero</option>
          <?php foreach ($serviciosLibres as $s): ?><option value="s<?= (int) $s['id'] ?>">Solo «<?= e($s['nombre']) ?>»</option><?php endforeach; ?>
        </select></div>
      <div class="campo"><label for="pz-m">Motivo</label><select id="pz-m" name="motivo"><?= opciones(MOTIVOS_PAUSA, 'revision') ?></select></div>
      <div class="campo"><label for="pz-n">Nota (opcional)</label><input id="pz-n" name="nota" maxlength="255" placeholder="Esperando los textos de la home"></div>
      <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('pausa_circulo') ?><span>Pausar</span></button></div>
    </form>
  </details>
  <?php endif; ?>

  <?php if ($historialPausas): ?>
    <details class="finalizadas">
      <summary>Pausas anteriores (<?= count($historialPausas) ?>)</summary>
      <ul class="lista">
        <?php foreach ($historialPausas as $h): $d = max(0, (int) (new DateTimeImmutable(substr($h['desde'], 0, 10)))->diff(new DateTimeImmutable(substr($h['hasta'], 0, 10)))->format('%a')); ?>
          <li class="lista__fila"><span class="lista__crece">
            <span class="lista__titulo"><?= e($h['ambito']) ?> · <?= e(MOTIVOS_PAUSA[$h['motivo']] ?? $h['motivo']) ?></span>
            <span class="lista__meta"><?= e(fecha($h['desde'])) ?> – <?= e(fecha($h['hasta'])) ?> · <?= $d ?> día<?= $d === 1 ? '' : 's' ?><?= $h['nota'] ? ' · ' . e($h['nota']) : '' ?></span>
          </span></li>
        <?php endforeach; ?>
      </ul>
    </details>
  <?php endif; ?>
</section>
