<?php
// Fase 1: acceso, ajustes, horario, perfil de empresa, tipos de proyecto y de tarea, servicios y plantillas.
// CREATE TABLE IF NOT EXISTS permite repetirla si falló a mitad.
return function (PDO $pdo): void {
    $motor = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $sql = [];

    $sql[] = "CREATE TABLE IF NOT EXISTS usuarias (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        usuario VARCHAR(80) NOT NULL UNIQUE,
        hash VARCHAR(255) NOT NULL,
        creada DATETIME NOT NULL
    ) $motor";

    $sql[] = "CREATE TABLE IF NOT EXISTS intentos_acceso (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NOT NULL,
        momento DATETIME NOT NULL,
        INDEX (ip, momento)
    ) $motor";

    $sql[] = "CREATE TABLE IF NOT EXISTS ajustes (
        clave VARCHAR(80) PRIMARY KEY,
        valor TEXT NOT NULL
    ) $motor";

    // dia_semana: 1 = lunes ... 7 = domingo. Varios tramos por día.
    $sql[] = "CREATE TABLE IF NOT EXISTS horario_laboral (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        dia_semana TINYINT UNSIGNED NOT NULL,
        inicio TIME NOT NULL,
        fin TIME NOT NULL,
        INDEX (dia_semana)
    ) $motor";

    // Perfil de empresa: una sola fila (id = 1).
    $sql[] = "CREATE TABLE IF NOT EXISTS perfil_empresa (
        id TINYINT UNSIGNED PRIMARY KEY,
        nombre_comercial VARCHAR(190) NOT NULL DEFAULT '',
        razon_social VARCHAR(190) NOT NULL DEFAULT '',
        nif VARCHAR(30) NOT NULL DEFAULT '',
        direccion TEXT NULL,
        telefono VARCHAR(40) NOT NULL DEFAULT '',
        correo VARCHAR(190) NOT NULL DEFAULT '',
        web VARCHAR(190) NOT NULL DEFAULT '',
        logo1 VARCHAR(190) NULL,
        logo2 VARCHAR(190) NULL,
        precio_hora DECIMAL(8,2) NOT NULL DEFAULT 50.00,
        validez_dias SMALLINT UNSIGNED NOT NULL DEFAULT 30,
        pago_inicial_pct TINYINT UNSIGNED NOT NULL DEFAULT 40,
        pago_inicial_material_pct TINYINT UNSIGNED NOT NULL DEFAULT 60,
        actualizado DATETIME NULL
    ) $motor";

    $sql[] = "CREATE TABLE IF NOT EXISTS cuentas_bancarias (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        alias VARCHAR(80) NOT NULL,
        iban VARCHAR(42) NOT NULL,
        orden INT NOT NULL DEFAULT 0
    ) $motor";

    // Gráfico, Web, Foto, Vídeo, Propio. `factura` = 0 para Propio (horas no facturables).
    $sql[] = "CREATE TABLE IF NOT EXISTS tipos_proyecto (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        clave VARCHAR(30) NOT NULL UNIQUE,
        nombre VARCHAR(80) NOT NULL,
        factura TINYINT(1) NOT NULL DEFAULT 1,
        orden INT NOT NULL DEFAULT 0
    ) $motor";

    // paso_min: 15 o 5. `clave` identifica los tipos iniciales que la app necesita (llamada, fecha_fija...).
    $sql[] = "CREATE TABLE IF NOT EXISTS tipos_tarea (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        clave VARCHAR(30) NULL UNIQUE,
        nombre VARCHAR(80) NOT NULL,
        icono VARCHAR(30) NOT NULL DEFAULT 'tarea',
        paso_min TINYINT UNSIGNED NOT NULL DEFAULT 15,
        orden INT NOT NULL DEFAULT 0
    ) $motor";

    $sql[] = "CREATE TABLE IF NOT EXISTS servicios (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(190) NOT NULL,
        tipo_proyecto_id INT UNSIGNED NOT NULL,
        descripcion TEXT NULL,
        activo TINYINT(1) NOT NULL DEFAULT 1,
        orden INT NOT NULL DEFAULT 0,
        actualizado DATETIME NULL,
        FOREIGN KEY (tipo_proyecto_id) REFERENCES tipos_proyecto(id)
    ) $motor";

    // Dato del que dependen las horas: páginas, fotos, segundos de vídeo, duración del evento...
    $sql[] = "CREATE TABLE IF NOT EXISTS servicio_parametros (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        servicio_id INT UNSIGNED NOT NULL,
        clave VARCHAR(40) NOT NULL,
        etiqueta VARCHAR(120) NOT NULL,
        unidad VARCHAR(40) NOT NULL DEFAULT '',
        valor_defecto DECIMAL(10,2) NOT NULL DEFAULT 1,
        orden INT NOT NULL DEFAULT 0,
        UNIQUE (servicio_id, clave),
        FOREIGN KEY (servicio_id) REFERENCES servicios(id) ON DELETE CASCADE
    ) $motor";

    // Horas = minutos (fijos) + minutos_por_bloque × (parámetro + unidades_extra) ÷ unidades_por_bloque,
    // redondeado hacia arriba al paso del tipo de tarea. Sin parámetro, solo cuentan los fijos.
    // una_por_unidad: se crea una tarea por cada unidad (p. ej. una por página interior).
    $sql[] = "CREATE TABLE IF NOT EXISTS plantilla_tareas (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        servicio_id INT UNSIGNED NOT NULL,
        nombre VARCHAR(190) NOT NULL,
        tipo_tarea_id INT UNSIGNED NOT NULL,
        minutos INT UNSIGNED NOT NULL DEFAULT 0,
        parametro_id INT UNSIGNED NULL,
        minutos_por_bloque INT UNSIGNED NOT NULL DEFAULT 0,
        unidades_por_bloque INT UNSIGNED NOT NULL DEFAULT 1,
        unidades_extra INT NOT NULL DEFAULT 0,
        una_por_unidad TINYINT(1) NOT NULL DEFAULT 0,
        nombre_unidad VARCHAR(80) NULL,
        notas TEXT NULL,
        orden INT NOT NULL DEFAULT 0,
        FOREIGN KEY (servicio_id) REFERENCES servicios(id) ON DELETE CASCADE,
        FOREIGN KEY (tipo_tarea_id) REFERENCES tipos_tarea(id),
        FOREIGN KEY (parametro_id) REFERENCES servicio_parametros(id) ON DELETE SET NULL
    ) $motor";

    // genera_documento: las marcadas con ✱ (contrato, factura, cobro, documento).
    $sql[] = "CREATE TABLE IF NOT EXISTS plantilla_subtareas (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        plantilla_tarea_id INT UNSIGNED NOT NULL,
        texto VARCHAR(255) NOT NULL,
        genera_documento TINYINT(1) NOT NULL DEFAULT 0,
        orden INT NOT NULL DEFAULT 0,
        FOREIGN KEY (plantilla_tarea_id) REFERENCES plantilla_tareas(id) ON DELETE CASCADE
    ) $motor";

    foreach ($sql as $s) {
        $pdo->exec($s);
    }
};
