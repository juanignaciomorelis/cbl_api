<?php

namespace App\Http\Helper;

class DashboardGridHelper
{
    /**
     * Punto de entrada principal
     * Genera configuración inicial compacta SOLO si es necesario
     */
    public static function reorganizeGridIfNeeded(array $configuration): array
    {
        $enabled = [];
        $disabled = [];

        foreach ($configuration as $widget) {
            if (!empty($widget['isVisible'])) {
                $enabled[] = $widget;
            } else {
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

        /**
         * 1️⃣ Layout inicial (estable, sin romper orden)
         */
        $initialLayout = self::rebuildGridRowBased($enabled);

        /**
         * 2️⃣ Si no hay huecos reutilizables, no tocamos nada
         */
        if (!self::hasReusableHoles($initialLayout)) {
            return array_merge($initialLayout, $disabled);
        }

        /**
         * 3️⃣ Hay huecos → reordenamiento correctivo (una sola vez)
         *    Widgets grandes primero
         */
        usort($enabled, function ($a, $b) {
            $areaA = $a['grid']['colSpan'] * $a['grid']['rowSpan'];
            $areaB = $b['grid']['colSpan'] * $b['grid']['rowSpan'];
            return $areaB <=> $areaA;
        });

        $fixedLayout = self::rebuildGridMasonry($enabled);

        return array_merge($fixedLayout, $disabled);
    }

    /**
     * Layout clásico row-based (estable)
     */
    private static function rebuildGridRowBased(array $widgets): array
    {
        $grid = [];
        $maxCols = 12;

        foreach ($widgets as &$widget) {
            $colSpan = (int)$widget['grid']['colSpan'];
            $rowSpan = (int)$widget['grid']['rowSpan'];

            $placed = false;
            $row = 0;

            while (!$placed) {
                for ($col = 0; $col <= $maxCols - $colSpan; $col++) {
                    if (!self::collides($grid, $row, $col, $colSpan, $rowSpan)) {
                        $widget['grid']['row'] = $row;
                        $widget['grid']['col'] = $col;

                        for ($r = $row; $r < $row + $rowSpan; $r++) {
                            for ($c = $col; $c < $col + $colSpan; $c++) {
                                $grid["{$r}_{$c}"] = true;
                            }
                        }

                        $placed = true;
                        break;
                    }
                }

                if (!$placed) {
                    $row++;
                }
            }
        }

        return $widgets;
    }

    /**
     * Detecta huecos reales reutilizables
     */
    private static function hasReusableHoles(array $widgets): bool
    {
        $grid = [];
        $maxRow = 0;
        $maxCols = 12;
    
        foreach ($widgets as $w) {
            $row = $w['grid']['row'];
            $col = $w['grid']['col'];
            $rowSpan = $w['grid']['rowSpan'];
            $colSpan = $w['grid']['colSpan'];
    
            $maxRow = max($maxRow, $row + $rowSpan);
    
            for ($r = $row; $r < $row + $rowSpan; $r++) {
                for ($c = $col; $c < $col + $colSpan; $c++) {
                    $grid["{$r}_{$c}"] = true;
                }
            }
        }
    
        // buscar huecos donde ENTRE algún widget
        foreach ($widgets as $candidate) {
            $cColSpan = $candidate['grid']['colSpan'];
            $cRowSpan = $candidate['grid']['rowSpan'];
    
            for ($r = 0; $r < $maxRow; $r++) {
                for ($c = 0; $c <= $maxCols - $cColSpan; $c++) {
                    if (!self::collides($grid, $r, $c, $cColSpan, $cRowSpan)) {
                        // hay un hueco reutilizable
                        return true;
                    }
                }
            }
        }
    
        return false;
    }

    /**
     * Masonry column-based (correctivo)
     */
    private static function rebuildGridMasonry(array $widgets): array
    {
        $maxCols = 12;
        $colHeights = array_fill(0, $maxCols, 0);

        foreach ($widgets as &$widget) {
            $colSpan = (int)$widget['grid']['colSpan'];
            $rowSpan = (int)$widget['grid']['rowSpan'];

            $bestCol = 0;
            $bestHeight = PHP_INT_MAX;

            for ($col = 0; $col <= $maxCols - $colSpan; $col++) {
                $height = max(array_slice($colHeights, $col, $colSpan));
                if ($height < $bestHeight) {
                    $bestHeight = $height;
                    $bestCol = $col;
                }
            }

            $widget['grid']['col'] = $bestCol;
            $widget['grid']['row'] = $bestHeight;

            for ($c = $bestCol; $c < $bestCol + $colSpan; $c++) {
                $colHeights[$c] = $bestHeight + $rowSpan;
            }
        }

        return $widgets;
    }

    /**
     * Detección de colisiones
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
