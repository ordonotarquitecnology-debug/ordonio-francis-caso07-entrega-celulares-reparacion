<?php
// carga esquema, datos y procedimiento en la base que le diga. tambien sirve para restaurar
// uso: php pruebas/preparar.php            -> base caso07
//      php pruebas/preparar.php otra_base  -> esa base
function preparar(string $base): void
{
    if (!preg_match('/^caso07\w*$/', $base)) {
        exit("por seguridad la base tiene que empezar con caso07\n");
    }
    $ruta = __DIR__ . '/../config/config.php';
    $c = require (is_file($ruta) ? $ruta : __DIR__ . '/../config/ejemplo.php');
    $db = new PDO("mysql:host={$c['host']};port={$c['puerto']};charset=utf8mb4", $c['usuario'], $c['clave'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    foreach (['esquema', 'datos', 'procedimiento'] as $archivo) {
        $sql = file_get_contents(__DIR__ . "/../sql/$archivo.sql");
        $sql = preg_replace('/\bcaso07\b(?!\.)/', $base, $sql);
        $sql = preg_replace('/^--.*$/m', '', $sql);

        // delimiter es una orden del cliente mysql, por pdo hay que separar a mano
        $partes = preg_split('/^DELIMITER .*$/m', $sql);
        foreach ($partes as $i => $bloque) {
            $sentencias = $i === 1 ? explode('$$', $bloque) : preg_split('/;\s*$/m', $bloque);
            foreach ($sentencias as $s) {
                if (trim($s) !== '') {
                    $db->exec($s);
                }
            }
        }
    }
}

if (realpath($argv[0]) === __FILE__) {
    $base = $argv[1] ?? 'caso07';
    preparar($base);
    echo "listo, la base $base quedo en su estado inicial\n";
}
