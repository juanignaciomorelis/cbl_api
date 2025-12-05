<?php

namespace App\Http\Helper;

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
     * @param string $period
     * @return array
     */
    public static function calculateDateRangeForPeriod(string $period): array
    {
        if (empty($period)) {
            $lastMonday = new \DateTime('last week monday');
            $lastSunday = new \DateTime('last week sunday');
            return [
                'start' => $lastMonday->format('Y-m-d'),
                'end' => $lastSunday->format('Y-m-d 23:59:59')
            ];
        }

        switch ($period) {
            case 'lastWeek':
                $lastMonday = new \DateTime('last week monday');
                $lastSunday = new \DateTime('last week sunday');
                return [
                    'start' => $lastMonday->format('Y-m-d'),
                    'end' => $lastSunday->format('Y-m-d 23:59:59')
                ];

            case 'currentMonth':
                $firstDay = new \DateTime('first day of this month');
                $lastDay = new \DateTime('last day of this month');
                return [
                    'start' => $firstDay->format('Y-m-d'),
                    'end' => $lastDay->format('Y-m-d 23:59:59')
                ];

            case 'last3Months':
                $now = new \DateTime();
                $currentYear = (int)$now->format('Y');
                $currentMonth = (int)$now->format('m');
                
                $startMonth = $currentMonth - 2;
                $startYear = $currentYear;
                if ($startMonth <= 0) {
                    $startMonth += 12;
                    $startYear -= 1;
                }
                
                $firstDay = new \DateTime(sprintf('%04d-%02d-01', $startYear, $startMonth));
                $lastDay = new \DateTime('last day of this month');
                
                return [
                    'start' => $firstDay->format('Y-m-d'),
                    'end' => $lastDay->format('Y-m-d 23:59:59')
                ];

            case 'last6Months':
                $now = new \DateTime();
                $currentYear = (int)$now->format('Y');
                $currentMonth = (int)$now->format('m');
                
                $startMonth = $currentMonth - 5;
                $startYear = $currentYear;
                if ($startMonth <= 0) {
                    $startMonth += 12;
                    $startYear -= 1;
                }
                
                $firstDay = new \DateTime(sprintf('%04d-%02d-01', $startYear, $startMonth));
                $lastDay = new \DateTime('last day of this month');
                
                return [
                    'start' => $firstDay->format('Y-m-d'),
                    'end' => $lastDay->format('Y-m-d 23:59:59')
                ];

            case 'currentYear':
                $firstDay = new \DateTime('first day of January this year');
                $lastDay = new \DateTime('last day of December this year');
                return [
                    'start' => $firstDay->format('Y-m-d'),
                    'end' => $lastDay->format('Y-m-d 23:59:59')
                ];

            default:
                $lastMonday = new \DateTime('last week monday');
                $lastSunday = new \DateTime('last week sunday');
                return [
                    'start' => $lastMonday->format('Y-m-d'),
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
