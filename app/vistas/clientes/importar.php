<?php
$pasos = [1 => 'Subir el archivo', 2 => 'Elegir columnas', 3 => 'Revisar e importar'];
?>
<p class="miga"><a href="<?= e(url('/clientes')) ?>"><?= icono('izquierda') ?>Contactos</a></p>
<header class="cabecera">
  <div>
    <h1>Importar contactos</h1>
    <p class="subtitulo">Desde un Excel (.xlsx) o un CSV, por ejemplo la exportación de contactos de Holded.</p>
  </div>
</header>

<ol class="pasos-importar" aria-label="Pasos">
  <?php foreach ($pasos as $n => $texto): ?>
    <li class="pasos-importar__paso<?= $n === $paso ? ' pasos-importar__paso--actual' : ($n < $paso ? ' pasos-importar__paso--hecho' : '') ?>"<?= $n === $paso ? ' aria-current="step"' : '' ?>><span><?= $n ?></span><?= e($texto) ?></li>
  <?php endforeach; ?>
</ol>

<?php if ($paso === 1): ?>
<form method="post" action="<?= e(url('/clientes/importar')) ?>" enctype="multipart/form-data" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <div class="campo"><label for="imp-a">Archivo Excel o CSV</label><input id="imp-a" type="file" name="archivo" accept=".xlsx,.csv,text/csv,text/plain,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required></div>
  <ul class="ayuda lista-ayuda">
    <li>En Holded: Contactos › Exportar. El archivo que descarga se sube tal cual.</li>
    <li>Tiene que llevar una fila con los nombres de las columnas (Nombre, NIF, Email…); los títulos de encima se saltan solos. En el paso siguiente eliges a qué dato va cada columna.</li>
    <li>Del Excel se lee la primera hoja. Un CSV vale separado por punto y coma, comas o tabuladores. Un Excel antiguo (.xls) hay que guardarlo antes como .xlsx o CSV.</li>
    <li>Nada se guarda hasta el último paso. Máximo <?= MAX_FILAS_IMPORTAR ?> contactos y 5 MB.</li>
  </ul>
  <div class="acciones"><button class="boton boton--principal" type="submit">Subir y seguir</button></div>
</form>

<?php elseif ($paso === 2): ?>
<form method="post" action="<?= e(url('/clientes/importar/revisar')) ?>" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <input type="hidden" name="archivo" value="<?= e($clave) ?>">
  <h2><?= $nombre !== '' ? e($nombre) . ' · ' : '' ?><?= count($csv['filas']) ?> fila<?= count($csv['filas']) === 1 ? '' : 's' ?></h2>
  <p class="ayuda">Elige a qué dato del planner va cada columna. Las que ya reconoce la app vienen puestas; revísalas. Las columnas en «No importar» se ignoran. Si llevas dos columnas a Etiquetas o a Notas, se juntan.</p>
  <div class="tabla__desliza">
    <table class="tabla tabla--simple">
      <thead><tr><th scope="col">Columna del archivo</th><th scope="col">Ejemplos</th><th scope="col">Va a</th></tr></thead>
      <tbody>
        <?php foreach ($csv['cabeceras'] as $i => $cab):
            $ejemplos = array_slice(array_values(array_filter(array_column($csv['filas'], $i), fn ($v) => $v !== '')), 0, 3);
        ?>
          <tr>
            <th scope="row"><?= e($cab !== '' ? $cab : 'Columna ' . ($i + 1)) ?></th>
            <td class="ayuda"><?= e(implode(' · ', array_map(fn ($v) => mb_strimwidth($v, 0, 40, '…'), $ejemplos))) ?: '(vacía)' ?></td>
            <td>
              <label class="sr" for="col-<?= $i ?>">A qué dato va «<?= e($cab) ?>»</label>
              <select id="col-<?= $i ?>" name="columna[<?= $i ?>]"><?= opciones(['' => 'No importar'] + CAMPOS_IMPORTAR, $mapa[$i]) ?></select>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="ayuda">Tipo: si la columna dice «Proveedor» (o «Acreedor»), entra como proveedor; si no, como cliente. Empresa o persona: lo que diga su columna; si no hay, se deduce del NIF (DNI o NIE es persona). Se puede cambiar después en cada contacto.</p>
  <div class="acciones">
    <button class="boton boton--principal" type="submit">Revisar</button>
    <button class="boton boton--texto" type="submit" formaction="<?= e(url('/clientes/importar/cancelar')) ?>" formnovalidate>Cancelar</button>
  </div>
</form>

<?php else:
    $nuevos = count(array_filter($plan, fn ($p) => !$p['error'] && !$p['duplicado'] && !$p['repetido']));
    $dudosos = count(array_filter($plan, fn ($p) => !$p['error'] && ($p['duplicado'] || $p['repetido'])));
    $errores = count(array_filter($plan, fn ($p) => $p['error']));
?>
<form method="post" action="<?= e(url('/clientes/importar/confirmar')) ?>" class="tabla-caja" data-tabla>
  <?= campo_csrf() ?>
  <input type="hidden" name="archivo" value="<?= e($clave) ?>">
  <?php foreach ($mapa as $i => $campo): ?><input type="hidden" name="columna[<?= (int) $i ?>]" value="<?= e($campo) ?>"><?php endforeach; ?>
  <div class="tabla__barra">
    <p class="importar__resumen"><strong><?= $nuevos ?></strong> nuevos · <strong><?= $dudosos ?></strong> posibles duplicados · <strong><?= $errores ?></strong> sin nombre (no se importan)</p>
    <span class="tabla__hueco"></span>
    <label class="tabla__buscar"><span class="sr">Buscar</span><?= icono('lupa') ?><input type="search" data-tabla-buscar placeholder="Buscar en el archivo…" autocomplete="off"></label>
  </div>
  <?php if ($dudosos): ?>
    <p class="ayuda importar__nota">Duplicado = ya hay un contacto con el mismo NIF (o, si no tiene NIF, con el mismo nombre). Por defecto no se importan. «Actualizar» rellena el contacto que ya tienes con los datos del archivo, sin borrar lo que el archivo trae vacío, y le suma las etiquetas.</p>
  <?php endif; ?>
  <div class="tabla__desliza">
    <table class="tabla">
      <thead>
        <tr>
          <?= th_orden('Fila', 'numero', 'num') ?>
          <?= th_orden('Nombre') ?>
          <?= th_orden('NIF', 'texto', 'col-sec') ?>
          <?= th_orden('Email', 'texto', 'col-sec') ?>
          <?= th_orden('Población', 'texto', 'col-sec') ?>
          <?= th_orden('Tipo', 'texto', 'col-sec') ?>
          <th scope="col">Qué hacer</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($plan as $p): $d = $p['datos']; $ex = $p['duplicado'] ? ($existentes[$p['duplicado']] ?? null) : null; ?>
          <tr class="<?= $p['error'] ? 'fila--apagada' : ($p['duplicado'] || $p['repetido'] ? 'fila--aviso' : '') ?>">
            <td class="num"><?= (int) $p['n'] ?></td>
            <td><?= $d['nombre_comercial'] !== '' ? e($d['nombre_comercial']) : '<em>(sin nombre)</em>' ?><?= $d['razon_social'] !== '' && $d['razon_social'] !== $d['nombre_comercial'] ? '<small class="tabla__sub">' . e($d['razon_social']) . '</small>' : '' ?></td>
            <td class="col-sec nowrap"><?= e($d['nif']) ?></td>
            <td class="col-sec"><?= e($d['correo']) ?></td>
            <td class="col-sec"><?= e($d['poblacion']) ?></td>
            <td class="col-sec"><?= e(TIPOS_CONTACTO[$d['tipo_contacto']]) ?> · <?= $d['persona'] ? 'Persona' : 'Empresa' ?></td>
            <td>
              <?php if ($p['error']): ?>
                <span class="estado estado--apagado"><?= e($p['error']) ?></span>
              <?php elseif ($p['duplicado'] || $p['repetido']): ?>
                <small class="importar__duplicado">
                  <?php if ($ex): ?>Ya existe: <a href="<?= e(url('/clientes/' . $ex['id'])) ?>" target="_blank" rel="noopener"><?= e($ex['nombre_comercial']) ?></a><?php else: ?>Repetido en la fila <?= (int) $p['repetido'] ?><?php endif; ?>
                </small>
                <label class="sr" for="acc-<?= (int) $p['n'] ?>">Qué hacer con la fila <?= (int) $p['n'] ?></label>
                <select id="acc-<?= (int) $p['n'] ?>" name="accion[<?= (int) $p['n'] ?>]">
                  <option value="omitir">No importar</option>
                  <?php if ($ex): ?><option value="actualizar">Actualizar el que ya existe</option><?php endif; ?>
                  <option value="crear">Crear otro contacto</option>
                </select>
              <?php else: ?>
                <span class="estado estado--nuevo">Nuevo</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="vacio tabla__vacio" data-tabla-vacio hidden>Ninguna fila coincide.</p>
  <?= pie_tabla(100) ?>
  <div class="acciones importar__acciones">
    <button class="boton boton--principal" type="submit">Importar</button>
    <a class="boton boton--borde" href="<?= e(url('/clientes/importar?archivo=' . $clave)) ?>">Volver a las columnas</a>
    <button class="boton boton--texto" type="submit" formaction="<?= e(url('/clientes/importar/cancelar')) ?>">Cancelar</button>
  </div>
</form>
<?php endif; ?>
