<?php

namespace App\Http\Helper;

use DateTimeZone;

class DashboardDateHelper
{
    /**
     * Formatear rango de fechas como DD/MM al DD/MM
     *
     * @param string $startDate
     * @param string $endDate
     * @return string
     */
    public static function formatDateRange(string $startDate, string $endDate): string
    {
        try {
            $startDateOnly = explode(' ', $startDate)[0];
            $endDateOnly = explode(' ', $endDate)[0];
            
            if (empty($startDateOnly) || empty($endDateOnly)) {
                return 'N/A';
            }
            
            $start = new \DateTime($startDateOnly);
            $end = new \DateTime($endDateOnly);
            
            return $start->format('d/m') . ' al ' . $end->format('d/m');
        } catch (\Exception $e) {
            return 'N/A';
        }
    }

    /**
     * Obtener el inicio de la semana anterior (lunes)
     *
     * @return string
     */
    public static function getLastWeekStart(): string
    {
        $lastWeek = new \DateTime('last week monday');
        return $lastWeek->format('Y-m-d');
    }

    /**
     * Obtener el final de la semana anterior (domingo)
     *
     * @return string
     */
    public static function getLastWeekEnd(): string
    {
        $lastWeek = new \DateTime('last week sunday');
        return $lastWeek->format('Y-m-d');
    }

    /**
     * Calcular rango de fechas según el periodo
     *
     * @param string|null $period
     * @return array
     */
    public static function calculateDateRangeForPeriod(?string $period): array
    {
        // Timezone común para todas las fechas
        $timezone = new DateTimeZone('America/Argentina/Buenos_Aires');
        
        // Fechas comunes que se repiten
        $yesterday = new \DateTime('yesterday 23:59:59', $timezone);
        $lastMonday = new \DateTime('last week monday', $timezone);
        $lastSunday = new \DateTime('last week sunday', $timezone);

        if (empty($period)) {
            return [
                'start' => $lastMonday->format('Y-m-d 00:00:00'),
                'end' => $lastSunday->format('Y-m-d 23:59:59')
            ];
        }

        switch ($period) {
            case 'lastWeek':
                return [
                    'start' => $lastMonday->format('Y-m-d 00:00:00'),
                    'end' => $lastSunday->format('Y-m-d 23:59:59')
                ];

            case 'currentMonth':
                $firstDay = new \DateTime('first day of this month', $timezone);
                return [
                    'start' => $firstDay->format('Y-m-d 00:00:00'),
                    'end' => $yesterday->format('Y-m-d 23:59:59')
                ];

            case 'last3Months':
                $now = new \DateTime('now', $timezone);
                $currentYear = (int)$now->format('Y');
                $currentMonth = (int)$now->format('m');
                
                $startMonth = $currentMonth - 2;
                $startYear = $currentYear;
                if ($startMonth <= 0) {
                    $startMonth += 12;
                    $startYear -= 1;
                }
                
                $firstDay = new \DateTime(sprintf('%04d-%02d-01', $startYear, $startMonth), $timezone);
                
                return [
                    'start' => $firstDay->format('Y-m-d 00:00:00'),
                    'end' => $yesterday->format('Y-m-d 23:59:59')
                ];

            case 'last6Months':
                $now = new \DateTime('now', $timezone);
                $currentYear = (int)$now->format('Y');
                $currentMonth = (int)$now->format('m');
                
                $startMonth = $currentMonth - 5;
                $startYear = $currentYear;
                if ($startMonth <= 0) {
                    $startMonth += 12;
                    $startYear -= 1;
                }
                
                $firstDay = new \DateTime(sprintf('%04d-%02d-01', $startYear, $startMonth), $timezone);
                
                return [
                    'start' => $firstDay->format('Y-m-d 00:00:00'),
                    'end' => $yesterday->format('Y-m-d 23:59:59')
                ];

            case 'currentYear':
                // Filtrar últimos 12 meses incluyendo el mes actual
                $now = new \DateTime('now', $timezone);
                $currentYear = (int)$now->format('Y');
                $currentMonth = (int)$now->format('m');
                
                // Calcular el mes de inicio (12 meses atrás desde el mes actual)
                $startMonth = $currentMonth - 11;
                $startYear = $currentYear;
                if ($startMonth <= 0) {
                    $startMonth += 12;
                    $startYear -= 1;
                }
                
                $firstDay = new \DateTime(sprintf('%04d-%02d-01', $startYear, $startMonth), $timezone);
                return [
                    'start' => $firstDay->format('Y-m-d 00:00:00'),
                    'end' => $yesterday->format('Y-m-d 23:59:59')
                ];

            default:
                return [
                    'start' => $lastMonday->format('Y-m-d 00:00:00'),
                    'end' => $lastSunday->format('Y-m-d 23:59:59')
                ];
        }
    }

    /**
     * Obtener rango de fechas según el período
     *
     * @param string $period
     * @return array
     */
    public static function getDateRangeForPeriod(string $period): array
    {
        switch ($period) {
            case 'current_month':
                return [
                    'start' => date('Y-m-01'),
                    'end' => date('Y-m-t')
                ];
                
            case 'last_month':
                return [
                    'start' => date('Y-m-01', strtotime('first day of last month')),
                    'end' => date('Y-m-t', strtotime('last day of last month'))
                ];
                
            case 'last_year_same_month':
                return [
                    'start' => date('Y-m-01', strtotime('-1 year')),
                    'end' => date('Y-m-t', strtotime('-1 year'))
                ];
                
            default:
                return [
                    'start' => date('Y-m-01'),
                    'end' => date('Y-m-t')
                ];
        }
    }
}
