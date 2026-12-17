<?php
namespace App;

use Closure;
use DateTimeImmutable;
use DateTimeZone;

// aqui estan las reglas del caso y se decide quien puede hacer que
class ServicioCaso
{
    private Closure $reloj;

    // el reloj se puede pasar desde afuera para fijar la hora en las pruebas
    public function __construct(private RepositorioCaso $repo, ?Closure $reloj = null)
    {
        $this->reloj = $reloj ?? fn () => new DateTimeImmutable('now', new DateTimeZone('America/Lima'));
    }

    private function ahora(): string
    {
        return ($this->reloj)()->format('Y-m-d H:i:s');
    }

    public function tieneRol(int $cuentaId, int $sucursalId, string $rol): bool
    {
        foreach ($this->repo->ambitos($cuentaId) as $a) {
            if ((int) $a['sucursal_id'] === $sucursalId && $a['rol'] === $rol) {
                return true;
            }
        }
        return false;
    }

    // cu06: el permiso sale de la sucursal de la orden + cuenta_ambitos, nunca del formulario
    public function autorizar(int $cuentaId, int $ordenId, ?string $rol): array
    {
        $orden = $this->repo->buscar($ordenId);
        if (!$orden) {
            throw new ErrorCaso('la orden no existe', 404);
        }
        $roles = $rol ? [$rol] : ['recepcion', 'tecnico', 'auditoria'];
        foreach ($roles as $r) {
            if ($this->tieneRol($cuentaId, (int) $orden['sucursal_id'], $r)) {
                return $orden;
            }
        }
        throw new ErrorCaso('acceso denegado: tu rol o tu sucursal no permiten esta accion', 403);
    }

    // todo lo que escribe pasa por aqui: un begin, un commit y un solo lugar donde se revierte
    private function enTransaccion(Closure $trabajo): mixed
    {
        $this->repo->iniciar();
        try {
            $resultado = $trabajo();
            $this->repo->confirmar();
            return $resultado;
        } catch (\Throwable $e) {
            $this->repo->revertir();
            throw $e;
        }
    }

    // relee la orden con for update y revisa que siga en la version que vio el usuario
    private function releer(int $ordenId, int $version, array $estados): array
    {
        $orden = $this->repo->buscar($ordenId, true);
        if ((int) $orden['version'] !== $version) {
            throw new ErrorCaso("la orden ya esta en la version {$orden['version']}, vuelve a revisarla", 409);
        }
        if (!in_array($orden['estado'], $estados, true)) {
            throw new ErrorCaso("la operacion no se puede hacer con la orden en estado {$orden['estado']}", 409);
        }
        return $orden;
    }

    // suma precio pactado por cantidad y la mano de obra una sola vez
    public static function total(array $lineas, int $manoObra): int
    {
        $total = $manoObra;
        foreach ($lineas as $l) {
            $total += (int) $l['cantidad'] * (int) $l['precio_cent'];
        }
        return $total;
    }

    // rf02: guarda la aprobacion de la ultima version
    public function registrarAprobacion(int $cuentaId, int $ordenId, int $version, string $referencia, int $importe): void
    {
        $this->autorizar($cuentaId, $ordenId, 'recepcion');
        $referencia = trim($referencia);
        if ($referencia === '' || mb_strlen($referencia) > 120) {
            throw new ErrorCaso('escribe la referencia del mensaje (maximo 120 caracteres)', 422);
        }

        $this->enTransaccion(function () use ($cuentaId, $ordenId, $version, $referencia, $importe) {
            $this->releer($ordenId, $version, ['Cotizada']);
            $p = $this->repo->presupuesto($ordenId, $version);
            $esperado = self::total($this->repo->lineas((int) $p['id']), (int) $p['mano_obra_cent']);
            if ($importe !== $esperado) {
                throw new ErrorCaso('el importe aceptado no coincide con el total de esta version', 409);
            }
            $fecha = $this->ahora();
            $this->repo->crearAprobacion((int) $p['id'], $referencia, $fecha, $importe, $cuentaId);
            $this->repo->cambiarEstado($ordenId, 'Autorizada');
            $this->repo->guardarMovimiento($ordenId, $cuentaId, 'aprobacion', "version $version aprobada", $fecha);
        });
    }

    // rf02: cualquier cambio al presupuesto crea otra version y la orden vuelve a cotizada
    public function crearVersion(int $cuentaId, int $ordenId, int $version, int $manoObra, array $lineas): void
    {
        $this->autorizar($cuentaId, $ordenId, 'recepcion');
        if ($manoObra < 0) {
            throw new ErrorCaso('la mano de obra no puede ser negativa', 422);
        }
        $validas = array_map('intval', array_column($this->repo->piezas(), 'id'));
        foreach ($lineas as $l) {
            if (!in_array($l['pieza_id'], $validas, true) || $l['cantidad'] < 1 || $l['precio_cent'] < 0) {
                throw new ErrorCaso('hay una pieza, cantidad o precio que no es valido', 422);
            }
        }

        $this->enTransaccion(function () use ($cuentaId, $ordenId, $version, $manoObra, $lineas) {
            $this->releer($ordenId, $version, ['Cotizada', 'Autorizada']);
            $nueva = $version + 1;
            $this->repo->crearVersion($ordenId, $nueva, $manoObra, $lineas);
            $this->repo->cambiarEstado($ordenId, 'Cotizada', $nueva);
            $this->repo->guardarMovimiento($ordenId, $cuentaId, 'nueva_version', "se crea la version $nueva", $this->ahora());
        });
    }

    // rf03 / cu03. $piezasParte llega como [pieza_id => cantidad]
    public function finalizarTrabajo(int $cuentaId, int $ordenId, int $version, array $piezasParte): void
    {
        $this->autorizar($cuentaId, $ordenId, 'tecnico');

        $this->enTransaccion(function () use ($cuentaId, $ordenId, $version, $piezasParte) {
            $orden = $this->releer($ordenId, $version, ['Autorizada']);
            if ((int) $orden['tecnico_id'] !== $cuentaId) {
                throw new ErrorCaso('solo el tecnico asignado puede finalizar esta orden', 409);
            }

            // r01: la aprobacion tiene que ser de la ultima version, no de una anterior
            $p = $this->repo->presupuesto($ordenId, (int) $orden['version']);
            if (!$p || $p['aprobacion_id'] === null) {
                throw new ErrorCaso('la ultima version del presupuesto no esta aprobada', 409);
            }

            $lineas = $this->repo->lineas((int) $p['id']);
            $aprobado = [];
            foreach ($lineas as $l) {
                $aprobado[(int) $l['pieza_id']] = (int) $l['cantidad'];
            }
            ksort($aprobado);
            ksort($piezasParte);
            if ($aprobado !== $piezasParte) {
                throw new ErrorCaso('las piezas o cantidades del parte no coinciden con lo aprobado', 409);
            }

            // sin lineas no entra al foreach: esa es la rama de solo mano de obra
            // r02: si una pieza no alcanza se lanza el error y el rollback devuelve las anteriores
            foreach ($lineas as $l) {
                if (!$this->repo->descontar((int) $orden['sucursal_id'], (int) $l['pieza_id'], (int) $l['cantidad'])) {
                    throw new ErrorCaso("stock insuficiente de {$l['nombre']}, no se desconto nada", 409);
                }
            }

            $fecha = $this->ahora();
            $manoObra = (int) $p['mano_obra_cent'];
            $this->repo->crearParte($ordenId, (int) $p['id'], $cuentaId, $manoObra, self::total($lineas, $manoObra), $fecha, $lineas);
            $this->repo->cambiarEstado($ordenId, 'Lista para entrega');
            $detalle = $lineas ? 'parte con repuestos' : 'parte solo mano de obra';
            $this->repo->guardarMovimiento($ordenId, $cuentaId, 'finalizacion', "$detalle, version $version", $fecha);
        });
    }

    // rf04: entrega por unica vez, comprobando el codigo de retiro
    public function entregar(int $cuentaId, int $ordenId, string $codigo): string
    {
        $this->autorizar($cuentaId, $ordenId, 'recepcion');

        return $this->enTransaccion(function () use ($cuentaId, $ordenId, $codigo) {
            $orden = $this->repo->buscar($ordenId, true);
            if ($orden['estado'] !== 'Lista para entrega') {
                throw new ErrorCaso("no se puede entregar una orden en estado {$orden['estado']}", 409);
            }
            if (!password_verify(trim($codigo), $orden['retiro_hash'])) {
                throw new ErrorCaso('el codigo de retiro no es correcto', 409);
            }
            $fecha = $this->ahora();
            $constancia = 'ENT-' . $orden['codigo'] . '-' . strtoupper(bin2hex(random_bytes(3)));
            $this->repo->crearEntrega($ordenId, $cuentaId, $constancia, $fecha);
            $this->repo->cambiarEstado($ordenId, 'Entregada');
            $this->repo->guardarMovimiento($ordenId, $cuentaId, 'entrega', "constancia $constancia", $fecha);
            return $constancia;
        });
    }

    // rf05: la vista y el csv llaman a este mismo metodo, por eso no pueden dar distinto
    public function resumen(int $cuentaId, ?int $sucursalId, ?int $tecnicoId): array
    {
        $auditadas = [];
        foreach ($this->repo->ambitos($cuentaId) as $a) {
            if ($a['rol'] === 'auditoria') {
                $auditadas[] = (int) $a['sucursal_id'];
            }
        }
        if (!$auditadas || ($sucursalId !== null && !in_array($sucursalId, $auditadas, true))) {
            throw new ErrorCaso('acceso denegado: no auditas esa sucursal', 403);
        }
        return $this->repo->resumen($cuentaId, $sucursalId, $tecnicoId);
    }
}
