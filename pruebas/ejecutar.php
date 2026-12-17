<?php
// corre p01 a p07, la variacion, el reenvio y la comparacion vista vs csv
// usa una base aparte (caso07_pruebas), no toca la base de la aplicacion
// uso: php pruebas/ejecutar.php
require __DIR__ . '/../libreria/autoload.php';
require __DIR__ . '/preparar.php';

use App\{Conexion, ErrorCaso, RepositorioPDO, ServicioCaso, ReporteCsv, ReporteVista};

const BASE = 'caso07_pruebas';
const DINA = 1, JOSE = 2, MARCO = 3, ROSA = 4, ANA = 5;

$db = $srv = null;
$fallas = 0;

// deja la base como al inicio y fija la hora
function restaurar(): void
{
    global $db, $srv;
    $db = null;
    $srv = null;
    preparar(BASE);
    $db = Conexion::crear(BASE);
    $srv = new ServicioCaso(new RepositorioPDO($db), fn () => new DateTimeImmutable('2026-12-16 10:00:00'));
}

function valor(string $sql): mixed
{
    global $db;
    return $db->query($sql)->fetchColumn();
}

function foto(): string
{
    return sprintf(
        'estado=%s | pantallas=%s | baterias=%s | partes=%s | lineas_parte=%s | entregas=%s | movimientos=%s',
        valor('SELECT estado FROM ordenes WHERE id=1'),
        valor('SELECT stock FROM inventario WHERE sucursal_id=1 AND pieza_id=1'),
        valor('SELECT stock FROM inventario WHERE sucursal_id=1 AND pieza_id=2'),
        valor('SELECT COUNT(*) FROM partes'),
        valor('SELECT COUNT(*) FROM lineas_parte'),
        valor('SELECT COUNT(*) FROM entregas'),
        valor('SELECT COUNT(*) FROM movimientos')
    );
}

function comprobar(string $que, bool $ok): void
{
    global $fallas;
    $fallas += $ok ? 0 : 1;
    echo '  [' . ($ok ? 'OK' : 'FALLA') . "] $que\n";
}

// ejecuta algo que debe fallar y devuelve el codigo del error
function intento(callable $f): int|string
{
    try {
        $f();
        return 0;
    } catch (ErrorCaso $e) {
        echo "  -> {$e->getCode()}: {$e->getMessage()}\n";
        return $e->getCode();
    } catch (Throwable $e) {
        echo '  -> ' . get_class($e) . ": {$e->getMessage()}\n";
        return 'interno';
    }
}

function finalizar(int $cuenta, int $version = 2, array $piezas = [1 => 1, 2 => 1]): void
{
    global $srv;
    $srv->finalizarTrabajo($cuenta, 1, $version, $piezas);
}

echo "\nP01 parte completo\n";
restaurar();
echo '  antes:   ' . foto() . "\n";
finalizar(DINA);
echo '  despues: ' . foto() . "\n";
comprobar('quedan 2 pantallas', valor('SELECT stock FROM inventario WHERE sucursal_id=1 AND pieza_id=1') == 2);
comprobar('quedan 0 baterias', valor('SELECT stock FROM inventario WHERE sucursal_id=1 AND pieza_id=2') == 0);
comprobar('el parte indica S/ 240', valor('SELECT total_cent FROM partes') == 24000);
comprobar('orden Lista para entrega', valor('SELECT estado FROM ordenes WHERE id=1') === 'Lista para entrega');
$db->exec('UPDATE piezas SET precio_cent = 99900');
comprobar('r02: cambia el catalogo y el parte conserva sus precios', valor('SELECT SUM(cantidad*precio_cent) FROM lineas_parte') == 19500);

echo "\nreporte despues de P01 (filtro: Centro + Dina)\n";
$filas = $srv->resumen(ANA, 1, DINA);
$html = (new ReporteVista())->render($filas);
$csv = (new ReporteCsv())->render($filas);
echo '  ' . str_replace("\n", "\n  ", trim(substr($csv, 3))) . "\n";
comprobar('una fila: 1 lista, 0 entregadas, 240.00', count($filas) === 1 && $filas[0]['listas'] == 1 && $filas[0]['entregadas'] == 0 && $filas[0]['total_cent'] == 24000);
comprobar('la vista muestra la misma fila que el csv', str_contains($html, '<td>Centro</td><td>Dina</td><td>1</td><td>0</td><td>240.00</td>') && str_contains($csv, 'Centro,Dina,1,0,240.00'));
comprobar('mismo total en vista y csv', str_contains($html, '<th>1</th><th>0</th><th>240.00</th>') && str_contains($csv, 'Total,,1,0,240.00'));
comprobar('filtro por Jose no trae filas', $srv->resumen(ANA, 1, JOSE) === []);
comprobar('ana no puede consultar Mercado (403)', intento(fn () => $srv->resumen(ANA, 2, null)) === 403);
comprobar('elena (auditoria Mercado) no ve lo de Centro', $srv->resumen(7, null, null) === []);

echo "\nreenvio del mismo POST de P01\n";
$antes = foto();
comprobar('el segundo envio responde 409', intento(fn () => finalizar(DINA)) === 409);
comprobar('nada se duplico', foto() === $antes);

echo "\nP02 version nueva sin aprobar\n";
restaurar();
$srv->crearVersion(ROSA, 1, 2, 4500, [
    ['pieza_id' => 1, 'cantidad' => 1, 'precio_cent' => 14000],
    ['pieza_id' => 3, 'cantidad' => 1, 'precio_cent' => 5500],
]);
$antes = foto();
echo "  antes:   $antes\n";
comprobar('con la version 2 (anterior) se bloquea', intento(fn () => finalizar(DINA)) === 409);
comprobar('con la version 3 (sin aprobar) se bloquea', intento(fn () => finalizar(DINA, 3, [1 => 1, 3 => 1])) === 409);
echo '  despues: ' . foto() . "\n";
comprobar('sigue el stock inicial (3 y 1)', valor('SELECT stock FROM inventario WHERE sucursal_id=1 AND pieza_id=1') == 3 && valor('SELECT stock FROM inventario WHERE sucursal_id=1 AND pieza_id=2') == 1);
comprobar('la orden volvio a Cotizada', valor('SELECT estado FROM ordenes WHERE id=1') === 'Cotizada');

echo "\nP03 ultima pieza agotada\n";
restaurar();
$db->exec('UPDATE inventario SET stock = 0 WHERE sucursal_id = 1 AND pieza_id = 2');
$antes = foto();
echo "  antes:   $antes\n";
comprobar('responde 409 por stock', intento(fn () => finalizar(DINA)) === 409);
echo '  despues: ' . foto() . "\n";
comprobar('se conservan las 3 pantallas (la pantalla se desconto primero y se revirtio)', valor('SELECT stock FROM inventario WHERE sucursal_id=1 AND pieza_id=1') == 3);
comprobar('la orden sigue Autorizada y sin parte', foto() === $antes);

echo "\nP04 otro tecnico de la misma sucursal\n";
restaurar();
$antes = foto();
echo "  antes:   $antes\n";
comprobar('jose recibe 409', intento(fn () => finalizar(JOSE)) === 409);
echo '  despues: ' . foto() . "\n";
comprobar('no cambio nada', foto() === $antes);

echo "\nP05 retiro\n";
restaurar();
finalizar(DINA);
$antes = foto();
echo "  antes:   $antes\n";
comprobar('R-812 se rechaza', intento(fn () => $srv->entregar(ROSA, 1, 'R-812')) === 409);
comprobar('R-812 no genero constancia', foto() === $antes);
$constancia = $srv->entregar(ROSA, 1, 'R-811');
echo "  constancia: $constancia\n  despues: " . foto() . "\n";
comprobar('R-811 genera una constancia', valor('SELECT COUNT(*) FROM entregas') == 1);
comprobar('orden Entregada', valor('SELECT estado FROM ordenes WHERE id=1') === 'Entregada');
comprobar('no se puede entregar otra vez', intento(fn () => $srv->entregar(ROSA, 1, 'R-811')) === 409);

echo "\nP06 mismo rol, otro ambito\n";
restaurar();
$detalle = fn () => valor("SELECT CONCAT_WS('#', (SELECT GROUP_CONCAT(presupuesto_id, ':', pieza_id, ':', cantidad) FROM lineas_presupuesto), (SELECT GROUP_CONCAT(id, ':', accion) FROM movimientos))");
$antes = foto();
$detalleAntes = $detalle();
echo "  antes:   $antes\n";
comprobar('marco (tecnico de Mercado) recibe 403', intento(fn () => finalizar(MARCO)) === 403);
echo '  despues: ' . foto() . "\n";
comprobar('estado, stock y conteos iguales', foto() === $antes);
comprobar('detalles e historial iguales', $detalle() === $detalleAntes);

echo "\nP07 fallo despues de una escritura\n";
restaurar();
$db->exec("CREATE TRIGGER falla_movimiento BEFORE INSERT ON movimientos FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'fallo provocado para P07'");
$antes = foto();
echo "  antes:   $antes\n";
comprobar('salta el error de mysql', intento(fn () => finalizar(DINA)) === 'interno');
echo '  despues: ' . foto() . "\n";
comprobar('stock, parte, lineas y estado revertidos', foto() === $antes);
$db->exec('DROP TRIGGER falla_movimiento');
finalizar(DINA);
echo '  sin el trigger: ' . foto() . "\n";
comprobar('sin el fallo la operacion termina bien', valor('SELECT estado FROM ordenes WHERE id=1') === 'Lista para entrega');

echo "\nvariacion: solo mano de obra por S/ 45\n";
restaurar();
$srv->crearVersion(ROSA, 1, 2, 4500, []);
$srv->registrarAprobacion(ROSA, 1, 3, 'WhatsApp MSG-1003', 4500);
$antes = foto();
echo "  antes:   $antes\n";
finalizar(DINA, 3, []);
echo '  despues: ' . foto() . "\n";
comprobar('el parte es de S/ 45', valor('SELECT total_cent FROM partes') == 4500);
comprobar('no hay lineas de repuestos', valor('SELECT COUNT(*) FROM lineas_parte') == 0);
comprobar('el inventario no se movio', valor('SELECT stock FROM inventario WHERE sucursal_id=1 AND pieza_id=1') == 3 && valor('SELECT stock FROM inventario WHERE sucursal_id=1 AND pieza_id=2') == 1);

echo "\n" . ($fallas ? "$fallas comprobaciones fallaron" : 'todas las comprobaciones pasaron') . "\n";
exit($fallas ? 1 : 0);
