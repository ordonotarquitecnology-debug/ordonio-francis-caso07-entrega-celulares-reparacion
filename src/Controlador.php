<?php
namespace App;

// recibe la peticion, llama al servicio y elige la vista. no tiene sql ni reglas
class Controlador
{
    public function __construct(
        private RepositorioCaso $repo,
        private ServicioCaso $servicio,
        private Autor $autor
    ) {
    }

    public function atender(): void
    {
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        try {
            $post ? $this->procesarPost() : $this->procesarGet();
        } catch (ErrorCaso $e) {
            http_response_code($e->getCode());
            $this->vista('error', ['mensaje' => $e->getMessage(), 'codigo' => $e->getCode()]);
        } catch (\Throwable $e) {
            // el detalle va al log, al usuario solo se le dice que se revirtio
            error_log((string) $e);
            http_response_code(500);
            $this->vista('error', ['mensaje' => 'ocurrio un error y la operacion fue revertida', 'codigo' => 500]);
        }
    }

    private function procesarGet(): void
    {
        $ruta = $_GET['ruta'] ?? 'ordenes';
        $cuenta = $this->autor->id();
        if ($ruta === 'login' || $cuenta === null) {
            $this->vista('login');
            return;
        }
        match ($ruta) {
            'ordenes' => $this->vista('listado', ['ordenes' => $this->repo->listarOrdenes($cuenta)]),
            'orden'   => $this->mostrarDetalle($cuenta, $this->entero($_GET['id'] ?? null)),
            'resumen' => $this->mostrarResumen($cuenta, false),
            'csv'     => $this->mostrarResumen($cuenta, true),
            default   => throw new ErrorCaso('la pagina no existe', 404),
        };
    }

    public function procesarPost(): void
    {
        if (!Autor::tokenValido($_POST['csrf'] ?? null)) {
            throw new ErrorCaso('el formulario vencio, vuelve a cargar la pagina', 403);
        }
        $accion = $_POST['accion'] ?? '';

        if ($accion === 'entrar') {
            if ($this->autor->entrar($this->texto('usuario'), $this->texto('clave'))) {
                $this->ir('?ruta=ordenes');
            }
            $this->aviso('error', 'usuario o clave incorrectos');
            $this->ir('?ruta=login');
        }
        if ($accion === 'salir') {
            $this->autor->salir();
            $this->ir('?ruta=login');
        }

        $cuenta = $this->autor->id() ?? throw new ErrorCaso('inicia sesion primero', 403);
        $id = $this->entero($_POST['id'] ?? null);

        switch ($accion) {
            case 'aprobar':
                $this->servicio->registrarAprobacion($cuenta, $id, $this->entero($_POST['version'] ?? null), $this->texto('referencia'), $this->centimos($this->texto('importe')));
                $this->aviso('ok', 'aprobacion registrada, la orden quedo autorizada');
                break;
            case 'version':
                $this->servicio->crearVersion($cuenta, $id, $this->entero($_POST['version'] ?? null), $this->centimos($this->texto('mano_obra')), $this->leerLineas());
                $this->aviso('ok', 'nueva version creada, la orden volvio a cotizada');
                break;
            case 'finalizar':
                $this->servicio->finalizarTrabajo($cuenta, $id, $this->entero($_POST['version'] ?? null), $this->leerParte());
                $this->aviso('ok', 'reparacion finalizada, la orden esta lista para entrega');
                break;
            case 'entregar':
                $constancia = $this->servicio->entregar($cuenta, $id, $this->texto('codigo'));
                $this->aviso('ok', "equipo entregado. constancia $constancia");
                break;
            default:
                throw new ErrorCaso('accion no reconocida', 422);
        }
        // post/redirect/get: si recargan la pagina se repite el get y no el post
        $this->ir("?ruta=orden&id=$id");
    }

    public function mostrarDetalle(int $cuenta, int $id): void
    {
        $orden = $this->servicio->autorizar($cuenta, $id, null);
        $versiones = $this->repo->versiones($id);
        foreach ($versiones as &$v) {
            $v['lineas'] = $this->repo->lineas((int) $v['id']);
            $v['total'] = ServicioCaso::total($v['lineas'], (int) $v['mano_obra_cent']);
        }
        unset($v);
        $sucursal = (int) $orden['sucursal_id'];
        $this->vista('detalle', [
            'orden' => $orden,
            'versiones' => $versiones,
            'piezas' => $this->repo->piezas(),
            'historial' => $this->repo->historial($id),
            'parte' => $this->repo->parte($id),
            'entrega' => $this->repo->entrega($id),
            // esto solo decide que botones se ven, el permiso se vuelve a revisar en el post
            'esRecepcion' => $this->servicio->tieneRol($cuenta, $sucursal, 'recepcion'),
            'esAsignado' => (int) $orden['tecnico_id'] === $cuenta && $this->servicio->tieneRol($cuenta, $sucursal, 'tecnico'),
        ]);
    }

    private function mostrarResumen(int $cuenta, bool $csv): void
    {
        $sucursal = $this->opcional($_GET['sucursal'] ?? '');
        $tecnico = $this->opcional($_GET['tecnico'] ?? '');
        $filas = $this->servicio->resumen($cuenta, $sucursal, $tecnico);

        if ($csv) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="resumen.csv"');
            echo (new ReporteCsv())->render($filas);
            return;
        }
        $mias = array_column(
            array_filter($this->repo->ambitos($cuenta), fn ($a) => $a['rol'] === 'auditoria'),
            'sucursal_id'
        );
        $this->vista('resumen', [
            'tabla' => (new ReporteVista())->render($filas),
            'sucursales' => array_filter($this->repo->sucursales(), fn ($s) => in_array($s['id'], $mias)),
            'tecnicos' => $this->repo->tecnicos(),
            'sucursal' => $sucursal,
            'tecnico' => $tecnico,
        ]);
    }

    private function texto(string $campo): string
    {
        $v = $_POST[$campo] ?? '';
        return is_string($v) ? $v : '';
    }

    private function entero(mixed $v): int
    {
        $n = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $n !== false ? $n : throw new ErrorCaso('el identificador no es valido', 422);
    }

    private function opcional(mixed $v): ?int
    {
        return $v === '' ? null : $this->entero($v);
    }

    // pasa "45" o "45.50" a centimos, asi no hago cuentas con decimales
    private function centimos(string $v): int
    {
        if (!preg_match('/^(\d{1,6})(?:\.(\d{1,2}))?$/', trim($v), $m)) {
            throw new ErrorCaso('escribe un importe valido, por ejemplo 45 o 45.50', 422);
        }
        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    }

    // lineas del formulario de nueva version. cantidad 0 o vacia = esa pieza no va
    private function leerLineas(): array
    {
        $lineas = [];
        $precios = (array) ($_POST['precio'] ?? []);
        foreach ((array) ($_POST['cantidad'] ?? []) as $pieza => $cantidad) {
            if ($cantidad === '' || $cantidad === '0') {
                continue;
            }
            $lineas[] = [
                'pieza_id' => $this->entero($pieza),
                'cantidad' => $this->entero($cantidad),
                'precio_cent' => $this->centimos(is_string($precios[$pieza] ?? null) ? $precios[$pieza] : ''),
            ];
        }
        return $lineas;
    }

    // piezas que el tecnico declara haber usado
    private function leerParte(): array
    {
        $parte = [];
        foreach ((array) ($_POST['usado'] ?? []) as $pieza => $cantidad) {
            if ($cantidad === '' || $cantidad === '0') {
                continue;
            }
            $parte[$this->entero($pieza)] = $this->entero($cantidad);
        }
        return $parte;
    }

    private function aviso(string $tipo, string $mensaje): void
    {
        $_SESSION['aviso'] = [$tipo, $mensaje];
    }

    private function ir(string $destino): never
    {
        header("Location: $destino", true, 303);
        exit;
    }

    private function vista(string $nombre, array $datos = []): void
    {
        $e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $soles = fn ($c) => 'S/ ' . number_format(((int) $c) / 100, 2);
        $csrf = Autor::token();
        $aviso = $_SESSION['aviso'] ?? null;
        unset($_SESSION['aviso']);
        $usuario = $_SESSION['nombre'] ?? null;
        extract($datos);
        $carpeta = __DIR__ . '/../vistas';
        require "$carpeta/cabecera.php";
        require "$carpeta/$nombre.php";
        echo '</main></body></html>';
    }
}
