<?php
namespace App;

class ReporteVista extends ReporteCaso
{
    // arma la tabla html del resumen
    public function render(array $filas): string
    {
        $e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $html = '<div class="tabla"><table><thead><tr><th>Sucursal</th><th>Técnico</th><th>Listas</th><th>Entregadas</th><th>Importe (S/)</th></tr></thead><tbody>';
        foreach ($filas as $f) {
            $html .= "<tr><td>{$e($f['sucursal'])}</td><td>{$e($f['tecnico'])}</td><td>{$e($f['listas'])}</td><td>{$e($f['entregadas'])}</td><td>{$this->soles($f['total_cent'])}</td></tr>";
        }
        if (!$filas) {
            $html .= '<tr><td colspan="5">no hay reparaciones finalizadas con esos filtros</td></tr>';
        }
        $t = $this->totales($filas);
        return $html . "</tbody><tfoot><tr><th colspan=\"2\">Total</th><th>{$t['listas']}</th><th>{$t['entregadas']}</th><th>{$this->soles($t['total_cent'])}</th></tr></tfoot></table></div>";
    }
}
