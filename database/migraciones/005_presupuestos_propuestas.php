<?php
// Fases 5 y 6: plantillas de documento con sus Términos y condiciones, tipografías subidas,
// presupuestos (con sus líneas) y propuestas (con sus páginas, imágenes y condiciones propias).
return function (PDO $pdo): void {
    $motor = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    // Tipografías subidas por la usuaria (TTF). Las de serie no están en la tabla.
    $pdo->exec("CREATE TABLE IF NOT EXISTS fuentes (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(80) NOT NULL,
        normal VARCHAR(190) NOT NULL,
        negrita VARCHAR(190) NULL,
        subida DATETIME NOT NULL
    ) $motor");

    // fuente_*: clave de serie (helvetica, times, dejavu-sans, dejavu-serif) o «f<id>» para una subida.
    $pdo->exec("CREATE TABLE IF NOT EXISTS plantillas_documento (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(120) NOT NULL,
        logo TINYINT UNSIGNED NOT NULL DEFAULT 1,
        color_principal CHAR(7) NOT NULL DEFAULT '#1F6F5C',
        color_secundario CHAR(7) NOT NULL DEFAULT '#E3F1EC',
        color_texto CHAR(7) NOT NULL DEFAULT '#1B1B1A',
        color_fondo CHAR(7) NOT NULL DEFAULT '#FFFFFF',
        imagen_fondo VARCHAR(190) NULL,
        fuente_titulos VARCHAR(20) NOT NULL DEFAULT 'helvetica',
        fuente_texto VARCHAR(20) NOT NULL DEFAULT 'helvetica',
        cuenta_id INT UNSIGNED NULL,
        archivada TINYINT(1) NOT NULL DEFAULT 0,
        creada DATETIME NOT NULL,
        actualizada DATETIME NULL,
        FOREIGN KEY (cuenta_id) REFERENCES cuentas_bancarias(id) ON DELETE SET NULL
    ) $motor");

    $pdo->exec("CREATE TABLE IF NOT EXISTS plantilla_condiciones (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        plantilla_id INT UNSIGNED NOT NULL,
        texto TEXT NOT NULL,
        orden INT NOT NULL DEFAULT 0,
        FOREIGN KEY (plantilla_id) REFERENCES plantillas_documento(id) ON DELETE CASCADE
    ) $motor");

    // Número PAA-NNN: anio (dos cifras) + secuencia, que empieza en 1 cada año.
    // plan_pago: dos_pagos (pago_inicial_pct al aceptar y el resto al terminar) | mensual | fraccionado.
    // plan_detalle (JSON): en «fraccionado», la lista de pagos; en «mensual», el importe al mes.
    // descuento_pct: descuento parcial sobre todos los servicios. descuento_importe: línea que resta al final.
    $pdo->exec("CREATE TABLE IF NOT EXISTS presupuestos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        numero VARCHAR(12) NOT NULL,
        anio SMALLINT UNSIGNED NOT NULL,
        secuencia SMALLINT UNSIGNED NOT NULL,
        cliente_id INT UNSIGNED NOT NULL,
        proyecto_id INT UNSIGNED NULL,
        plantilla_id INT UNSIGNED NULL,
        cuenta_id INT UNSIGNED NULL,
        fecha DATE NOT NULL,
        estado VARCHAR(20) NOT NULL DEFAULT 'borrador',
        info_concepto VARCHAR(190) NOT NULL DEFAULT '',
        info_fecha VARCHAR(80) NOT NULL DEFAULT '',
        info_lugar VARCHAR(190) NOT NULL DEFAULT '',
        observaciones TEXT NULL,
        descuento_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
        descuento_concepto VARCHAR(190) NOT NULL DEFAULT '',
        descuento_importe DECIMAL(10,2) NOT NULL DEFAULT 0,
        mostrar_total TINYINT(1) NOT NULL DEFAULT 1,
        validez_dias SMALLINT UNSIGNED NOT NULL DEFAULT 30,
        plan_pago VARCHAR(20) NOT NULL DEFAULT 'dos_pagos',
        pago_inicial_pct TINYINT UNSIGNED NOT NULL DEFAULT 40,
        plan_detalle TEXT NULL,
        documento_id INT UNSIGNED NULL,
        estado_cambiado DATETIME NULL,
        aceptado_en DATETIME NULL,
        creado DATETIME NOT NULL,
        actualizado DATETIME NULL,
        UNIQUE KEY (anio, secuencia),
        INDEX (estado),
        FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE RESTRICT,
        FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE SET NULL,
        FOREIGN KEY (plantilla_id) REFERENCES plantillas_documento(id) ON DELETE SET NULL,
        FOREIGN KEY (cuenta_id) REFERENCES cuentas_bancarias(id) ON DELETE SET NULL,
        FOREIGN KEY (documento_id) REFERENCES cliente_documentos(id) ON DELETE SET NULL
    ) $motor");

    // Precio = precio unitario (a mano o personas × horas × €/hora) × cantidad.
    // opcion = 1: alternativa de un servicio; no se suma hasta elegirla al aceptar (elegida = 1).
    $pdo->exec("CREATE TABLE IF NOT EXISTS presupuesto_lineas (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        presupuesto_id INT UNSIGNED NOT NULL,
        servicio_id INT UNSIGNED NULL,
        servicio_nombre VARCHAR(190) NOT NULL DEFAULT '',
        descripcion VARCHAR(255) NOT NULL DEFAULT '',
        notas TEXT NULL,
        calculadora TINYINT(1) NOT NULL DEFAULT 0,
        personas DECIMAL(6,2) NULL,
        horas DECIMAL(8,2) NULL,
        precio_hora DECIMAL(8,2) NULL,
        precio DECIMAL(10,2) NOT NULL DEFAULT 0,
        cantidad DECIMAL(8,2) NOT NULL DEFAULT 1,
        opcion TINYINT(1) NOT NULL DEFAULT 0,
        elegida TINYINT(1) NOT NULL DEFAULT 0,
        orden INT NOT NULL DEFAULT 0,
        FOREIGN KEY (presupuesto_id) REFERENCES presupuestos(id) ON DELETE CASCADE,
        FOREIGN KEY (servicio_id) REFERENCES servicios(id) ON DELETE SET NULL
    ) $motor");

    // Nombre Cliente-AAAAMMDD (y -2, -3... si hay más ese día para ese cliente).
    $pdo->exec("CREATE TABLE IF NOT EXISTS propuestas (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(190) NOT NULL,
        cliente_id INT UNSIGNED NOT NULL,
        proyecto_id INT UNSIGNED NULL,
        plantilla_id INT UNSIGNED NULL,
        fecha DATE NOT NULL,
        estado VARCHAR(20) NOT NULL DEFAULT 'borrador',
        documento_id INT UNSIGNED NULL,
        estado_cambiado DATETIME NULL,
        aceptada_en DATETIME NULL,
        creada DATETIME NOT NULL,
        actualizada DATETIME NULL,
        UNIQUE KEY (nombre),
        INDEX (estado),
        FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE RESTRICT,
        FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE SET NULL,
        FOREIGN KEY (plantilla_id) REFERENCES plantillas_documento(id) ON DELETE SET NULL,
        FOREIGN KEY (documento_id) REFERENCES cliente_documentos(id) ON DELETE SET NULL
    ) $motor");

    // datos (JSON): el contenido de la página según su tipo (portada, servicios, separador, texto,
    // columnas, imagenes, precios, linea_tiempo, condiciones, cierre).
    $pdo->exec("CREATE TABLE IF NOT EXISTS propuesta_paginas (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        propuesta_id INT UNSIGNED NOT NULL,
        tipo VARCHAR(20) NOT NULL,
        datos MEDIUMTEXT NULL,
        orden INT NOT NULL DEFAULT 0,
        FOREIGN KEY (propuesta_id) REFERENCES propuestas(id) ON DELETE CASCADE
    ) $motor");

    $pdo->exec("CREATE TABLE IF NOT EXISTS propuesta_imagenes (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        propuesta_id INT UNSIGNED NOT NULL,
        archivo VARCHAR(190) NOT NULL,
        subida DATETIME NOT NULL,
        FOREIGN KEY (propuesta_id) REFERENCES propuestas(id) ON DELETE CASCADE
    ) $motor");

    // Copia de las condiciones de la plantilla: se editan para una propuesta sin tocar la plantilla.
    $pdo->exec("CREATE TABLE IF NOT EXISTS propuesta_condiciones (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        propuesta_id INT UNSIGNED NOT NULL,
        texto TEXT NOT NULL,
        orden INT NOT NULL DEFAULT 0,
        FOREIGN KEY (propuesta_id) REFERENCES propuestas(id) ON DELETE CASCADE
    ) $motor");
};
