<?php
declare(strict_types=1);

/**
 * Cada archivo de database/migraciones devuelve una función que recibe PDO.
 * Se aplican en orden alfabético y una sola vez; quedan anotadas en `migraciones`.
 */
function migraciones_pendientes(): array
{
    bd()->exec('CREATE TABLE IF NOT EXISTS migraciones (
        nombre VARCHAR(190) PRIMARY KEY,
        aplicada DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $hechas = array_column(filas('SELECT nombre FROM migraciones'), 'nombre');
    $archivos = glob(RAIZ . '/database/migraciones/*.php') ?: [];
    sort($archivos);
    $pendientes = [];
    foreach ($archivos as $a) {
        $nombre = basename($a, '.php');
        if (!in_array($nombre, $hechas, true)) {
            $pendientes[$nombre] = $a;
        }
    }
    return $pendientes;
}

/** Aplica las migraciones pendientes y devuelve sus nombres. */
function migrar(): array
{
    $aplicadas = [];
    foreach (migraciones_pendientes() as $nombre => $archivo) {
        $fn = require $archivo;
        // MySQL confirma solo cada CREATE TABLE: si algo falla a mitad, la migración
        // no queda anotada y hay que revisar el error antes de repetir.
        $fn(bd());
        insertar('migraciones', ['nombre' => $nombre, 'aplicada' => date('Y-m-d H:i:s')]);
        $aplicadas[] = $nombre;
    }
    return $aplicadas;
}

function instalada(): bool
{
    try {
        return (int) valor('SELECT COUNT(*) FROM usuarias') > 0;
    } catch (PDOException) {
        return false;
    }
}
