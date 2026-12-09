<header class="cabecera">
  <div>
    <h1><?= e(fecha_larga($hoy)) ?></h1>
    <p class="subtitulo">
      <?php if ($tramos): ?>
        Jornada <?= e(implode(' y ', array_map(fn ($t) => hora($t['inicio']) . '–' . hora($t['fin']), $tramos))) ?> · <?= e(formato_horas($minutosHoy)) ?>
      <?php else: ?>
        Hoy no es día laborable según tu horario.
      <?php endif; ?>
    </p>
  </div>
</header>

<?php if ($perfilVacio): ?>
<section class="tarjeta tarjeta--aviso">
  <h2>Primer paso: el perfil de empresa</h2>
  <p>Los presupuestos y propuestas tomarán de ahí el nombre, el NIF, los logos y las cuentas bancarias.</p>
  <p><a class="boton boton--principal" href="<?= e(url('/perfil')) ?>">Completar el perfil</a></p>
</section>
<?php endif; ?>

<section class="tarjeta">
  <h2>Qué hay en esta versión</h2>
  <p>Esta es la fase 1 (base). Ya puedes:</p>
  <ul class="lista-simple">
    <li><a href="<?= e(url('/servicios')) ?>">Revisar y ajustar los servicios</a> y sus plantillas de tareas (<?= $numServicios ?> activos).</li>
    <li><a href="<?= e(url('/perfil')) ?>">Rellenar el perfil de empresa</a>, con logos y cuentas bancarias.</li>
    <li><a href="<?= e(url('/ajustes')) ?>">Ajustar el horario laboral</a>, los formatos y los umbrales del semáforo.</li>
    <li><a href="<?= e(url('/tipos-tarea')) ?>">Crear tipos de tarea propios</a>.</li>
  </ul>
  <p class="ayuda">El plan del día, el cronómetro y el calendario llegan en la fase 3. Clientes, proyectos y tareas, en la fase 2.</p>
</section>
