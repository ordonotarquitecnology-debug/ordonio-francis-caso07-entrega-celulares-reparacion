<?php
namespace App;

use PDO;

class Conexion
{
    // abre la conexion. si no existe config.php usa los valores de ejemplo (xampp)
    public static function crear(?string $base = null): PDO
    {
        $ruta = __DIR__ . '/../config/config.php';
        $c = require (is_file($ruta) ? $ruta : __DIR__ . '/../config/ejemplo.php');
        $base ??= $c['base'];

        return new PDO(
            "mysql:host={$c['host']};port={$c['puerto']};dbname=$base;charset={$c['charset']}",
            $c['usuario'],
            $c['clave'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
}
