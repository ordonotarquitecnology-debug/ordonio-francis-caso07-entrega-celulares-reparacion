<?php
namespace App;

// lo que el servicio necesita de la base, sin saber que por debajo hay pdo
interface RepositorioCaso
{
    public function iniciar(): void;
    public function confirmar(): void;
    public function revertir(): void;

    public function cuentaPorUsuario(string $usuario): ?array;
    public function ambitos(int $cuentaId): array;
    public function listarOrdenes(int $cuentaId): array;
    public function buscar(int $id, bool $bloquear = false): ?array;
    public function versiones(int $ordenId): array;
    public function presupuesto(int $ordenId, int $version): ?array;
    public function lineas(int $presupuestoId): array;
    public function piezas(): array;
    public function historial(int $ordenId): array;
    public function parte(int $ordenId): ?array;
    public function entrega(int $ordenId): ?array;
    public function sucursales(): array;
    public function tecnicos(): array;
    public function resumen(int $cuentaId, ?int $sucursalId, ?int $tecnicoId): array;

    public function crearAprobacion(int $presupuestoId, string $referencia, string $fecha, int $importe, int $cuentaId): void;
    public function crearVersion(int $ordenId, int $version, int $manoObra, array $lineas): void;
    public function descontar(int $sucursalId, int $piezaId, int $cantidad): bool;
    public function crearParte(int $ordenId, int $presupuestoId, int $tecnicoId, int $manoObra, int $total, string $fecha, array $lineas): void;
    public function crearEntrega(int $ordenId, int $cuentaId, string $constancia, string $fecha): void;
    public function cambiarEstado(int $ordenId, string $estado, ?int $version = null): void;
    public function guardarMovimiento(int $ordenId, int $actorId, string $accion, string $detalle, string $fecha): void;
}
