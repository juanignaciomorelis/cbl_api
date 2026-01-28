<?php

namespace App\Http\Helper;

class DashboardDataFormatter
{
    /**
     * Formatear datos para mostrar segun el periodo
     *
     * @param array $data
     * @param string|null $startDate
     * @param string|null $endDate
     * @param string|null $period
     * @return array
     */
    public static function formatPeriodData(array $data, ?string $startDate = null, ?string $endDate = null, ?string $period = null): array
    {
        if (empty($startDate) || empty($endDate)) {
            $startDateObj = (new \DateTime('first day of -5 months'));
            $endDateObj = new \DateTime('last day of this month');
        } else {
            $startDateObj = new \DateTime($startDate);
            $endDateObj = new \DateTime($endDate);
        }

        $startMonth = new \DateTime($startDateObj->format('Y-m-01'));
        $endMonthDate = new \DateTime($endDateObj->format('Y-m-t'));
        if ($endDateObj < $endMonthDate) {
            $endMonth = clone $endDateObj;
        } else {
            $endMonth = $endMonthDate;
        }

        $startYear = (int)$startMonth->format('Y');
        $startMonthNum = (int)$startMonth->format('m');
        $endYear = (int)$endMonth->format('Y');
        $endMonthNum = (int)$endMonth->format('m');

        // Si es currentYear, forzar exactamente 12 meses
        if ($period === 'currentYear') {
            $totalMonths = 12;
        } else {
            $totalMonths = ($endYear - $startYear) * 12 + ($endMonthNum - $startMonthNum) + 1;
        }

        $interval = new \DateInterval('P1M');
        
        $strMonths = [
            '01' => 'ENE', '02' => 'FEB', '03' => 'MAR', '04' => 'ABR',
            '05' => 'MAY', '06' => 'JUN', '07' => 'JUL', '08' => 'AGO',
            '09' => 'SEP', '10' => 'OCT', '11' => 'NOV', '12' => 'DIC'
        ];

        $periods_string = [];
        
        // Si es currentYear, generar exactamente 12 meses desde el mes de inicio
        if ($period === 'currentYear') {
            $currentDate = clone $startMonth;
            for ($i = 0; $i < 12; $i++) {
                $periods_string[] = $currentDate->format('Y-m');
                $currentDate->add($interval);
            }
        } else {
            // Para otros periodos, usar la lógica normal
            $datePeriods = new \DatePeriod($startMonth, $interval, $totalMonths);
            $endDateLimit = $endDateObj->format('Y-m');
            foreach($datePeriods as $datePeriod) {
                $periodString = date_format($datePeriod, "Y-m");
                if ($periodString <= $endDateLimit) {
                    $periods_string[] = $periodString;
                }
            }
        }
        
        $rows_periods = [];
        foreach($data as $row) {
            $rows_periods[$row['x']] = $row['y'];
        }

        $response = [];
        foreach($periods_string as $period_string) {
            $date = new \DateTime($period_string);
            
            $y = (key_exists($period_string, $rows_periods)) ? (float) round($rows_periods[$period_string], 2) : 0;
           
            $response[] = [
                'x' => $strMonths[date_format($date, "m")] . " " . date_format($date, "Y"),
                'y' => $y
            ];
        }

        return $response;
    }

    /**
     * Formatear datos por dia (para currentWeek)
     *
     * @param array $data
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    public static function formatDaysData(array $data, ?string $startDate = null, ?string $endDate = null): array
    {
        // Si no se proporcionan fechas, usar ultimos 7 dias por defecto
        if (empty($startDate) || empty($endDate)) {
            $endDateObj = new \DateTime('today');
            $startDateObj = clone $endDateObj;
            $startDateObj->modify('-6 days');
        } else {
            $startDateObj = new \DateTime($startDate);
            $endDateObj = new \DateTime($endDate);
        }

        $dataMap = [];
        foreach ($data as $row) {
            $dataMap[$row['x']] = (float) $row['y'];
        }

        $strMonths = [
            '01' => 'ENE', '02' => 'FEB', '03' => 'MAR', '04' => 'ABR',
            '05' => 'MAY', '06' => 'JUN', '07' => 'JUL', '08' => 'AGO',
            '09' => 'SEP', '10' => 'OCT', '11' => 'NOV', '12' => 'DIC'
        ];

        $response = [];
        $currentDate = clone $startDateObj;
        $interval = new \DateInterval('P1D');
        $endDateObj->setTime(23, 59, 59);

        $days = 0;
        while ($currentDate <= $endDateObj && $days < 7) {
            $dateKey = $currentDate->format('Y-m-d');
            $monthAbbr = $strMonths[$currentDate->format('m')];
            $dayNumber = (int)$currentDate->format('d');

            $y = isset($dataMap[$dateKey]) ? (float) round($dataMap[$dateKey], 2) : 0;

            $response[] = [
                'x' => $dayNumber . " " . $monthAbbr,
                'y' => $y
            ];

            $currentDate->add($interval);
            $days++;
        }

        return $response;
    }

    /**
     * Formatear datos por semana (para currentMonth)
     * Divide el mes en semanas (1-7, 8-14, 15-21, 22-fin del mes) usando datos reales por dia
     *
     * @param array $data
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    public static function formatWeeksData(array $data, ?string $startDate = null, ?string $endDate = null): array
    {
        // Si no se proporcionan fechas, usar mes actual por defecto
        if (empty($startDate) || empty($endDate)) {
            $startDateObj = new \DateTime('first day of this month');
            $endDateObj = new \DateTime('last day of this month');
        } else {
            $startDateObj = new \DateTime($startDate);
            $endDateObj = new \DateTime($endDate);
        }

        $dataMap = [];
        foreach ($data as $row) {
            $dataMap[$row['x']] = (float) $row['y'];
        }

        $strMonths = [
            '01' => 'ENE', '02' => 'FEB', '03' => 'MAR', '04' => 'ABR',
            '05' => 'MAY', '06' => 'JUN', '07' => 'JUL', '08' => 'AGO',
            '09' => 'SEP', '10' => 'OCT', '11' => 'NOV', '12' => 'DIC'
        ];

        $monthAbbr = $strMonths[$startDateObj->format('m')];
        $lastDay = (int)$endDateObj->format('d');
        
        $weeks = [];
        $currentStart = 1;
        
        while ($currentStart <= $lastDay) {
            $currentEnd = min($currentStart + 6, $lastDay);
            $weeks[] = [
                'start' => $currentStart,
                'end' => $currentEnd
            ];
            $currentStart = $currentEnd + 1;
        }

        $response = [];
        $year = $startDateObj->format('Y');
        $month = $startDateObj->format('m');
        
        foreach ($weeks as $week) {
            $weekTotal = 0;
            
            for ($day = $week['start']; $day <= $week['end']; $day++) {
                $dateKey = sprintf('%s-%s-%02d', $year, $month, $day);
                if (isset($dataMap[$dateKey])) {
                    $weekTotal += $dataMap[$dateKey];
                }
            }

            $response[] = [
                'x' => $week['start'] . '-' . $week['end'] . " " . $monthAbbr,
                'y' => (float) round($weekTotal, 2)
            ];
        }

        return $response;
    }
}
