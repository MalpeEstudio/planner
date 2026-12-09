<?php
// Aplica los cambios de base de datos pendientes desde la consola (si el hosting da SSH).
// Sin SSH, se hace desde Ajustes > Mantenimiento.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../app/bootstrap.php';
$hechas = migrar();
echo $hechas ? 'Aplicadas: ' . implode(', ', $hechas) . "\n" : "La base de datos ya estaba al día.\n";
