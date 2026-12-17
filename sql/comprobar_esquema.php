<?php
// script de solo lectura con mysqli: revisa que la base tenga el mismo esquema de esquema.sql
// uso: php sql/comprobar_esquema.php
$ruta = __DIR__ . '/../config/config.php';
$cfg = require(is_file($ruta) ? $ruta : __DIR__ . '/../config/ejemplo.php');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = new mysqli($cfg['host'], $cfg['usuario'], $cfg['clave'], $cfg['base'], $cfg['puerto']);
} catch (mysqli_sql_exception $e) {
    exit("no se pudo conectar: {$e->getMessage()}\n");
}
// mysql rechazara cualquier escritura dentro de esta transaccion
$db->query('START TRANSACTION READ ONLY');

// leo lo esperado desde el mismo esquema.sql para no escribirlo dos veces
$sql = file_get_contents(__DIR__ . '/esquema.sql');
preg_match_all('/CREATE TABLE (\w+) \((.*?)\n\) ENGINE/s', $sql, $tablas, PREG_SET_ORDER);

$fallas = 0;
foreach ($tablas as [, $tabla, $cuerpo]) {
    preg_match_all('/^    ([a-z_]+) /m', $cuerpo, $m);
    $esperadas = $m[1];

    $q = $db->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS
                       WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION');
    $q->bind_param('ss', $cfg['base'], $tabla);
    $q->execute();
    $reales = array_column($q->get_result()->fetch_all(MYSQLI_ASSOC), 'COLUMN_NAME');

    $ok = $reales === $esperadas;
    $fallas += $ok ? 0 : 1;
    printf("[%s] %-20s %s\n", $ok ? 'OK' : 'ERROR', $tabla, implode(', ', $reales));
}

$q = $db->prepare("SELECT COUNT(*) FROM information_schema.ROUTINES
                   WHERE ROUTINE_SCHEMA = ? AND ROUTINE_NAME = 'sp_resumen'");
$q->bind_param('s', $cfg['base']);
$q->execute();
$hay = (int) $q->get_result()->fetch_row()[0] === 1;
$fallas += $hay ? 0 : 1;
printf("[%s] procedimiento sp_resumen\n", $hay ? 'OK' : 'ERROR');

$db->rollback();
echo $fallas ? "\n$fallas diferencias encontradas\n" : "\nel esquema coincide\n";
exit($fallas ? 1 : 0);