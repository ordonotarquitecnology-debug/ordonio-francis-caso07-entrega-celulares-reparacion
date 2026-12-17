<?php
namespace App;

class ReporteCsv extends ReporteCaso
{
    // las mismas filas y totales de la vista, pero en csv
    public function render(array $filas): string
    {
        $f = fopen('php://temp', 'r+');
        $linea = fn (array $datos) => fputcsv($f, $datos, ',', '"', '');
        $linea(['Sucursal', 'Técnico', 'Listas', 'Entregadas', 'Importe (S/)']);
        foreach ($filas as $r) {
            $linea([$r['sucursal'], $r['tecnico'], $r['listas'], $r['entregadas'], $this->soles($r['total_cent'])]);
        }
        $t = $this->totales($filas);
        $linea(['Total', '', $t['listas'], $t['entregadas'], $this->soles($t['total_cent'])]);
        rewind($f);
        // el bom es para que excel lea bien las tildes
        return "\xEF\xBB\xBF" . stream_get_contents($f);
    }
}
