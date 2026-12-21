<?php
$opcionesProyecto = ['' => 'Sin proyecto (del contacto)'] + array_column($proyectos, 'nombre', 'id');
$medios = medios_contacto($c, $contactos);
$direccion = direccion_completa($c);
$web = $c['web'] ?: (string) ($redes[0]['enlace'] ?? '');
$esCliente = $c['tipo_contacto'] === 'cliente';
$pestanas = ['resumen' => 'Resumen', 'proyectos' => 'Proyectos (' . count($proyectos) . ')', 'presupuestos' => 'Presupuestos (' . (count($presupuestos) + count($propuestas)) . ')',
    'notas' => 'Notas (' . count($notas) . ')', 'archivos' => 'Archivos (' . count($documentos) . ')', 'datos' => 'Datos'];
?>
<p class="miga"><a href="<?= e(url('/clientes')) ?>"><?= icono('izquierda') ?>Contactos</a></p>

<header class="cabecera ficha__cabecera">
  <div class="ficha__titulo">
    <?= avatar_html($c['nombre_comercial']) ?>
    <div>
      <h1><?= e($c['nombre_comercial']) ?></h1>
      <p class="subtitulo">
        <span class="estado estado--contacto-<?= e($c['tipo_contacto']) ?>"><?= e(TIPOS_CONTACTO[$c['tipo_contacto']] ?? 'Cliente') ?></span>
        <span class="estado estado--apagado"><?= (int) $c['persona'] ? 'Persona' : 'Empresa' ?></span>
        <?php if ($esCliente): ?><span class="estado <?= (int) $c['recurrente'] ? 'estado--recurrente' : 'estado--nuevo' ?>"><?= (int) $c['recurrente'] ? 'Recurrente' : 'Nuevo' ?></span><?php endif; ?>
        <?php if ((int) $c['archivado']): ?><span class="estado estado--apagado">Archivado</span><?php endif; ?>
        <?= $c['razon_social'] ? e($c['razon_social']) : '' ?><?= $c['nif'] ? ' · ' . e($c['nif']) : '' ?>
      </p>
      <?php if ($c['etiquetas'] !== ''): ?><p class="etiquetas-contacto"><?= etiquetas_html($c['etiquetas']) ?></p><?php endif; ?>
    </div>
  </div>
  <?php if ($esCliente): ?>
  <div class="acciones">
    <a class="boton boton--borde" href="<?= e(url('/presupuestos/nuevo?cliente=' . $c['id'])) ?>"><?= icono('mas') ?><span>Presupuesto</span></a>
    <a class="boton boton--principal" href="<?= e(url('/proyectos/nuevo?cliente=' . $c['id'])) ?>"><?= icono('mas') ?><span>Nuevo proyecto</span></a>
  </div>
  <?php endif; ?>
</header>

<nav class="accesos accesos--ficha" aria-label="Accesos directos">
  <?= acceso_directo('Email', 'correo', $medios['correo'] !== '' ? 'mailto:' . $medios['correo'] : '', 'Sin email') ?>
  <?= acceso_directo('Llamar', 'telefono', $medios['telefono'] !== '' ? 'tel:' . preg_replace('/[^\d+]/', '', $medios['telefono']) : '', 'Sin teléfono') ?>
  <?= acceso_directo('WhatsApp', 'chat', $medios['movil'] !== '' ? enlace_whatsapp($medios['movil']) : '', 'Sin móvil') ?>
  <?= acceso_directo('Web', 'globo', enlace_web($web), 'Sin web') ?>
  <?= acceso_directo('Mapa', 'mapa', enlace_mapa(str_replace("\n", ', ', $direccion)), 'Sin dirección') ?>
</nav>

<nav class="ficha__pestanas" data-pestanas aria-label="Partes de la ficha">
  <?php foreach ($pestanas as $clave => $texto): ?>
    <a href="#<?= e($clave) ?>" class="ficha__pestana" data-pestana-enlace="<?= e($clave) ?>"><?= e($texto) ?></a>
  <?php endforeach; ?>
</nav>

<div class="ficha__parte" id="resumen" data-pestana="resumen">
  <?php if ($esCliente): ?>
  <section class="resumen resumen--contacto">
    <div class="resumen__dato"><span class="resumen__cifra"><?= e(euros($resumen['aceptado_anio'])) ?></span><span>aceptado en <?= date('Y') ?></span></div>
    <div class="resumen__dato"><span class="resumen__cifra"><?= e(euros($resumen['aceptado_total'])) ?></span><span>aceptado en total</span></div>
    <div class="resumen__dato"><span class="resumen__cifra"><?= e(euros($resumen['pendiente'])) ?></span><span><?= $resumen['n_pendientes'] ?> presupuesto<?= $resumen['n_pendientes'] === 1 ? '' : 's' ?> sin respuesta</span></div>
    <div class="resumen__dato"><span class="resumen__cifra"><?= e($resumen['minutos_anio'] ? formato_horas($resumen['minutos_anio']) : '0 h') ?></span><span>trabajadas en <?= date('Y') ?> (<?= e($resumen['minutos_total'] ? formato_horas($resumen['minutos_total']) : '0 h') ?> en total)</span></div>
    <div class="resumen__dato"><span class="resumen__cifra"><?= (int) $resumen['activos'] ?></span><span>proyecto<?= $resumen['activos'] === 1 ? '' : 's' ?> activo<?= $resumen['activos'] === 1 ? '' : 's' ?></span></div>
    <p class="ayuda resumen__nota">Importes sin IVA, de los presupuestos aceptados y enviados. Facturas y cobros llegarán más adelante.</p>
  </section>
  <?php endif; ?>

  <div class="ficha__columnas">
    <div>
      <section class="tarjeta">
        <h2>Datos de contacto</h2>
        <dl class="ficha__datos">
          <div><dt>Email</dt><dd><?= $c['correo'] !== '' ? '<a href="mailto:' . e($c['correo']) . '">' . e($c['correo']) . '</a>' : '—' ?></dd></div>
          <div><dt>Teléfono</dt><dd><?= $c['telefono'] !== '' ? '<a href="tel:' . e(preg_replace('/[^\d+]/', '', $c['telefono'])) . '">' . e($c['telefono']) . '</a>' : '—' ?></dd></div>
          <div><dt>Móvil</dt><dd><?= $c['movil'] !== '' ? '<a href="tel:' . e(preg_replace('/[^\d+]/', '', $c['movil'])) . '">' . e($c['movil']) . '</a>' : '—' ?></dd></div>
          <div><dt>Dirección</dt><dd><?= $direccion !== '' ? nl2br(e($direccion)) : '—' ?></dd></div>
        </dl>
        <?php if ($c['notas']): ?><p class="ficha__notas"><?= nl2br(e($c['notas'])) ?></p><?php endif; ?>
        <p><a class="boton boton--texto" href="#datos"><?= icono('lapiz') ?><span>Editar datos</span></a></p>
      </section>
      <?php if ($esCliente && $resumen['entregas']): ?>
      <section class="tarjeta">
        <h2>Próximas entregas</h2>
        <ul class="lista">
          <?php foreach ($resumen['entregas'] as $p): $tarde = $p['fecha_entrega'] < date('Y-m-d'); ?>
            <li class="lista__fila"><a class="lista__enlace" href="<?= e(url('/proyectos/' . $p['id'])) ?>">
              <span class="lista__titulo"><?= e($p['nombre']) ?></span>
              <span class="lista__meta<?= $tarde ? ' texto-tarde' : '' ?>"><?= e(fecha($p['fecha_entrega'])) ?><?= $tarde ? ' · pasada' : '' ?></span>
            </a></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>
    </div>
    <div>
<section class="tarjeta" id="contactos">
  <h2>Personas de contacto</h2>
  <?php if (!$contactos): ?><p class="vacio">Sin contactos.</p><?php endif; ?>
  <ul class="lista">
    <?php foreach ($contactos as $i => $k): ?>
      <li class="lista__fila">
        <details class="editable">
          <summary>
            <span class="tipo-icono"><?= icono('persona') ?></span>
            <span class="tarea__cuerpo">
              <span class="lista__titulo"><?= e($k['nombre']) ?><?= $k['cargo'] ? ' <span class="lista__meta">· ' . e($k['cargo']) . '</span>' : '' ?></span>
              <span class="lista__meta enlaces-contacto">
                <?php if ($k['telefono']): ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $k['telefono'])) ?>"><?= e($k['telefono']) ?></a><?php endif; ?>
                <?php if ($k['correo']): ?><a href="mailto:<?= e($k['correo']) ?>"><?= e($k['correo']) ?></a><?php endif; ?>
              </span>
            </span>
            <span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span>
          </summary>
          <form method="post" action="<?= e(url('/contactos/' . $k['id'])) ?>" class="formulario formulario--linea">
            <?= campo_csrf() ?>
            <div class="campo"><label for="kn<?= $k['id'] ?>">Nombre</label><input id="kn<?= $k['id'] ?>" name="nombre" required maxlength="190" value="<?= e($k['nombre']) ?>"></div>
            <div class="campo"><label for="kc<?= $k['id'] ?>">Cargo</label><input id="kc<?= $k['id'] ?>" name="cargo" maxlength="120" value="<?= e($k['cargo']) ?>"></div>
            <div class="campo"><label for="kt<?= $k['id'] ?>">Teléfono</label><input id="kt<?= $k['id'] ?>" type="tel" name="telefono" maxlength="40" value="<?= e($k['telefono']) ?>"></div>
            <div class="campo"><label for="ke<?= $k['id'] ?>">Correo</label><input id="ke<?= $k['id'] ?>" type="email" name="correo" maxlength="190" value="<?= e($k['correo']) ?>"></div>
            <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
          </form>
          <div class="acciones"><?= boton_accion('/contactos/' . $k['id'] . '/borrar', 'Borrar contacto', 'papelera', '¿Borrar a ' . $k['nombre'] . '?', 'boton boton--peligro') ?></div>
        </details>
        <?= botones_mover('/contactos/' . $k['id'] . '/mover', $k['nombre'], $i === 0, $i === count($contactos) - 1) ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <details class="anadir">
    <summary class="boton boton--borde"><?= icono('mas') ?><span>Añadir contacto</span></summary>
    <form method="post" action="<?= e(url('/clientes/' . $c['id'] . '/contactos')) ?>" class="formulario formulario--linea">
      <?= campo_csrf() ?>
      <div class="campo"><label for="nk-n">Nombre</label><input id="nk-n" name="nombre" required maxlength="190"></div>
      <div class="campo"><label for="nk-c">Cargo</label><input id="nk-c" name="cargo" maxlength="120"></div>
      <div class="campo"><label for="nk-t">Teléfono</label><input id="nk-t" type="tel" name="telefono" maxlength="40"></div>
      <div class="campo"><label for="nk-e">Correo</label><input id="nk-e" type="email" name="correo" maxlength="190"></div>
      <div class="acciones"><button class="boton boton--principal" type="submit">Añadir</button></div>
    </form>
  </details>
</section>

<section class="tarjeta" id="redes">
  <h2>Web y redes</h2>
  <ul class="lista">
    <?php if ($c['web']): $w = enlace_seguro(normalizar_enlace($c['web'])); ?>
      <li class="lista__fila"><span class="lista__titulo">Web</span><span class="lista__meta"><?= $w ? '<a href="' . e($w) . '" target="_blank" rel="noopener noreferrer">' . e($c['web']) . '</a>' : e($c['web']) ?></span></li>
    <?php endif; ?>
    <?php foreach ($redes as $r): $enlace = enlace_seguro($r['enlace']); ?>
      <li class="lista__fila">
        <span class="lista__titulo"><?= e($r['plataforma']) ?></span>
        <span class="lista__meta lista__crece"><?= $enlace ? '<a href="' . e($enlace) . '" target="_blank" rel="noopener noreferrer">' . e($r['enlace']) . '</a>' : e($r['enlace']) ?></span>
        <?= boton_accion('/redes/' . $r['id'] . '/borrar', 'Borrar ' . $r['plataforma'], 'papelera', '¿Borrar ' . $r['plataforma'] . '?', 'boton-icono boton-icono--peligro') ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php if (!$redes && !$c['web']): ?><p class="vacio">Sin web ni redes.</p><?php endif; ?>
  <details class="anadir">
    <summary class="boton boton--borde"><?= icono('mas') ?><span>Añadir red</span></summary>
    <form method="post" action="<?= e(url('/clientes/' . $c['id'] . '/redes')) ?>" class="formulario formulario--linea">
      <?= campo_csrf() ?>
      <div class="campo"><label for="nr-p">Plataforma</label>
        <input id="nr-p" name="plataforma" list="plataformas" required maxlength="60">
        <datalist id="plataformas"><?php foreach (PLATAFORMAS_REDES as $pl): ?><option value="<?= e($pl) ?>"><?php endforeach; ?></datalist>
      </div>
      <div class="campo"><label for="nr-e">Enlace o usuario</label><input id="nr-e" name="enlace" required maxlength="255" placeholder="instagram.com/cliente"></div>
      <div class="acciones"><button class="boton boton--principal" type="submit">Añadir</button></div>
    </form>
  </details>
</section>

    </div>
  </div>
</div>

<div class="ficha__parte" id="proyectos" data-pestana="proyectos">
  <section class="tarjeta">
    <h2>Proyectos</h2>
    <?php if (!$proyectos): ?><p class="vacio">Sin proyectos.</p><?php else: ?>
    <div class="tabla__desliza">
      <table class="tabla tabla--simple">
        <thead><tr><th scope="col">Proyecto</th><th scope="col">Estado</th><th scope="col" class="col-sec">Tipo</th><th scope="col">Entrega</th><th scope="col" class="num col-sec">Trabajado</th></tr></thead>
        <tbody>
          <?php foreach ($proyectos as $p): $m = $minutosProyecto[(int) $p['id']] ?? 0; ?>
            <tr>
              <td><a href="<?= e(url('/proyectos/' . $p['id'])) ?>"><?= e($p['nombre']) ?></a></td>
              <td><span class="estado estado--proyecto estado--<?= e($p['estado']) ?>"><?= e(nombre_estado_proyecto($p['estado'])) ?></span><?= !empty($p['pausa_motivo']) ? ' ' . pausa_html(pausa_proyecto($p), true) : '' ?></td>
              <td class="col-sec"><?= e($p['tipo_nombre']) ?></td>
              <td class="nowrap"><?= $p['fecha_entrega'] ? e(fecha($p['fecha_entrega'])) : '—' ?></td>
              <td class="num col-sec"><?= $m ? e(formato_horas($m)) : '—' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
    <?php if ($esCliente): ?><div class="acciones"><a class="boton boton--borde" href="<?= e(url('/proyectos/nuevo?cliente=' . $c['id'])) ?>"><?= icono('mas') ?><span>Proyecto</span></a></div><?php endif; ?>
  </section>
</div>

<div class="ficha__parte" id="presupuestos" data-pestana="presupuestos">
  <section class="tarjeta">
    <h2>Presupuestos</h2>
    <?php if (!$presupuestos): ?><p class="vacio">Ninguno todavía.</p><?php else: ?>
    <div class="tabla__desliza">
      <table class="tabla tabla--simple">
        <thead><tr><th scope="col">Número</th><th scope="col">Fecha</th><th scope="col" class="col-sec">Concepto</th><th scope="col">Estado</th><th scope="col" class="num">Total</th></tr></thead>
        <tbody>
          <?php foreach ($presupuestos as $pr): ?>
            <tr>
              <td class="nowrap"><a href="<?= e(url('/presupuestos/' . $pr['id'])) ?>"><?= e($pr['numero']) ?></a></td>
              <td class="nowrap"><?= e(fecha($pr['fecha'])) ?></td>
              <td class="col-sec"><?= e($pr['info_concepto']) ?></td>
              <td><span class="estado estado--doc-<?= e($pr['estado']) ?>"><?= e(ESTADOS_DOC[$pr['estado']] ?? $pr['estado']) ?></span></td>
              <td class="num nowrap"><?= e(euros($pr['total'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="ayuda">Importes sin IVA.</p>
    <?php endif; ?>
    <h2>Propuestas</h2>
    <?php if (!$propuestas): ?><p class="vacio">Ninguna todavía.</p><?php endif; ?>
    <ul class="lista">
      <?php foreach ($propuestas as $pp): ?>
        <li class="lista__fila">
          <a class="lista__enlace" href="<?= e(url('/propuestas/' . $pp['id'])) ?>">
            <span class="lista__titulo"><?= e($pp['nombre']) ?> <span class="estado estado--doc-<?= e($pp['estado']) ?>"><?= e(ESTADO_PROPUESTA[$pp['estado']]) ?></span></span>
            <span class="lista__meta"><?= e(fecha($pp['fecha'])) ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if ($esCliente): ?>
    <div class="acciones">
      <a class="boton boton--borde" href="<?= e(url('/presupuestos/nuevo?cliente=' . $c['id'])) ?>"><?= icono('mas') ?><span>Presupuesto</span></a>
      <a class="boton boton--borde" href="<?= e(url('/propuestas/nueva?cliente=' . $c['id'])) ?>"><?= icono('mas') ?><span>Propuesta</span></a>
    </div>
    <?php endif; ?>
  </section>
</div>

<div class="ficha__parte" id="notas" data-pestana="notas">
<section class="tarjeta">
  <h2>Notas</h2>
  <p class="ayuda">Los enlaces y accesos del cliente van aquí. Puedes unir cada nota a un proyecto.</p>
  <form method="post" action="<?= e(url('/clientes/' . $c['id'] . '/notas')) ?>" class="formulario">
    <?= campo_csrf() ?>
    <div class="campo"><label for="nn-t">Nueva nota</label><textarea id="nn-t" name="texto" rows="3" required></textarea></div>
    <div class="formulario--linea formulario">
      <div class="campo"><label for="nn-p">Proyecto</label><select id="nn-p" name="proyecto_id"><?= opciones($opcionesProyecto, '') ?></select></div>
      <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Guardar nota</span></button></div>
    </div>
  </form>
  <ul class="notas">
    <?php foreach ($notas as $n): ?>
      <li class="nota" id="nota-<?= (int) $n['id'] ?>">
        <details class="editable">
          <summary>
            <span class="nota__texto"><?= nl2br(e($n['texto'])) ?></span>
            <span class="lista__meta"><?= e(fecha($n['creada'])) ?><?= $n['proyecto_nombre'] ? ' · ' . e($n['proyecto_nombre']) : '' ?></span>
            <span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span>
          </summary>
          <form method="post" action="<?= e(url('/notas/' . $n['id'])) ?>" class="formulario">
            <?= campo_csrf() ?>
            <div class="campo"><label for="nt<?= $n['id'] ?>">Texto</label><textarea id="nt<?= $n['id'] ?>" name="texto" rows="4" required><?= e($n['texto']) ?></textarea></div>
            <div class="formulario formulario--linea">
              <div class="campo"><label for="np<?= $n['id'] ?>">Proyecto</label><select id="np<?= $n['id'] ?>" name="proyecto_id"><?= opciones($opcionesProyecto, $n['proyecto_id']) ?></select></div>
              <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
            </div>
          </form>
          <div class="acciones"><?= boton_accion('/notas/' . $n['id'] . '/borrar', 'Borrar nota', 'papelera', '¿Borrar esta nota?', 'boton boton--peligro') ?></div>
        </details>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

</div>

<div class="ficha__parte" id="archivos" data-pestana="archivos">
<section class="tarjeta" id="documentos">
  <h2>Archivos</h2>
  <p class="ayuda">Contratos, facturas, entregas y PDF de presupuestos y propuestas. Se guardan en el servidor de la app.</p>
  <?php if (!$documentos): ?><p class="vacio">Sin documentos.</p><?php endif; ?>
  <ul class="lista">
    <?php foreach ($documentos as $d): ?>
      <li class="lista__fila">
        <details class="editable">
          <summary>
            <span class="tipo-icono"><?= icono('documento') ?></span>
            <span class="tarea__cuerpo">
              <span class="lista__titulo"><?= e($d['nombre']) ?></span>
              <span class="lista__meta"><?= e(TIPOS_DOCUMENTO[$d['tipo']] ?? $d['tipo']) ?> · <?= e(fecha($d['fecha'])) ?><?= $d['estado'] ? ' · ' . e($d['estado']) : '' ?><?= $d['proyecto_nombre'] ? ' · ' . e($d['proyecto_nombre']) : '' ?> · <?= e(tamano_legible((int) $d['tamano'])) ?></span>
            </span>
            <span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span>
          </summary>
          <form method="post" action="<?= e(url('/documentos/' . $d['id'])) ?>" class="formulario formulario--linea">
            <?= campo_csrf() ?>
            <div class="campo"><label for="dn<?= $d['id'] ?>">Nombre</label><input id="dn<?= $d['id'] ?>" name="nombre" maxlength="190" value="<?= e($d['nombre']) ?>"></div>
            <div class="campo"><label for="dt<?= $d['id'] ?>">Tipo</label><select id="dt<?= $d['id'] ?>" name="tipo"><?= opciones(TIPOS_DOCUMENTO, $d['tipo']) ?></select></div>
            <div class="campo"><label for="df<?= $d['id'] ?>">Fecha</label><input id="df<?= $d['id'] ?>" type="date" name="fecha" value="<?= e($d['fecha']) ?>"></div>
            <div class="campo"><label for="de<?= $d['id'] ?>">Estado</label><input id="de<?= $d['id'] ?>" name="estado" list="estados-doc" maxlength="40" value="<?= e($d['estado']) ?>"></div>
            <div class="campo"><label for="dp<?= $d['id'] ?>">Proyecto</label><select id="dp<?= $d['id'] ?>" name="proyecto_id"><?= opciones($opcionesProyecto, $d['proyecto_id']) ?></select></div>
            <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
          </form>
          <div class="acciones"><?= boton_accion('/documentos/' . $d['id'] . '/borrar', 'Borrar documento', 'papelera', '¿Borrar «' . $d['nombre'] . '» y su archivo?', 'boton boton--peligro') ?></div>
        </details>
        <a class="boton boton--borde" href="<?= e(url('/documentos/' . $d['id'] . '/descargar')) ?>" target="_blank" rel="noopener">Abrir</a>
      </li>
    <?php endforeach; ?>
  </ul>
  <datalist id="estados-doc"><?php foreach (ESTADOS_DOCUMENTO as $ed): ?><option value="<?= e($ed) ?>"><?php endforeach; ?></datalist>
  <details class="anadir">
    <summary class="boton boton--borde"><?= icono('mas') ?><span>Subir documento</span></summary>
    <form method="post" action="<?= e(url('/clientes/' . $c['id'] . '/documentos')) ?>" enctype="multipart/form-data" class="formulario">
      <?= campo_csrf() ?>
      <div class="campo"><label for="nd-a">Archivo</label><input id="nd-a" type="file" name="archivo" required></div>
      <div class="rejilla">
        <div class="campo"><label for="nd-n">Nombre</label><input id="nd-n" name="nombre" maxlength="190" placeholder="Si lo dejas vacío, el del archivo"></div>
        <div class="campo"><label for="nd-t">Tipo</label><select id="nd-t" name="tipo"><?= opciones(TIPOS_DOCUMENTO, 'contrato') ?></select></div>
        <div class="campo"><label for="nd-f">Fecha</label><input id="nd-f" type="date" name="fecha" value="<?= date('Y-m-d') ?>"></div>
        <div class="campo"><label for="nd-e">Estado</label><input id="nd-e" name="estado" list="estados-doc" maxlength="40"></div>
        <div class="campo"><label for="nd-p">Proyecto</label><select id="nd-p" name="proyecto_id"><?= opciones($opcionesProyecto, '') ?></select></div>
      </div>
      <p class="ayuda">Máximo 50 MB (o lo que permita el servidor: <?= e(ini_get('upload_max_filesize')) ?>).</p>
      <div class="acciones"><button class="boton boton--principal" type="submit">Subir</button></div>
    </form>
  </details>
</section>

</div>

<div class="ficha__parte" id="datos" data-pestana="datos">
<form method="post" action="<?= e(url('/clientes/' . $c['id'])) ?>" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <h2>Datos del contacto</h2>
  <?php require __DIR__ . '/_datos.php'; ?>
  <?= campo('notas', 'Notas generales', $c['notas'], $errores, 'textarea', 'rows="3"') ?>
  <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
</form>

<section class="tarjeta tarjeta--peligro">
  <h2>Archivar o borrar</h2>
  <p class="ayuda">Archivar lo quita de la lista sin perder nada. Solo se puede borrar un contacto sin proyectos, presupuestos ni propuestas.</p>
  <div class="acciones">
    <?= boton_accion('/clientes/' . $c['id'] . '/archivar', (int) $c['archivado'] ? 'Recuperar contacto' : 'Archivar contacto') ?>
    <?php if (!$proyectos && !$presupuestos && !$propuestas): ?>
      <?= boton_accion('/clientes/' . $c['id'] . '/borrar', 'Borrar contacto', 'papelera', '¿Borrar «' . $c['nombre_comercial'] . '» con sus contactos, notas y documentos? No se puede deshacer.', 'boton boton--peligro') ?>
    <?php endif; ?>
  </div>
</section>
</div>
