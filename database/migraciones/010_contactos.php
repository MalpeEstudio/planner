<?php
// Plan de mejoras · fase 2: los clientes pasan a ser contactos (cliente o proveedor, empresa o persona),
// con correo, teléfono y móvil propios, dirección desglosada y etiquetas.
// La dirección de antes se queda en `direccion` (ahora «Calle»); población, código postal, provincia
// y país empiezan vacíos y hay que repartirlos a mano.
return function (PDO $pdo): void {
    if (!$pdo->query("SHOW COLUMNS FROM clientes LIKE 'tipo_contacto'")->fetch()) {
        $pdo->exec("ALTER TABLE clientes
            ADD COLUMN tipo_contacto VARCHAR(20) NOT NULL DEFAULT 'cliente' AFTER nif,
            ADD COLUMN persona TINYINT(1) NOT NULL DEFAULT 0 AFTER tipo_contacto,
            ADD COLUMN correo VARCHAR(190) NOT NULL DEFAULT '' AFTER persona,
            ADD COLUMN telefono VARCHAR(40) NOT NULL DEFAULT '' AFTER correo,
            ADD COLUMN movil VARCHAR(40) NOT NULL DEFAULT '' AFTER telefono,
            ADD COLUMN codigo_postal VARCHAR(20) NOT NULL DEFAULT '' AFTER direccion,
            ADD COLUMN poblacion VARCHAR(120) NOT NULL DEFAULT '' AFTER codigo_postal,
            ADD COLUMN provincia VARCHAR(120) NOT NULL DEFAULT '' AFTER poblacion,
            ADD COLUMN pais VARCHAR(120) NOT NULL DEFAULT '' AFTER provincia,
            ADD COLUMN etiquetas VARCHAR(500) NOT NULL DEFAULT '' AFTER pais,
            ADD INDEX (nif)");
        // NIF de persona (DNI: 8 cifras y letra; NIE: X, Y o Z) → Persona. El resto, Empresa.
        $pdo->exec("UPDATE clientes SET persona = 1
            WHERE UPPER(REPLACE(REPLACE(REPLACE(nif, ' ', ''), '-', ''), '.', '')) REGEXP '^([0-9]{8}|[XYZ][0-9]{7})[A-Z]$'");
    }
};
