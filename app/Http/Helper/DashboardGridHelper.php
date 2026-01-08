<?php

namespace App\Http\Helper;

class DashboardGridHelper
{
    /**
     * Reconstruye la grilla desde cero, solo para widgets visibles
     *
     * @param array $configuration
     * @return array
     */
    public static function reorganizeGridIfNeeded(array $configuration): array
    {
        $enabled = [];
        $disabled = [];

        foreach ($configuration as $widget) {
            if (!empty($widget['isVisible'])) {
                $enabled[] = $widget;
            } else {
                // Limpiar grid de los no visibles
                if (isset($widget['grid'])) {
                    $widget['grid']['row'] = null;
                    $widget['grid']['col'] = null;
                }
                $disabled[] = $widget;
            }
        }

        if (empty($enabled)) {
            return array_merge($enabled, $disabled);
        }

        // Siempre reconstruir desde cero
        $enabled = self::rebuildGrid($enabled);

        return array_merge($enabled, $disabled);
    }

    /**
     * Reconstruye la grilla desde cero para widgets visibles
     *
     * @param array $widgets
     * @return array
     */
    private static function rebuildGrid(array $widgets): array
    {
        $grid = [];
        $maxCols = 12;

        foreach ($widgets as &$widget) {
            $colSpan = (int)$widget['grid']['colSpan'];
            $rowSpan = (int)$widget['grid']['rowSpan'];

            // ⬇️ empezar arriba
            $row = 0;

            // ⬅️➡️ intentar todas las columnas posibles
            for ($tryCol = 0; $tryCol <= $maxCols - $colSpan; $tryCol++) {
                if (!self::collides($grid, $row, $tryCol, $colSpan, $rowSpan)) {
                    $col = $tryCol;
                    break;
                }
            }

            // ⬇️ si no entra en la fila 0, bajar
            while (self::collides($grid, $row, $col ?? 0, $colSpan, $rowSpan)) {
                $row++;
                for ($tryCol = 0; $tryCol <= $maxCols - $colSpan; $tryCol++) {
                    if (!self::collides($grid, $row, $tryCol, $colSpan, $rowSpan)) {
                        $col = $tryCol;
                        break;
                    }
                }
            }

            $widget['grid']['row'] = $row;
            $widget['grid']['col'] = $col;

            // ocupar grilla
            for ($r = $row; $r < $row + $rowSpan; $r++) {
                for ($c = $col; $c < $col + $colSpan; $c++) {
                    $grid["{$r}_{$c}"] = true;
                }
            }
        }
        unset($widget);

        return $widgets;
    }

    /**
     * Verifica si una celda colisiona con otra celda en la grilla
     *
     * @param array $grid
     * @param int $row
     * @param int $col
     * @param int $colSpan
     * @param int $rowSpan
     * @return bool
     */
    private static function collides(
        array $grid,
        int $row,
        int $col,
        int $colSpan,
        int $rowSpan
    ): bool {
        for ($r = $row; $r < $row + $rowSpan; $r++) {
            for ($c = $col; $c < $col + $colSpan; $c++) {
                if (isset($grid["{$r}_{$c}"])) {
                    return true;
                }
            }
        }
        return false;
    }
}

