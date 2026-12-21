<?php
declare(strict_types=1);

function ajustes_ver(): void
{
    $pendientes = [];
    try {
        $pendientes = array_keys(migraciones_pendientes());
    } catch (Throwable) {
    }
    vista('ajustes/ver', [
        'titulo' => 'Ajustes',
        'seccion' => 'ajustes',
        'horario' => horario_laboral(),
        'errores' => errores_formulario(),
        'pendientes' => $pendientes,
    ]);
}

function ajustes_guardar(): void
{
    $errores = [];
    $formatoFecha = entrada('formato_fecha');
    $formatoHora = entrada('formato_hora');
    $semana = entrada('semana_empieza');
    if (!isset(FORMATOS_FECHA[$formatoFecha])) {
        $errores['formato_fecha'] = 'Formato no válido.';
    }
    if (!in_array($formatoHora, ['24', '12'], true)) {
        $errores['formato_hora'] = 'Formato no válido.';
    }
    if (!in_array($semana, ['lunes', 'domingo'], true)) {
        $errores['semana_empieza'] = 'Elige lunes o domingo.';
    }

    $num = fn (string $k) => str_replace(',', '.', entrada($k));
    $verdeCerca = $num('semaforo_verde_cerca');
    $verdeLejos = $num('semaforo_verde_lejos');
    $amarillo = $num('semaforo_amarillo');
    foreach (['semaforo_verde_cerca' => $verdeCerca, 'semaforo_verde_lejos' => $verdeLejos, 'semaforo_amarillo' => $amarillo] as $k => $v) {
        if (!is_numeric($v) || (float) $v <= 0 || (float) $v > 5) {
            $errores[$k] = 'Un número entre 0 y 5, con decimales.';
        }
    }
    if (empty($errores['semaforo_amarillo']) && (is_numeric($verdeCerca) && (float) $verdeCerca > (float) $amarillo || is_numeric($verdeLejos) && (float) $verdeLejos > (float) $amarillo)) {
        $errores['semaforo_amarillo'] = 'El límite del amarillo no puede ser menor que los del verde.';
    }

    $enteros = [
        'semaforo_dias_cerca' => [0, 60],
        'margen_diario' => [0, 50],
        'aviso_tarea_min' => [0, 240],
        'aviso_llamada_min' => [0, 240],
        'aviso_dias_sin_avanzar' => [1, 60],
        'aviso_dias_esperando_pago' => [1, 90],
        'aviso_dias_revision_cliente' => [1, 90],
    ];
    foreach ($enteros as $k => [$min, $max]) {
        $v = entrada($k);
        if (!ctype_digit($v) || (int) $v < $min || (int) $v > $max) {
            $errores[$k] = "Un número entero entre $min y $max.";
        }
    }

    $costeHora = $num('coste_hora') === '' ? '0' : $num('coste_hora');
    if (!is_numeric($costeHora) || (float) $costeHora < 0 || (float) $costeHora > 1000) {
        $errores['coste_hora'] = 'Un número entre 0 y 1000, por ejemplo 22,50.';
    }

    $festivos = [];
    foreach (preg_split('/[\s,;]+/', entrada('festivos'), -1, PREG_SPLIT_NO_EMPTY) as $f) {
        if (preg_match('#^(\d{1,2})/(\d{1,2})$#', $f, $m) && checkdate((int) $m[2], (int) $m[1], 2024)) {
            $festivos[] = sprintf('%02d-%02d', $m[2], $m[1]);
        } else {
            $errores['festivos'] = 'No entiendo «' . $f . '». Escribe cada fecha como día/mes, por ejemplo 6/1.';
            break;
        }
    }
    $festivos = array_unique($festivos);
    sort($festivos);

    if ($errores) {
        recordar_formulario($errores);
        aviso('Revisa los campos marcados.', 'error');
        redirigir('/ajustes');
    }

    guardar_ajuste('formato_fecha', $formatoFecha);
    guardar_ajuste('formato_hora', $formatoHora);
    guardar_ajuste('semana_empieza', $semana);
    guardar_ajuste('festivos', implode(',', $festivos));
    guardar_ajuste('semaforo_verde_cerca', (string) (float) $verdeCerca);
    guardar_ajuste('semaforo_verde_lejos', (string) (float) $verdeLejos);
    guardar_ajuste('semaforo_amarillo', (string) (float) $amarillo);
    foreach (array_keys($enteros) as $k) {
        guardar_ajuste($k, (string) (int) entrada($k));
    }
    guardar_ajuste('coste_hora', (string) round((float) $costeHora, 2));
    guardar_ajuste('mensajes_breves', entrada_bool('mensajes_breves') ? '1' : '0');
    guardar_ajuste('confeti', entrada_bool('confeti') ? '1' : '0');
    aviso('Ajustes guardados.');
    redirigir('/ajustes');
}

/**
 * El formulario envía tramos[dia][i][inicio|fin]. Un tramo vacío se ignora.
 * Valida que fin > inicio y que los tramos de un día no se solapen.
 */
function horario_guardar(): void
{
    $tramos = $_POST['tramos'] ?? [];
    $limpios = [];
    $errores = [];
    foreach (range(1, 7) as $dia) {
        $delDia = [];
        foreach ((array) ($tramos[$dia] ?? []) as $t) {
            $ini = trim((string) ($t['inicio'] ?? ''));
            $fin = trim((string) ($t['fin'] ?? ''));
            if ($ini === '' && $fin === '') {
                continue;
            }
            if (!preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $ini) || !preg_match('/^([01]?\d|2[0-3]):[0-5]\d$|^24:00$/', $fin)) {
                $errores[] = DIAS_SEMANA[$dia] . ': escribe las horas como 9:00.';
                continue;
            }
            $ini = str_pad($ini, 5, '0', STR_PAD_LEFT);
            $fin = str_pad($fin, 5, '0', STR_PAD_LEFT);
            if ($fin <= $ini) {
                $errores[] = DIAS_SEMANA[$dia] . ": el tramo {$ini}–{$fin} termina antes de empezar.";
                continue;
            }
            $delDia[] = [$ini, $fin === '24:00' ? '23:59' : $fin];
        }
        usort($delDia, fn ($a, $b) => strcmp($a[0], $b[0]));
        for ($i = 1; $i < count($delDia); $i++) {
            if ($delDia[$i][0] < $delDia[$i - 1][1]) {
                $errores[] = DIAS_SEMANA[$dia] . ': hay tramos que se solapan.';
                break;
            }
        }
        $limpios[$dia] = $delDia;
    }
    if ($errores) {
        aviso(implode(' ', array_unique($errores)), 'error');
        redirigir('/ajustes#horario');
    }
    transaccion(function () use ($limpios) {
        consulta('DELETE FROM horario_laboral');
        foreach ($limpios as $dia => $ts) {
            foreach ($ts as [$ini, $fin]) {
                insertar('horario_laboral', ['dia_semana' => $dia, 'inicio' => $ini, 'fin' => $fin]);
            }
        }
    });
    aviso('Horario guardado.');
    redirigir('/ajustes#horario');
}

function clave_cambiar(): void
{
    $u = fila('SELECT * FROM usuarias WHERE id = ?', [usuaria_actual()['id']]);
    $actual = (string) ($_POST['actual'] ?? '');
    $nueva = (string) ($_POST['nueva'] ?? '');
    if (!password_verify($actual, $u['hash'])) {
        aviso('La contraseña actual no es correcta.', 'error');
        redirigir('/ajustes#acceso');
    }
    if ($msg = validar_clave($nueva, $u['usuario'])) {
        aviso($msg, 'error');
        redirigir('/ajustes#acceso');
    }
    if ($nueva !== (string) ($_POST['nueva2'] ?? '')) {
        aviso('Las dos contraseñas nuevas no coinciden.', 'error');
        redirigir('/ajustes#acceso');
    }
    consulta('UPDATE usuarias SET hash = ? WHERE id = ?', [password_hash($nueva, PASSWORD_DEFAULT), $u['id']]);
    session_regenerate_id(true);
    aviso('Contraseña cambiada.');
    redirigir('/ajustes#acceso');
}

/** Aplica migraciones pendientes tras subir una versión nueva (sin necesidad de SSH). */
function actualizar_bd(): void
{
    $hechas = migrar();
    aviso($hechas ? 'Base de datos actualizada: ' . implode(', ', $hechas) . '.' : 'La base de datos ya estaba al día.');
    redirigir('/ajustes#mantenimiento');
}
