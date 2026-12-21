<?php
// Plan de mejoras · fase 4: proyectos al estilo ClickUp.
// - tipos_proyecto: icono y color (0-7, los mismos tonos que los avatares) para «Empieza eligiendo…»
//   y la vista general. Los tipos de siempre reciben uno según su clave.
// - cliente_notas y cliente_documentos: el cliente pasa a ser opcional, para que un proyecto sin
//   cliente (los propios, por ejemplo) pueda tener notas y archivos.
// - cliente_documentos: carpeta (texto libre, vacía = sin carpeta) para ordenar los archivos del proyecto.
return function (PDO $pdo): void {
    if (!$pdo->query("SHOW COLUMNS FROM tipos_proyecto LIKE 'icono'")->fetch()) {
        $pdo->exec("ALTER TABLE tipos_proyecto
            ADD COLUMN icono VARCHAR(30) NOT NULL DEFAULT 'carpeta' AFTER nombre,
            ADD COLUMN color TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER icono");
        $porClave = ['grafico' => ['capas', 2], 'web' => ['pantalla', 1], 'foto' => ['camara', 3], 'video' => ['video', 5], 'propio' => ['casa', 0]];
        $st = $pdo->prepare('UPDATE tipos_proyecto SET icono = ?, color = ? WHERE clave = ?');
        foreach ($porClave as $clave => [$icono, $color]) {
            $st->execute([$icono, $color, $clave]);
        }
    }

    $pdo->exec('ALTER TABLE cliente_notas MODIFY cliente_id INT UNSIGNED NULL');
    $pdo->exec('ALTER TABLE cliente_documentos MODIFY cliente_id INT UNSIGNED NULL');

    if (!$pdo->query("SHOW COLUMNS FROM cliente_documentos LIKE 'carpeta'")->fetch()) {
        $pdo->exec("ALTER TABLE cliente_documentos ADD COLUMN carpeta VARCHAR(120) NOT NULL DEFAULT '' AFTER proyecto_id");
    }
};
