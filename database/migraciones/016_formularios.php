<?php
// Plan de mejoras · fase 8: formularios (briefings y demás hechos con Adobe u otra herramienta).
// - formularios: biblioteca con nombre, descripción, enlace y, si se quiere, el tipo de proyecto
//   para el que se sugiere.
// - proyecto_formularios: los formularios de cada proyecto, con su estado (por enviar, enviado,
//   recibido) y el archivo de la respuesta, que se guarda en Archivos.
return function (PDO $pdo): void {
    $pdo->exec('CREATE TABLE IF NOT EXISTS formularios (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(190) NOT NULL,
        descripcion TEXT NULL,
        enlace VARCHAR(1000) NOT NULL,
        tipo_proyecto_id INT UNSIGNED NULL,
        orden INT NOT NULL DEFAULT 0,
        creado DATETIME NOT NULL,
        FOREIGN KEY (tipo_proyecto_id) REFERENCES tipos_proyecto (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $pdo->exec("CREATE TABLE IF NOT EXISTS proyecto_formularios (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        proyecto_id INT UNSIGNED NOT NULL,
        formulario_id INT UNSIGNED NULL,
        nombre VARCHAR(190) NOT NULL,
        enlace VARCHAR(1000) NOT NULL,
        estado VARCHAR(12) NOT NULL DEFAULT 'pendiente',
        enviado DATETIME NULL,
        recibido DATETIME NULL,
        documento_id INT UNSIGNED NULL,
        nota VARCHAR(255) NULL,
        orden INT NOT NULL DEFAULT 0,
        creado DATETIME NOT NULL,
        KEY (proyecto_id),
        FOREIGN KEY (proyecto_id) REFERENCES proyectos (id) ON DELETE CASCADE,
        FOREIGN KEY (formulario_id) REFERENCES formularios (id) ON DELETE SET NULL,
        FOREIGN KEY (documento_id) REFERENCES cliente_documentos (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
};
