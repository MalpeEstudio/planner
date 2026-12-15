<?php
// Varios calendarios de Google, cada uno con su dirección iCal, nombre, color y si ocupa tiempo.
// La dirección que hubiera en Ajustes pasa a ser el primer calendario.
return function (PDO $pdo): void {
    $motor = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    $pdo->exec("CREATE TABLE IF NOT EXISTS calendarios (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(80) NOT NULL,
        url VARCHAR(600) NOT NULL,
        color CHAR(7) NOT NULL DEFAULT '#3B6FD8',
        ocupa TINYINT(1) NOT NULL DEFAULT 1,
        visible TINYINT(1) NOT NULL DEFAULT 1,
        orden INT NOT NULL DEFAULT 0,
        actualizado DATETIME NULL,
        error VARCHAR(255) NOT NULL DEFAULT '',
        creado DATETIME NOT NULL
    ) $motor");

    $columnas = $pdo->query('SHOW COLUMNS FROM eventos_calendario')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('calendario_id', $columnas, true)) {
        $pdo->exec('ALTER TABLE eventos_calendario ADD COLUMN calendario_id INT UNSIGNED NULL, ADD INDEX (calendario_id)');
    }

    $antigua = $pdo->query("SELECT valor FROM ajustes WHERE clave = 'gcal_url'")->fetchColumn();
    $hay = (int) $pdo->query('SELECT COUNT(*) FROM calendarios')->fetchColumn();
    if ($antigua && !$hay) {
        $st = $pdo->prepare('INSERT INTO calendarios (nombre, url, color, orden, creado) VALUES (?, ?, ?, 1, NOW())');
        $st->execute(['Google Calendar', $antigua, '#3B6FD8']);
        $id = (int) $pdo->lastInsertId();
        $pdo->exec('UPDATE eventos_calendario SET calendario_id = ' . $id . ' WHERE calendario_id IS NULL');
    } else {
        // Eventos sueltos de la conexión antigua sin dirección: ya no son de ningún calendario.
        $pdo->exec('DELETE FROM eventos_calendario WHERE calendario_id IS NULL');
    }
    $pdo->exec("DELETE FROM ajustes WHERE clave IN ('gcal_url', 'gcal_actualizado', 'gcal_error')");
};
