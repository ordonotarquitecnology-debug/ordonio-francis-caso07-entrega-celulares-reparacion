<?php
// punto de entrada: arranca sesion, carga clases y le pasa todo al controlador
declare(strict_types=1);

require __DIR__ . '/../libreria/autoload.php';

use App\{Autor, Conexion, Controlador, RepositorioPDO, ServicioCaso};

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
ini_set('session.use_strict_mode', '1');
session_start();

try {
    $repo = new RepositorioPDO(Conexion::crear());
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('no se pudo conectar a mysql. revisa config/config.php y que mysql este encendido');
}

(new Controlador($repo, new ServicioCaso($repo), new Autor($repo)))->atender();
