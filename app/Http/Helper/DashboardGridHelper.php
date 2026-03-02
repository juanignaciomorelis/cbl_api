<?php

namespace App\Http\Helper;

class DashboardGridHelper
{
    private const MAX_COLS = 12;

    public static function generateOptimalGrid(array $configuration): array
    {
        $enabled = [];
        $disabled = [];

        foreach ($configuration as $widget) {
            if (!empty($widget['isVisible'])) {
                // ignoramos posición previa
                $widget['grid']['row'] = null;
                $widget['grid']['col'] = null;
                $enabled[] = $widget;
            } else {
                $widget['grid']['row'] = null;
                $widget['grid']['col'] = null;
                $disabled[] = $widget;
            }
        }

        if (empty($enabled)) {
            return array_merge($enabled, $disabled);
        }

        /**
         * Orden geométrico (Tetris-like)
         */
        usort($enabled, function ($a, $b) {
            $areaA = $a['grid']['colSpan'] * $a['grid']['rowSpan'];
            $areaB = $b['grid']['colSpan'] * $b['grid']['rowSpan'];

            if ($areaA !== $areaB) {
                return $areaB <=> $areaA;
            }

            return $b['grid']['rowSpan'] <=> $a['grid']['rowSpan'];
        });

        /**
         * Simulación de grilla
         */
        $occupied = [];
        $result = [];

        foreach ($enabled as $widget) {
            $colSpan = (int) $widget['grid']['colSpan'];
            $rowSpan = (int) $widget['grid']['rowSpan'];

            $placed = false;
            $row = 0;

            while (!$placed) {
                for ($col = 0; $col <= self::MAX_COLS - $colSpan; $col++) {
                    if (!self::collides($occupied, $row, $col, $rowSpan, $colSpan)) {
                        self::occupy($occupied, $row, $col, $rowSpan, $colSpan);

                        $widget['grid']['row'] = $row;
                        $widget['grid']['col'] = $col;
                        $result[] = $widget;

                        $placed = true;
                        break;
                    }
                }
                if (!$placed) {
                    $row++;
                }
            }
        }

        return array_merge($result, $disabled);
    }

    private static function collides(
        array $occupied,
        int $row,
        int $col,
        int $rowSpan,
        int $colSpan
    ): bool {
        for ($r = $row; $r < $row + $rowSpan; $r++) {
            for ($c = $col; $c < $col + $colSpan; $c++) {
                if (isset($occupied["{$r}_{$c}"])) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function occupy(
        array &$occupied,
        int $row,
        int $col,
        int $rowSpan,
        int $colSpan
    ): void {
        for ($r = $row; $r < $row + $rowSpan; $r++) {
            for ($c = $col; $c < $col + $colSpan; $c++) {
                $occupied["{$r}_{$c}"] = true;
            }
        }
    }
}
