<?php
declare(strict_types=1);

/* ---------- Instalación (solo mientras no exista ninguna usuaria) ---------- */

function instalar_ver(): void
{
    if (instalada()) {
        redirigir('/entrar');
    }
    $errorBd = null;
    try {
        bd();
    } catch (PDOException $e) {
        $errorBd = 'No se puede conectar con la base de datos. Revisa los datos de config.php. (' . $e->getMessage() . ')';
    }
    vista('instalar', ['titulo' => 'Instalar', 'errorBd' => $errorBd, 'errores' => errores_formulario()], 'layout_simple');
}

function instalar_guardar(): void
{
    if (instalada()) {
        redirigir('/entrar');
    }
    $usuario = entrada('usuario');
    $clave = (string) ($_POST['clave'] ?? '');
    $errores = [];
    if (!preg_match('/^[\p{L}\d._@-]{3,80}$/u', $usuario)) {
        $errores['usuario'] = 'Entre 3 y 80 caracteres, sin espacios.';
    }
    if ($msg = validar_clave($clave, $usuario)) {
        $errores['clave'] = $msg;
    }
    if ($clave !== (string) ($_POST['clave2'] ?? '')) {
        $errores['clave2'] = 'Las dos contraseñas no coinciden.';
    }
    if ($errores) {
        unset($_POST['clave'], $_POST['clave2']);
        recordar_formulario($errores);
        redirigir('/instalar');
    }
    migrar();
    // Comprobación dentro de la misma petición por si dos instalaciones coinciden.
    if (instalada()) {
        redirigir('/entrar');
    }
    insertar('usuarias', ['usuario' => $usuario, 'hash' => password_hash($clave, PASSWORD_DEFAULT), 'creada' => date('Y-m-d H:i:s')]);
    intentar_entrar($usuario, $clave);
    aviso('Instalación terminada. Empieza por el perfil de empresa.');
    redirigir('/perfil');
}

/* ---------- Entrar y salir ---------- */

function entrar_ver(): void
{
    if (!instalada()) {
        redirigir('/instalar');
    }
    if (usuaria_actual()) {
        redirigir('/');
    }
    vista('entrar', ['titulo' => 'Entrar', 'errores' => errores_formulario()], 'layout_simple');
}

function entrar_enviar(): void
{
    if (demasiados_intentos()) {
        recordar_formulario(['general' => 'Demasiados intentos fallidos. Espera 15 minutos y vuelve a probar.']);
        redirigir('/entrar');
    }
    $usuario = entrada('usuario');
    if (!intentar_entrar($usuario, (string) ($_POST['clave'] ?? ''))) {
        unset($_POST['clave']);
        recordar_formulario(['general' => 'Usuario o contraseña incorrectos.']);
        redirigir('/entrar');
    }
    $volver = $_SESSION['volver_a'] ?? '/';
    unset($_SESSION['volver_a']);
    $base = rtrim((string) config('ruta_base', ''), '/');
    // Solo rutas internas.
    if (!is_string($volver) || !str_starts_with($volver, '/') || str_starts_with($volver, '//')) {
        $volver = '/';
    }
    if ($base !== '' && str_starts_with($volver, $base)) {
        $volver = substr($volver, strlen($base)) ?: '/';
    }
    redirigir($volver);
}

function salir_enviar(): void
{
    salir();
    redirigir('/entrar');
}

/* ---------- Hoy (en la fase 1 solo muestra la jornada; el plan del día llega en la fase 3) ---------- */

function hoy_ver(): void
{
    $hoy = ahora();
    $horario = horario_laboral();
    $tramos = $horario[(int) $hoy->format('N')];
    $perfilVacio = trim((string) valor('SELECT nombre_comercial FROM perfil_empresa WHERE id = 1')) === '';
    $hoyIso = $hoy->format('Y-m-d');
    $base = 'SELECT t.*, tt.nombre AS tipo_nombre, tt.icono AS tipo_icono, p.nombre AS proyecto_nombre,
            c.nombre_comercial AS cliente_nombre,
            (SELECT COUNT(*) FROM subtareas s WHERE s.tarea_id = t.id) AS n_sub,
            (SELECT COUNT(*) FROM subtareas s WHERE s.tarea_id = t.id AND s.hecha = 1) AS n_sub_hechas
        FROM tareas t
        JOIN tipos_tarea tt ON tt.id = t.tipo_tarea_id
        JOIN proyectos p ON p.id = t.proyecto_id
        LEFT JOIN clientes c ON c.id = p.cliente_id ';
    $orden = " ORDER BY FIELD(t.prioridad, 'urgente', 'alta', 'normal', 'baja'), t.hora IS NULL, t.hora, t.id";
    $enCurso = filas($base . "WHERE t.estado = 'en_curso'" . $orden);
    $atrasadas = filas($base . "WHERE t.estado = 'por_hacer' AND t.fecha < ?" . str_replace('ORDER BY', 'ORDER BY t.fecha,', $orden), [$hoyIso]);
    $deHoy = filas($base . "WHERE t.estado = 'por_hacer' AND t.fecha = ?" . $orden, [$hoyIso]);
    $hechasHoy = (int) valor("SELECT COUNT(*) FROM tareas WHERE estado = 'hecha' AND DATE(hecha_en) = ?", [$hoyIso]);
    $activos = "'" . implode("','", ESTADOS_ACTIVOS) . "'";
    $entregas = filas("SELECT p.id, p.nombre, p.fecha_entrega, p.estado, c.nombre_comercial AS cliente_nombre
        FROM proyectos p LEFT JOIN clientes c ON c.id = p.cliente_id
        WHERE p.fecha_entrega IS NOT NULL AND p.estado IN ($activos) AND p.fecha_entrega <= ?
        ORDER BY p.fecha_entrega", [$hoy->modify('+14 days')->format('Y-m-d')]);
    vista('hoy', [
        'titulo' => 'Hoy',
        'seccion' => 'hoy',
        'hoy' => $hoy,
        'hoyIso' => $hoyIso,
        'tramos' => $tramos,
        'minutosHoy' => minutos_tramos($tramos),
        'perfilVacio' => $perfilVacio,
        'enCurso' => $enCurso,
        'atrasadas' => $atrasadas,
        'deHoy' => $deHoy,
        'hechasHoy' => $hechasHoy,
        'entregas' => $entregas,
        'hayProyectos' => (bool) valor("SELECT COUNT(*) FROM proyectos WHERE cliente_id IS NOT NULL"),
    ]);
}
