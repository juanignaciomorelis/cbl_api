<?php

namespace App\Data;


use Carbon\Carbon;

class TrainingMocks
{
    public static function all(): array
    {
        $now = now();

        return [
            // 1. Capacitación de HOY (próxima capacitación)
            [
                'IDCapacitacion' => 1,
                'IDUsuario' => 1,
                'Titulo' => 'Introducción a Contabilidad para PYMEs',
                'Descripcion' => 'Conceptos básicos de contabilidad: activos, pasivos, patrimonio, ingresos y gastos. Cómo registrar operaciones diarias y preparar estados financieros básicos.',
                'FechaInicio' => $now->copy()->format('Y-m-d'),
                'FechaFin' => $now->copy()->format('Y-m-d'),
                'HoraInicio' => '10:00:00',
                'HoraFin' => '12:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/contabilidad-intro',
                'LinkVideo' => null,
                'Estado' => 'draft',
            ],

            // 2. Capacitación de MAÑANA
            [
                'IDCapacitacion' => 2,
                'IDUsuario' => 2,
                'Titulo' => 'Cierre Contable Mensual y Ajustes',
                'Descripcion' => 'Procedimientos para realizar cierres mensuales: provisiones, amortizaciones, reclasificaciones y ajustes de conciliación para cerrar correctamente el mes.',
                'FechaInicio' => $now->copy()->addDay()->format('Y-m-d'),
                'FechaFin' => $now->copy()->addDay()->format('Y-m-d'),
                'HoraInicio' => '15:00:00',
                'HoraFin' => '17:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/cierre-contable',
                'LinkVideo' => null,
                'Estado' => 'published',
            ],

            // 3. Capacitación en 3 DÍAS
            [
                'IDCapacitacion' => 3,
                'IDUsuario' => 2,
                'Titulo' => 'Impuestos IVA y Retenciones',
                'Descripcion' => 'Cómo calcular, declarar y registrar IVA y retenciones aplicables según normativa; emisión de comprobantes y manejo en el sistema contable.',
                'FechaInicio' => $now->copy()->addDays(3)->format('Y-m-d'),
                'FechaFin' => $now->copy()->addDays(3)->format('Y-m-d'),
                'HoraInicio' => '09:00:00',
                'HoraFin' => '11:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/impuestos-iva',
                'LinkVideo' => null,
                'Estado' => 'published',
            ],

            // 4. Capacitación en 5 DÍAS
            [
                'IDCapacitacion' => 4,
                'IDUsuario' => 3,
                'Titulo' => 'Facturación Electrónica y Registro en el Sistema',
                'Descripcion' => 'Configuración y flujo de facturación electrónica: emisión, recepción, registro y conciliación de facturas en el sistema contable.',
                'FechaInicio' => $now->copy()->addDays(5)->format('Y-m-d'),
                'FechaFin' => $now->copy()->addDays(5)->format('Y-m-d'),
                'HoraInicio' => '14:00:00',
                'HoraFin' => '16:30:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/facturacion-electronica',
                'LinkVideo' => null,
                'Estado' => 'published',
            ],

            // 5. Capacitación en 1 SEMANA
            [
                'IDCapacitacion' => 5,
                'IDUsuario' => 3,
                'Titulo' => 'Conciliación Bancaria y Gestión de Caja',
                'Descripcion' => 'Técnicas de conciliación bancaria, registro de movimientos, manejo de diferencias y buenas prácticas para la gestión de caja y bancos.',
                'FechaInicio' => $now->copy()->addWeek()->format('Y-m-d'),
                'FechaFin' => $now->copy()->addWeek()->format('Y-m-d'),
                'HoraInicio' => '11:00:00',
                'HoraFin' => '13:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/conciliacion-bancaria',
                'LinkVideo' => null,
                'Estado' => 'published',
            ],

            // 6. Capacitación en 10 DÍAS
            [
                'IDCapacitacion' => 6,
                'IDUsuario' => 1,
                'Titulo' => 'Asientos Contables y Catalogo de Cuentas',
                'Descripcion' => 'Cómo construir y mantener el catálogo de cuentas, y registrar asientos contables correctamente según normas contables.',
                'FechaInicio' => $now->copy()->addDays(10)->format('Y-m-d'),
                'FechaFin' => $now->copy()->addDays(10)->format('Y-m-d'),
                'HoraInicio' => '16:00:00',
                'HoraFin' => '18:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/asientos-contables',
                'LinkVideo' => null,
                'Estado' => 'published',
            ],

            // 7. Capacitación en 2 SEMANAS
            [
                'IDCapacitacion' => 7,
                'IDUsuario' => 2,
                'Titulo' => 'Reportes Financieros: Balance y Pérdidas y Ganancias',
                'Descripcion' => 'Interpretación y generación de reportes financieros: balance general, estado de resultados y su uso para la toma de decisiones.',
                'FechaInicio' => $now->copy()->addWeeks(2)->format('Y-m-d'),
                'FechaFin' => $now->copy()->addWeeks(2)->format('Y-m-d'),
                'HoraInicio' => '10:00:00',
                'HoraFin' => '12:30:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/reportes-financieros',
                'LinkVideo' => null,
                'Estado' => 'published',
            ],

            // 8. Capacitación MES PRÓXIMO
            [
                'IDCapacitacion' => 8,
                'IDUsuario' => 3,
                'Titulo' => 'Control de Inventarios y Costeo',
                'Descripcion' => 'Métodos de valuación de inventarios (FIFO, LIFO, promedio), control en el sistema contable y su impacto en costos y resultados.',
                'FechaInicio' => $now->copy()->addMonth()->startOfMonth()->addDays(5)->format('Y-m-d'),
                'FechaFin' => $now->copy()->addMonth()->startOfMonth()->addDays(5)->format('Y-m-d'),
                'HoraInicio' => '10:00:00',
                'HoraFin' => '13:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/control-inventarios',
                'LinkVideo' => null,
                'Estado' => 'published',
            ],

            // 9. Capacitación MES PRÓXIMO (sin video)
            [
                'IDCapacitacion' => 9,
                'IDUsuario' => 1,
                'Titulo' => 'Gestión de Presupuestos y Forecast',
                'Descripcion' => 'Cómo preparar presupuestos operativos y financieros, técnicas de forecast y seguimiento en el sistema contable.',
                'FechaInicio' => $now->copy()->addMonth()->addWeek()->format('Y-m-d'),
                'FechaFin' => $now->copy()->addMonth()->addWeek()->format('Y-m-d'),
                'HoraInicio' => '14:00:00',
                'HoraFin' => '16:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/presupuestos-forecast',
                'LinkVideo' => null,
                'Estado' => 'published',
            ],

            // 10. Capacitación en 2 MESES
            [
                'IDCapacitacion' => 10,
                'IDUsuario' => 2,
                'Titulo' => 'Auditoría Interna y Controles',
                'Descripcion' => 'Buenas prácticas para auditoría interna: diseño de controles, pruebas de cumplimiento y preparación para auditorías externas.',
                'FechaInicio' => $now->copy()->addMonths(2)->format('Y-m-d'),
                'FechaFin' => $now->copy()->addMonths(2)->format('Y-m-d'),
                'HoraInicio' => '09:00:00',
                'HoraFin' => '12:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/auditoria-interna',
                'LinkVideo' => null,
                'Estado' => 'published',
            ],

            // 11. Capacitación PASADA (NO debe aparecer en resultados)
            [
                'IDCapacitacion' => 11,
                'IDUsuario' => 3,
                'Titulo' => 'Capacitación Pasada - NO MOSTRAR',
                'Descripcion' => 'Esta capacitación ya pasó y NO debe aparecer en ningún endpoint.',
                'FechaInicio' => $now->copy()->subWeek()->format('Y-m-d'),
                'FechaFin' => $now->copy()->subWeek()->format('Y-m-d'),
                'HoraInicio' => '10:00:00',
                'HoraFin' => '12:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/pasada',
                'LinkVideo' => null,
                'Estado' => 'published',
            ],

            // 12. Capacitación con estado INACTIVO (NO debe aparecer)
            [
                'IDCapacitacion' => 12,
                'IDUsuario' => 1,
                'Titulo' => 'Capacitación Cancelada',
                'Descripcion' => 'Esta capacitación está inactiva/cancelada y no debe mostrarse.',
                'FechaInicio' => $now->copy()->addDays(7)->format('Y-m-d'),
                'FechaFin' => $now->copy()->addDays(7)->format('Y-m-d'),
                'HoraInicio' => '15:00:00',
                'HoraFin' => '17:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/cancelada',
                'LinkVideo' => null,
                'Estado' => 'archived',
            ],
        ];
    }

    /**
     * Get future trainings (exclude past and archived)
     *
     * @return array
     */
    public static function future(): array
    {
        $now = Carbon::now();

        return array_values(array_filter(self::all(), function ($training) use ($now) {
            $startDate = Carbon::parse($training['FechaInicio']);

            // Exclude archived trainings
            $isNotArchived = !isset($training['Estado']) || strtolower($training['Estado']) !== 'archived';

            return ($startDate->isToday() || $startDate->isFuture()) && $isNotArchived;
        }));
    }

    /**
     * Get the next training (closest upcoming)
     *
     * @return array|null
     */
    public static function next(): ?array
    {
        $futureTrainings = self::future();

        if (empty($futureTrainings)) {
            return null;
        }

        return $futureTrainings[0];
    }

    /**
     * Get trainings for current month
     *
     * @return array
     */
    public static function currentMonth(): array
    {
        $now = Carbon::now();

        return array_values(array_filter(self::future(), function ($training) use ($now) {
            $start = Carbon::parse($training['FechaInicio']);
            return $start->year === $now->year && $start->month === $now->month;
        }));
    }

    /**
     * Check if a training should be highlighted: it's in the current month and among the first 3
     *
     * @param int $trainingId
     * @return bool
     */
    public static function isHighlight(int $trainingId): bool
    {
        $monthTrainings = self::currentMonth();

        // Order by FechaInicio and HoraInicio
        usort($monthTrainings, function ($a, $b) {
            $dateTimeA = ($a['FechaInicio'] ?? '') . ' ' . ($a['HoraInicio'] ?? '00:00:00');
            $dateTimeB = ($b['FechaInicio'] ?? '') . ' ' . ($b['HoraInicio'] ?? '00:00:00');
            return strcmp($dateTimeA, $dateTimeB);
        });

        $firstThree = array_slice($monthTrainings, 0, 3);

        foreach ($firstThree as $training) {
            if (isset($training['IDCapacitacion']) && $training['IDCapacitacion'] === $trainingId) {
                return true;
            }
        }

        return false;
    }
}
