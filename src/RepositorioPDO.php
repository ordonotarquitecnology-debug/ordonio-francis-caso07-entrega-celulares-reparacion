<?php
namespace App;

use PDO;

// todo el sql del proyecto vive aqui, siempre con parametros
class RepositorioPDO implements RepositorioCaso
{
    public function __construct(private PDO $db)
    {
    }

    public function iniciar(): void   { $this->db->beginTransaction(); }
    public function confirmar(): void { $this->db->commit(); }

    public function revertir(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
    }

    // atajo para no repetir prepare + execute
    private function correr(string $sql, array $datos = []): \PDOStatement
    {
        $q = $this->db->prepare($sql);
        $q->execute($datos);
        return $q;
    }

    private function fila(string $sql, array $datos): ?array
    {
        return $this->correr($sql, $datos)->fetch() ?: null;
    }

    public function cuentaPorUsuario(string $usuario): ?array
    {
        return $this->fila('SELECT * FROM cuentas WHERE usuario = ?', [$usuario]);
    }

    public function ambitos(int $cuentaId): array
    {
        return $this->correr('SELECT sucursal_id, rol FROM cuenta_ambitos WHERE cuenta_id = ?', [$cuentaId])->fetchAll();
    }

    // solo trae ordenes de sucursales donde la cuenta tiene algun rol
    public function listarOrdenes(int $cuentaId): array
    {
        return $this->correr(
            'SELECT o.id, o.codigo, o.version, o.estado, e.codigo AS equipo, e.modelo,
                    s.nombre AS sucursal, t.nombre AS tecnico
               FROM ordenes o
               JOIN equipos e ON e.id = o.equipo_id
               JOIN sucursales s ON s.id = o.sucursal_id
               JOIN cuentas t ON t.id = o.tecnico_id
              WHERE o.sucursal_id IN (SELECT sucursal_id FROM cuenta_ambitos WHERE cuenta_id = ?)
              ORDER BY o.codigo',
            [$cuentaId]
        )->fetchAll();
    }

    // con bloquear = true nadie mas toca la orden hasta el commit o rollback
    public function buscar(int $id, bool $bloquear = false): ?array
    {
        if ($bloquear) {
            return $this->fila('SELECT * FROM ordenes WHERE id = ? FOR UPDATE', [$id]);
        }
        return $this->fila(
            'SELECT o.*, e.codigo AS equipo, e.modelo, e.serie, e.cliente,
                    s.nombre AS sucursal, t.nombre AS tecnico
               FROM ordenes o
               JOIN equipos e ON e.id = o.equipo_id
               JOIN sucursales s ON s.id = o.sucursal_id
               JOIN cuentas t ON t.id = o.tecnico_id
              WHERE o.id = ?',
            [$id]
        );
    }

    public function versiones(int $ordenId): array
    {
        return $this->correr(
            'SELECT p.*, a.referencia, a.fecha AS aprobado_en, a.importe_cent
               FROM presupuestos p
               LEFT JOIN aprobaciones a ON a.presupuesto_id = p.id
              WHERE p.orden_id = ? ORDER BY p.version DESC',
            [$ordenId]
        )->fetchAll();
    }

    public function presupuesto(int $ordenId, int $version): ?array
    {
        return $this->fila(
            'SELECT p.*, a.id AS aprobacion_id
               FROM presupuestos p
               LEFT JOIN aprobaciones a ON a.presupuesto_id = p.id
              WHERE p.orden_id = ? AND p.version = ? LOCK IN SHARE MODE',
            [$ordenId, $version]
        );
    }

    public function lineas(int $presupuestoId): array
    {
        return $this->correr(
            'SELECT l.*, z.nombre FROM lineas_presupuesto l
               JOIN piezas z ON z.id = l.pieza_id
              WHERE l.presupuesto_id = ? ORDER BY l.pieza_id',
            [$presupuestoId]
        )->fetchAll();
    }

    public function piezas(): array
    {
        return $this->correr('SELECT * FROM piezas ORDER BY id')->fetchAll();
    }

    public function historial(int $ordenId): array
    {
        return $this->correr(
            'SELECT m.*, c.nombre AS actor FROM movimientos m
               JOIN cuentas c ON c.id = m.actor_id
              WHERE m.orden_id = ? ORDER BY m.id',
            [$ordenId]
        )->fetchAll();
    }

    public function parte(int $ordenId): ?array
    {
        return $this->fila('SELECT * FROM partes WHERE orden_id = ?', [$ordenId]);
    }

    public function entrega(int $ordenId): ?array
    {
        return $this->fila(
            'SELECT e.*, c.nombre AS cuenta FROM entregas e
               JOIN cuentas c ON c.id = e.cuenta_id WHERE e.orden_id = ?',
            [$ordenId]
        );
    }

    public function sucursales(): array
    {
        return $this->correr('SELECT * FROM sucursales ORDER BY nombre')->fetchAll();
    }

    public function tecnicos(): array
    {
        return $this->correr(
            "SELECT DISTINCT c.id, c.nombre FROM cuentas c
               JOIN cuenta_ambitos a ON a.cuenta_id = c.id AND a.rol = 'tecnico'
              ORDER BY c.nombre"
        )->fetchAll();
    }

    public function resumen(int $cuentaId, ?int $sucursalId, ?int $tecnicoId): array
    {
        $q = $this->correr('CALL sp_resumen(?, ?, ?)', [$cuentaId, $sucursalId, $tecnicoId]);
        $filas = $q->fetchAll();
        // un call deja resultados pendientes, hay que cerrarlos
        $q->closeCursor();
        return $filas;
    }

    public function crearAprobacion(int $presupuestoId, string $referencia, string $fecha, int $importe, int $cuentaId): void
    {
        $this->correr(
            'INSERT INTO aprobaciones (presupuesto_id, referencia, fecha, importe_cent, cuenta_id) VALUES (?, ?, ?, ?, ?)',
            [$presupuestoId, $referencia, $fecha, $importe, $cuentaId]
        );
    }

    public function crearVersion(int $ordenId, int $version, int $manoObra, array $lineas): void
    {
        $this->correr('INSERT INTO presupuestos (orden_id, version, mano_obra_cent) VALUES (?, ?, ?)', [$ordenId, $version, $manoObra]);
        $id = (int) $this->db->lastInsertId();
        foreach ($lineas as $l) {
            $this->correr(
                'INSERT INTO lineas_presupuesto VALUES (?, ?, ?, ?)',
                [$id, $l['pieza_id'], $l['cantidad'], $l['precio_cent']]
            );
        }
    }

    // el "stock >= ?" hace que devuelva false si no alcanza
    public function descontar(int $sucursalId, int $piezaId, int $cantidad): bool
    {
        $q = $this->correr(
            'UPDATE inventario SET stock = stock - ? WHERE sucursal_id = ? AND pieza_id = ? AND stock >= ?',
            [$cantidad, $sucursalId, $piezaId, $cantidad]
        );
        return $q->rowCount() === 1;
    }

    public function crearParte(int $ordenId, int $presupuestoId, int $tecnicoId, int $manoObra, int $total, string $fecha, array $lineas): void
    {
        $this->correr(
            'INSERT INTO partes (orden_id, presupuesto_id, tecnico_id, mano_obra_cent, total_cent, finalizado_en) VALUES (?, ?, ?, ?, ?, ?)',
            [$ordenId, $presupuestoId, $tecnicoId, $manoObra, $total, $fecha]
        );
        $id = (int) $this->db->lastInsertId();
        foreach ($lineas as $l) {
            $this->correr('INSERT INTO lineas_parte VALUES (?, ?, ?, ?)', [$id, $l['pieza_id'], $l['cantidad'], $l['precio_cent']]);
        }
    }

    public function crearEntrega(int $ordenId, int $cuentaId, string $constancia, string $fecha): void
    {
        $this->correr(
            'INSERT INTO entregas (orden_id, cuenta_id, constancia, entregado_en) VALUES (?, ?, ?, ?)',
            [$ordenId, $cuentaId, $constancia, $fecha]
        );
    }

    public function cambiarEstado(int $ordenId, string $estado, ?int $version = null): void
    {
        $this->correr(
            'UPDATE ordenes SET estado = ?, version = COALESCE(?, version) WHERE id = ?',
            [$estado, $version, $ordenId]
        );
    }

    public function guardarMovimiento(int $ordenId, int $actorId, string $accion, string $detalle, string $fecha): void
    {
        $this->correr(
            'INSERT INTO movimientos (orden_id, actor_id, accion, detalle, registrado_en) VALUES (?, ?, ?, ?, ?)',
            [$ordenId, $actorId, $accion, $detalle, $fecha]
        );
    }
}
