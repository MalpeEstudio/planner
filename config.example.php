<?php
// Copia este archivo como config.php y rellena los datos del hosting.
// config.php no se sube al repositorio.
return [
    'db' => [
        'host'    => 'localhost',
        'puerto'  => 3306,
        'nombre'  => 'planner',
        'usuario' => 'planner',
        'clave'   => '',
    ],
    // Ruta en la que vive la app dentro del dominio. '' si está en la raíz
    // del subdominio (lo recomendado), por ejemplo '/planner' si no.
    'ruta_base' => '',
    'zona_horaria' => 'Europe/Madrid',
    // true en el hosting (HTTPS). false solo para probar en local con http.
    'https' => true,
    // Carpeta donde se guardan los archivos subidos (logos y, más adelante,
    // documentos de clientes). Debe quedar fuera de la carpeta pública.
    'almacenamiento' => __DIR__ . '/storage/archivos',
    // Muestra los errores en pantalla. Nunca en producción.
    'depuracion' => false,
];
