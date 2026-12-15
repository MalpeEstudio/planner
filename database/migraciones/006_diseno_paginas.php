<?php
// Diseño de las páginas de propuesta dentro de cada plantilla: por tipo de página, un fondo y una lista
// de elementos colocados a mano (logo, formas, imágenes, textos fijos y huecos para el contenido).
return function (PDO $pdo): void {
    $motor = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    // Si un tipo de página no tiene fila, se usa el diseño de serie (app/disenos.php).
    $pdo->exec("CREATE TABLE IF NOT EXISTS plantilla_disenos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        plantilla_id INT UNSIGNED NOT NULL,
        tipo VARCHAR(20) NOT NULL,
        diseno MEDIUMTEXT NOT NULL,
        actualizado DATETIME NOT NULL,
        UNIQUE KEY plantilla_tipo (plantilla_id, tipo),
        FOREIGN KEY (plantilla_id) REFERENCES plantillas_documento(id) ON DELETE CASCADE
    ) $motor");

    // Imágenes subidas a la plantilla para usarlas en el diseño (fondos de página e imágenes fijas).
    $pdo->exec("CREATE TABLE IF NOT EXISTS plantilla_imagenes (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        plantilla_id INT UNSIGNED NOT NULL,
        archivo VARCHAR(190) NOT NULL,
        nombre VARCHAR(190) NOT NULL DEFAULT '',
        subida DATETIME NOT NULL,
        FOREIGN KEY (plantilla_id) REFERENCES plantillas_documento(id) ON DELETE CASCADE
    ) $motor");

    // Último aviso de «no cabe» de cada página (lista de huecos), o NULL si todo cabe.
    $existe = $pdo->query("SHOW COLUMNS FROM propuesta_paginas LIKE 'desborde'")->fetch();
    if (!$existe) {
        $pdo->exec('ALTER TABLE propuesta_paginas ADD COLUMN desborde VARCHAR(500) NULL');
    }
};
