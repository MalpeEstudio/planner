<?php
declare(strict_types=1);

function bd(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            config('db.host', 'localhost'),
            (int) config('db.puerto', 3306),
            config('db.nombre')
        );
        $pdo = new PDO($dsn, (string) config('db.usuario'), (string) config('db.clave'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
        $pdo->exec("SET time_zone = '" . (new DateTimeImmutable())->format('P') . "'");
    }
    return $pdo;
}

function consulta(string $sql, array $parametros = []): PDOStatement
{
    $st = bd()->prepare($sql);
    $st->execute($parametros);
    return $st;
}

function filas(string $sql, array $parametros = []): array
{
    return consulta($sql, $parametros)->fetchAll();
}

function fila(string $sql, array $parametros = []): ?array
{
    $f = consulta($sql, $parametros)->fetch();
    return $f === false ? null : $f;
}

function valor(string $sql, array $parametros = []): mixed
{
    $v = consulta($sql, $parametros)->fetchColumn();
    return $v === false ? null : $v;
}

/** Inserta una fila y devuelve su id. Los nombres de columna salen del código, nunca del usuario. */
function insertar(string $tabla, array $datos): int
{
    $cols = array_keys($datos);
    $sql = sprintf(
        'INSERT INTO `%s` (%s) VALUES (%s)',
        $tabla,
        implode(', ', array_map(fn ($c) => "`$c`", $cols)),
        implode(', ', array_fill(0, count($cols), '?'))
    );
    consulta($sql, array_values(array_map('valor_bd', $datos)));
    return (int) bd()->lastInsertId();
}

function actualizar(string $tabla, int $id, array $datos): void
{
    $sets = implode(', ', array_map(fn ($c) => "`$c` = ?", array_keys($datos)));
    $valores = array_values(array_map('valor_bd', $datos));
    $valores[] = $id;
    consulta("UPDATE `$tabla` SET $sets WHERE id = ?", $valores);
}

function valor_bd(mixed $v): mixed
{
    return is_bool($v) ? (int) $v : $v;
}

function transaccion(callable $fn): mixed
{
    $pdo = bd();
    $pdo->beginTransaction();
    try {
        $r = $fn();
        $pdo->commit();
        return $r;
    } catch (Throwable $t) {
        $pdo->rollBack();
        throw $t;
    }
}

/**
 * Mueve un elemento una posición arriba o abajo dentro de su grupo, intercambiando
 * el campo `orden` con su vecino. Renumera antes para evitar empates.
 */
/** $extra: condición SQL fija (sin datos del usuario) que acota el grupo, p. ej. 'padre_id IS NULL'. */
function mover_orden(string $tabla, int $id, string $direccion, string $campoGrupo = '', ?int $valorGrupo = null, string $extra = ''): void
{
    transaccion(function () use ($tabla, $id, $direccion, $campoGrupo, $valorGrupo, $extra) {
        $where = $campoGrupo !== '' ? "WHERE `$campoGrupo` = ?" : '';
        if ($extra !== '') {
            $where .= ($where ? ' AND ' : 'WHERE ') . $extra;
        }
        $params = $campoGrupo !== '' ? [$valorGrupo] : [];
        $ids = array_map('intval', array_column(filas("SELECT id FROM `$tabla` $where ORDER BY orden, id", $params), 'id'));
        $pos = array_search($id, $ids, true);
        if ($pos === false) {
            return;
        }
        $destino = $direccion === 'arriba' ? $pos - 1 : $pos + 1;
        if ($destino < 0 || $destino >= count($ids)) {
            return;
        }
        [$ids[$pos], $ids[$destino]] = [$ids[$destino], $ids[$pos]];
        foreach ($ids as $i => $fid) {
            consulta("UPDATE `$tabla` SET orden = ? WHERE id = ?", [$i + 1, $fid]);
        }
    });
}

function siguiente_orden(string $tabla, string $campoGrupo = '', ?int $valorGrupo = null): int
{
    if ($campoGrupo === '') {
        return (int) valor("SELECT COALESCE(MAX(orden), 0) + 1 FROM `$tabla`");
    }
    return (int) valor("SELECT COALESCE(MAX(orden), 0) + 1 FROM `$tabla` WHERE `$campoGrupo` = ?", [$valorGrupo]);
}
