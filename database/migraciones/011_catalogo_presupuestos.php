<?php
// Plan de mejoras · fase 3: servicios como catálogo de venta y presupuestos al estilo Holded.
// - servicios: código (para escribir @ en el presupuesto), descripción comercial, precio, unidad y etiquetas.
//   Los servicios que ya existen reciben un código sacado de su nombre; el precio empieza vacío.
// - presupuesto_lineas: unidad y descuento por línea (0 en las que ya existen, así que ningún importe cambia).
//   Una línea sin servicio_id es una línea libre.
// - presupuestos: texto al inicio y mensaje al final (el de siempre, «observaciones») con su casilla,
//   nota interna, tipo de proyecto principal, etiquetas y cuándo se pasó al proyecto (volcado).
if (!function_exists('codigo_de_nombre_011')) {
/** «Diseño de logotipo» → «DIS-LOG»; «Web» → «WEB». */
function codigo_de_nombre_011(string $nombre): string
{
    $t = strtr(mb_strtoupper($nombre), ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N', 'Ç' => 'C']);
    $palabras = array_values(array_filter(preg_split('/[^A-Z0-9]+/', $t) ?: [], fn ($p) => strlen($p) >= 3 || ctype_digit($p)));
    if (!$palabras) {
        return 'SERV';
    }
    return implode('-', array_map(fn ($p) => substr($p, 0, 3), array_slice($palabras, 0, 2)));
}
}

return function (PDO $pdo): void {
    if (!$pdo->query("SHOW COLUMNS FROM servicios LIKE 'codigo'")->fetch()) {
        $pdo->exec("ALTER TABLE servicios
            ADD COLUMN codigo VARCHAR(30) NOT NULL DEFAULT '' AFTER id,
            ADD COLUMN descripcion_comercial TEXT NULL AFTER descripcion,
            ADD COLUMN precio DECIMAL(10,2) NULL AFTER descripcion_comercial,
            ADD COLUMN unidad VARCHAR(30) NOT NULL DEFAULT '' AFTER precio,
            ADD COLUMN etiquetas VARCHAR(500) NOT NULL DEFAULT '' AFTER unidad,
            ADD INDEX (codigo)");
        $usados = [];
        $poner = $pdo->prepare('UPDATE servicios SET codigo = ? WHERE id = ?');
        foreach ($pdo->query('SELECT id, nombre FROM servicios ORDER BY orden, id')->fetchAll(PDO::FETCH_ASSOC) as $s) {
            $base = codigo_de_nombre_011((string) $s['nombre']);
            $codigo = $base;
            for ($i = 2; isset($usados[$codigo]); $i++) {
                $codigo = $base . $i;
            }
            $usados[$codigo] = true;
            $poner->execute([$codigo, $s['id']]);
        }
    }

    if (!$pdo->query("SHOW COLUMNS FROM presupuesto_lineas LIKE 'unidad'")->fetch()) {
        $pdo->exec("ALTER TABLE presupuesto_lineas
            ADD COLUMN unidad VARCHAR(30) NOT NULL DEFAULT '' AFTER cantidad,
            ADD COLUMN descuento_pct DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER unidad");
    }

    if (!$pdo->query("SHOW COLUMNS FROM presupuestos LIKE 'texto_inicio'")->fetch()) {
        $pdo->exec("ALTER TABLE presupuestos
            ADD COLUMN texto_inicio TEXT NULL AFTER info_lugar,
            ADD COLUMN mostrar_inicio TINYINT(1) NOT NULL DEFAULT 0 AFTER texto_inicio,
            ADD COLUMN mostrar_final TINYINT(1) NOT NULL DEFAULT 1 AFTER observaciones,
            ADD COLUMN nota_interna TEXT NULL AFTER mostrar_final,
            ADD COLUMN tipo_proyecto_id INT UNSIGNED NULL AFTER nota_interna,
            ADD COLUMN etiquetas VARCHAR(500) NOT NULL DEFAULT '' AFTER tipo_proyecto_id,
            ADD FOREIGN KEY (tipo_proyecto_id) REFERENCES tipos_proyecto(id) ON DELETE SET NULL");
        // volcado: cuándo se pasaron sus servicios y líneas a un proyecto. Los aceptados de antes ya se gestionaron a mano.
        $pdo->exec("ALTER TABLE presupuestos ADD COLUMN volcado DATETIME NULL AFTER aceptado_en");
        $pdo->exec("UPDATE presupuestos SET volcado = COALESCE(aceptado_en, NOW()) WHERE estado = 'aceptado'");
        // Tipo principal: el del primer servicio del presupuesto.
        $pdo->exec('UPDATE presupuestos p SET tipo_proyecto_id = (
            SELECT s.tipo_proyecto_id FROM presupuesto_lineas l JOIN servicios s ON s.id = l.servicio_id
            WHERE l.presupuesto_id = p.id ORDER BY l.orden, l.id LIMIT 1)');
    }
};
