<?php
namespace App;

// recibe las mismas filas ya filtradas, cada hija decide como mostrarlas
abstract class ReporteCaso
{
    abstract public function render(array $filas): string;

    protected function soles(int|string $cent): string
    {
        return number_format(((int) $cent) / 100, 2, '.', '');
    }

    // suma de las columnas para la fila de totales
    protected function totales(array $filas): array
    {
        return [
            'listas' => array_sum(array_column($filas, 'listas')),
            'entregadas' => array_sum(array_column($filas, 'entregadas')),
            'total_cent' => array_sum(array_column($filas, 'total_cent')),
        ];
    }
}
