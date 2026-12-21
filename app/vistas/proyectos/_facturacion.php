<?php
/** Configuración · facturación y costes. Variables: $p, $facturacion, $servicios, $horasTexto. */
$f = $facturacion;
$opcionesServ = ['' => 'Del proyecto'] + array_column($servicios, 'nombre', 'id');
?>
<section class="tarjeta" id="facturacion">
  <h2>Facturación y costes</h2>
  <dl class="facturacion">
    <div><dt>Ingreso</dt><dd><?= e(euros($f['ingreso'])) ?></dd><dd class="ayuda">lo vendido: importes de los servicios, sin IVA</dd></div>
    <div><dt>Coste</dt><dd><?= e(euros($f['coste'])) ?></dd><dd class="ayuda"><?= e($horasTexto($f['minutos_reales'])) ?> reales × <?= e(euros($f['coste_hora'])) ?>/h</dd></div>
    <div><dt>Gastos</dt><dd><?= e(euros($f['gastos'])) ?></dd><dd class="ayuda"><?= count($f['lista_gastos']) ?> apuntado<?= count($f['lista_gastos']) === 1 ? '' : 's' ?></dd></div>
    <div class="facturacion__total<?= $f['rentabilidad'] < 0 ? ' facturacion__total--negativo' : '' ?>"><dt>Rentabilidad</dt><dd><?= e(euros($f['rentabilidad'])) ?></dd><dd class="ayuda">ingreso − coste − gastos<?= $f['margen'] !== null ? ' · margen ' . e(str_replace('.', ',', (string) $f['margen'])) . ' %' : '' ?></dd></div>
  </dl>
  <p class="ayuda">Horas: <?= e($horasTexto($f['minutos_estimados'])) ?> presupuestadas (estimadas) frente a <?= e($horasTexto($f['minutos_reales'])) ?> reales<?= $f['por_hora_real'] !== null ? '. Sale a ' . e(euros($f['por_hora_real'])) . ' por hora trabajada' : '' ?>.</p>

  <?php if ($f['por_servicio']): ?>
  <div class="tabla__desliza">
    <table class="tabla tabla--horas">
      <thead><tr><th scope="col">Servicio</th><th scope="col" class="num">Ingreso</th><th scope="col" class="num">Horas est.</th><th scope="col" class="num">Horas reales</th><th scope="col" class="num">Coste</th><th scope="col" class="num">Gastos</th><th scope="col" class="num">Rentabilidad</th></tr></thead>
      <tbody>
        <?php foreach ($f['por_servicio'] as $s): ?>
          <tr>
            <td><?= e($s['nombre']) ?></td>
            <td class="num nowrap"><?= e(euros($s['ingreso'])) ?></td>
            <td class="num nowrap"><?= e($horasTexto($s['estimados'])) ?></td>
            <td class="num nowrap<?= $s['reales'] > $s['estimados'] ? ' atrasada' : '' ?>"><?= e($horasTexto($s['reales'])) ?></td>
            <td class="num nowrap"><?= e(euros($s['coste'])) ?></td>
            <td class="num nowrap"><?= e(euros($s['gastos'])) ?></td>
            <td class="num nowrap<?= $s['rentabilidad'] < 0 ? ' atrasada' : '' ?>"><?= e(euros($s['rentabilidad'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('/proyectos/' . $p['id'] . '/coste')) ?>" class="formulario formulario--linea">
    <?= campo_csrf() ?>
    <div class="campo"><label for="pc-h">Coste por hora de este proyecto (€)</label><input id="pc-h" name="coste_hora" inputmode="decimal" value="<?= $p['coste_hora'] !== null ? e(number_format((float) $p['coste_hora'], 2, ',', '.')) : '' ?>" placeholder="<?= e(str_replace('.', ',', ajuste('coste_hora'))) ?> (Ajustes)"></div>
    <div class="acciones"><button class="boton boton--borde" type="submit">Guardar</button></div>
  </form>
  <p class="ayuda">Vacío: usa el de <a href="<?= e(url('/ajustes')) ?>">Ajustes</a> (<?= e(euros((float) str_replace(',', '.', ajuste('coste_hora')))) ?>/h).</p>

  <h3 id="gastos">Gastos</h3>
  <?php if (!$f['lista_gastos']): ?><p class="vacio">Sin gastos. Imprenta, stock, dominio, desplazamientos…</p><?php endif; ?>
  <ul class="lista">
    <?php foreach ($f['lista_gastos'] as $g): ?>
      <li class="lista__fila">
        <details class="editable">
          <summary>
            <span class="tarea__cuerpo">
              <span class="lista__titulo"><?= e($g['concepto']) ?></span>
              <span class="lista__meta"><?= e(fecha($g['fecha'])) ?> · <?= e($g['servicio_nombre'] ?: 'del proyecto') ?></span>
            </span>
            <span class="nowrap"><?= e(euros((float) $g['importe'])) ?></span>
            <span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span>
          </summary>
          <form method="post" action="<?= e(url('/gastos/' . $g['id'])) ?>" class="formulario formulario--linea">
            <?= campo_csrf() ?>
            <div class="campo"><label for="gc<?= (int) $g['id'] ?>">Concepto</label><input id="gc<?= (int) $g['id'] ?>" name="concepto" maxlength="190" value="<?= e($g['concepto']) ?>" required></div>
            <div class="campo campo--corto"><label for="gi<?= (int) $g['id'] ?>">Importe (€)</label><input id="gi<?= (int) $g['id'] ?>" name="importe" inputmode="decimal" value="<?= e(number_format((float) $g['importe'], 2, ',', '.')) ?>" required></div>
            <div class="campo"><label for="gf<?= (int) $g['id'] ?>">Fecha</label><input id="gf<?= (int) $g['id'] ?>" type="date" name="fecha" value="<?= e($g['fecha']) ?>"></div>
            <?php if ($servicios): ?><div class="campo"><label for="gs<?= (int) $g['id'] ?>">Servicio</label><select id="gs<?= (int) $g['id'] ?>" name="proyecto_servicio_id"><?= opciones($opcionesServ, (string) $g['proyecto_servicio_id']) ?></select></div><?php endif; ?>
            <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
          </form>
          <div class="acciones"><?= boton_accion('/gastos/' . $g['id'] . '/borrar', 'Borrar gasto', 'papelera', '¿Borrar el gasto «' . $g['concepto'] . '»?', 'boton boton--peligro') ?></div>
        </details>
      </li>
    <?php endforeach; ?>
  </ul>
  <form method="post" action="<?= e(url('/proyectos/' . $p['id'] . '/gastos')) ?>" class="formulario formulario--linea">
    <?= campo_csrf() ?>
    <div class="campo"><label for="ng-c">Concepto</label><input id="ng-c" name="concepto" maxlength="190" required></div>
    <div class="campo campo--corto"><label for="ng-i">Importe (€)</label><input id="ng-i" name="importe" inputmode="decimal" required placeholder="0,00"></div>
    <div class="campo"><label for="ng-f">Fecha</label><input id="ng-f" type="date" name="fecha" value="<?= e(date('Y-m-d')) ?>"></div>
    <?php if ($servicios): ?><div class="campo"><label for="ng-s">Servicio</label><select id="ng-s" name="proyecto_servicio_id"><?= opciones($opcionesServ, '') ?></select></div><?php endif; ?>
    <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Apuntar gasto</span></button></div>
  </form>
</section>
