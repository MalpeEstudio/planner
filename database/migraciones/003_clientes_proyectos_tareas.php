<?php
// Fase 2: clientes (contactos, redes, notas, documentos), proyectos con sus servicios,
// tareas y subtareas, y tareas recurrentes del tipo Propio.
// Deja previstos campos de fases posteriores (presupuesto de origen, huecos, gasto asociado).
return function (PDO $pdo): void {
    $motor = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $sql = [];

    $sql[] = "CREATE TABLE IF NOT EXISTS clientes (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre_comercial VARCHAR(190) NOT NULL,
        razon_social VARCHAR(190) NOT NULL DEFAULT '',
        nif VARCHAR(30) NOT NULL DEFAULT '',
        direccion TEXT NULL,
        web VARCHAR(190) NOT NULL DEFAULT '',
        notas TEXT NULL,
        recurrente TINYINT(1) NOT NULL DEFAULT 0,
        archivado TINYINT(1) NOT NULL DEFAULT 0,
        creado DATETIME NOT NULL,
        actualizado DATETIME NULL,
        INDEX (nombre_comercial)
    ) $motor";

    $sql[] = "CREATE TABLE IF NOT EXISTS cliente_contactos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        cliente_id INT UNSIGNED NOT NULL,
        nombre VARCHAR(190) NOT NULL,
        cargo VARCHAR(120) NOT NULL DEFAULT '',
        telefono VARCHAR(40) NOT NULL DEFAULT '',
        correo VARCHAR(190) NOT NULL DEFAULT '',
        orden INT NOT NULL DEFAULT 0,
        FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
    ) $motor";

    $sql[] = "CREATE TABLE IF NOT EXISTS cliente_redes (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        cliente_id INT UNSIGNED NOT NULL,
        plataforma VARCHAR(60) NOT NULL,
        enlace VARCHAR(255) NOT NULL,
        orden INT NOT NULL DEFAULT 0,
        FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
    ) $motor";

    // Estados de proyecto: ver ESTADOS_PROYECTO en app/proyectos.php.
    // presupuesto_id / propuesta_id: origen, se enlazarán en las fases 5 y 6.
    $sql[] = "CREATE TABLE IF NOT EXISTS proyectos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(190) NOT NULL,
        cliente_id INT UNSIGNED NULL,
        tipo_proyecto_id INT UNSIGNED NOT NULL,
        estado VARCHAR(30) NOT NULL DEFAULT 'por_empezar',
        fecha_inicio DATE NULL,
        fecha_entrega DATE NULL,
        notas TEXT NULL,
        presupuesto_id INT UNSIGNED NULL,
        propuesta_id INT UNSIGNED NULL,
        terminado_en DATETIME NULL,
        estado_cambiado DATETIME NULL,
        creado DATETIME NOT NULL,
        actualizado DATETIME NULL,
        INDEX (estado),
        FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE RESTRICT,
        FOREIGN KEY (tipo_proyecto_id) REFERENCES tipos_proyecto(id)
    ) $motor";

    // Copia del servicio dentro del proyecto: editar el servicio después no le afecta.
    // valores: JSON con los datos (páginas, fotos...) usados al crear las tareas.
    $sql[] = "CREATE TABLE IF NOT EXISTS proyecto_servicios (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        proyecto_id INT UNSIGNED NOT NULL,
        servicio_id INT UNSIGNED NULL,
        nombre VARCHAR(190) NOT NULL,
        tipo_proyecto_id INT UNSIGNED NOT NULL,
        importe DECIMAL(10,2) NULL,
        valores TEXT NULL,
        gasto_asociado TINYINT(1) NOT NULL DEFAULT 0,
        orden INT NOT NULL DEFAULT 0,
        FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE CASCADE,
        FOREIGN KEY (servicio_id) REFERENCES servicios(id) ON DELETE SET NULL,
        FOREIGN KEY (tipo_proyecto_id) REFERENCES tipos_proyecto(id)
    ) $motor";

    // Reglas de repetición de las tareas del tipo Propio.
    // regla: laborable | semanal (dia_semana 1-7) | anual (fechas 'MM-DD,MM-DD', ajuste anterior|siguiente).
    $sql[] = "CREATE TABLE IF NOT EXISTS recurrencias (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        proyecto_id INT UNSIGNED NOT NULL,
        nombre VARCHAR(190) NOT NULL,
        descripcion TEXT NULL,
        tipo_tarea_id INT UNSIGNED NOT NULL,
        minutos INT UNSIGNED NOT NULL DEFAULT 15,
        regla VARCHAR(20) NOT NULL,
        dia_semana TINYINT UNSIGNED NULL,
        fechas VARCHAR(255) NULL,
        ajuste VARCHAR(10) NULL,
        activa TINYINT(1) NOT NULL DEFAULT 1,
        desde DATE NOT NULL,
        generada_hasta DATE NULL,
        orden INT NOT NULL DEFAULT 0,
        FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE CASCADE,
        FOREIGN KEY (tipo_tarea_id) REFERENCES tipos_tarea(id)
    ) $motor";

    // estado: por_hacer | en_curso | hecha. prioridad: ver PRIORIDADES.
    // fecha: día en que toca (recurrentes, fecha fija). hora: solo en fecha fija y llamadas.
    // inicio_previsto / fin_previsto: hueco asignado (fase 3).
    $sql[] = "CREATE TABLE IF NOT EXISTS tareas (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        proyecto_id INT UNSIGNED NOT NULL,
        proyecto_servicio_id INT UNSIGNED NULL,
        plantilla_tarea_id INT UNSIGNED NULL,
        recurrencia_id INT UNSIGNED NULL,
        nombre VARCHAR(190) NOT NULL,
        tipo_tarea_id INT UNSIGNED NOT NULL,
        estado VARCHAR(20) NOT NULL DEFAULT 'por_hacer',
        prioridad VARCHAR(20) NOT NULL DEFAULT 'normal',
        minutos_estimados INT UNSIGNED NOT NULL DEFAULT 0,
        fecha DATE NULL,
        hora TIME NULL,
        notas TEXT NULL,
        inicio_previsto DATETIME NULL,
        fin_previsto DATETIME NULL,
        es_llamadas TINYINT(1) NOT NULL DEFAULT 0,
        orden INT NOT NULL DEFAULT 0,
        hecha_en DATETIME NULL,
        creada DATETIME NOT NULL,
        actualizada DATETIME NULL,
        INDEX (estado),
        INDEX (fecha),
        UNIQUE (recurrencia_id, fecha),
        FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE CASCADE,
        FOREIGN KEY (proyecto_servicio_id) REFERENCES proyecto_servicios(id) ON DELETE SET NULL,
        FOREIGN KEY (plantilla_tarea_id) REFERENCES plantilla_tareas(id) ON DELETE SET NULL,
        FOREIGN KEY (recurrencia_id) REFERENCES recurrencias(id) ON DELETE SET NULL,
        FOREIGN KEY (tipo_tarea_id) REFERENCES tipos_tarea(id)
    ) $motor";

    // minutos: solo para las llamadas cortas dentro de la tarea «Llamadas».
    $sql[] = "CREATE TABLE IF NOT EXISTS subtareas (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        tarea_id INT UNSIGNED NOT NULL,
        texto VARCHAR(255) NOT NULL,
        hecha TINYINT(1) NOT NULL DEFAULT 0,
        genera_documento TINYINT(1) NOT NULL DEFAULT 0,
        minutos INT UNSIGNED NULL,
        orden INT NOT NULL DEFAULT 0,
        FOREIGN KEY (tarea_id) REFERENCES tareas(id) ON DELETE CASCADE
    ) $motor";

    $sql[] = "CREATE TABLE IF NOT EXISTS cliente_notas (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        cliente_id INT UNSIGNED NOT NULL,
        proyecto_id INT UNSIGNED NULL,
        texto TEXT NOT NULL,
        creada DATETIME NOT NULL,
        actualizada DATETIME NULL,
        FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
        FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE SET NULL
    ) $motor";

    $sql[] = "CREATE TABLE IF NOT EXISTS cliente_documentos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        cliente_id INT UNSIGNED NOT NULL,
        proyecto_id INT UNSIGNED NULL,
        nombre VARCHAR(190) NOT NULL,
        tipo VARCHAR(40) NOT NULL,
        fecha DATE NOT NULL,
        estado VARCHAR(40) NOT NULL DEFAULT '',
        archivo VARCHAR(190) NOT NULL,
        nombre_original VARCHAR(255) NOT NULL,
        mime VARCHAR(120) NOT NULL,
        tamano INT UNSIGNED NOT NULL,
        subido DATETIME NOT NULL,
        FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
        FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE SET NULL
    ) $motor";

    foreach ($sql as $s) {
        $pdo->exec($s);
    }

    // Proyecto Propio y sus tareas recurrentes (tabla del brief).
    $propio = (int) $pdo->query("SELECT id FROM tipos_proyecto WHERE clave = 'propio'")->fetchColumn();
    if ($propio && (int) $pdo->query('SELECT COUNT(*) FROM proyectos WHERE tipo_proyecto_id = ' . $propio)->fetchColumn() === 0) {
        $st = $pdo->prepare("INSERT INTO proyectos (nombre, tipo_proyecto_id, estado, creado) VALUES ('Malpe (tareas propias)', ?, 'en_curso', NOW())");
        $st->execute([$propio]);
        $proyecto = (int) $pdo->lastInsertId();
        $tipos = $pdo->query('SELECT clave, id FROM tipos_tarea WHERE clave IS NOT NULL')->fetchAll(PDO::FETCH_KEY_PAIR);
        $admin = $tipos['administrativa'] ?? $tipos['trabajo'];
        $hoy = date('Y-m-d');
        $ins = $pdo->prepare('INSERT INTO recurrencias (proyecto_id, nombre, descripcion, tipo_tarea_id, minutos, regla, dia_semana, fechas, ajuste, desde, orden) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $filas = [
            ['Revisar presupuestos enviados', null, 15, 'laborable', null, null, null],
            ['Seguimiento a clientes', null, 15, 'laborable', null, null, null],
            ['Recopilar facturas', null, 30, 'semanal', 5, null, null],
            ['Subir facturas', null, 15, 'semanal', 5, null, null],
            ['Enviar facturas para cobro', null, 30, 'semanal', 5, null, null],
            ['Solicitar facturas', 'Pedir las facturas de gastos que falten.', 30, 'anual', null, '03-29,06-29,09-29,12-29', 'anterior'],
            ['Enviar facturas a la gestoría', 'Mandar todas las facturas, de gastos e ingresos.', 30, 'anual', null, '04-01,07-01,10-01,01-01', 'siguiente'],
        ];
        foreach ($filas as $i => $f) {
            $ins->execute([$proyecto, $f[0], $f[1], $admin, $f[2], $f[3], $f[4], $f[5], $f[6], $hoy, $i + 1]);
        }
    }
};
