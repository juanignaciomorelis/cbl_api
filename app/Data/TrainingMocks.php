<?php

namespace App\Data;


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
                'Titulo' => 'Introducción a Laravel 9',
                'Descripcion' => 'Aprende los fundamentos de Laravel 9 y cómo construir aplicaciones web modernas. Cubriremos routing, controllers, Eloquent ORM y mucho más.',
                'FechaInicio' => $now->copy()->format('Y-m-d'),
                'FechaFin' => $now->copy()->format('Y-m-d'),
                'HoraInicio' => '10:00:00',
                'HoraFin' => '12:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/laravel-intro-2026',
                'LinkVideo' => null,
                'Estado' => 'draft',
                'Inactivo' => false,
                'Draft' => true,
            ],

            // 2. Capacitación de MAÑANA
            [
                'IDCapacitacion' => 2,
                'IDUsuario' => 1,
                'Titulo' => 'API REST con Laravel',
                'Descripcion' => 'Construye APIs RESTful robustas y seguras utilizando Laravel. Aprenderás sobre recursos, validaciones, autenticación con Sanctum y buenas prácticas.',
                'FechaInicio' => $now->copy()->addDay()->format('Y-m-d'),
                'FechaFin' => $now->copy()->addDay()->format('Y-m-d'),
                'HoraInicio' => '15:00:00',
                'HoraFin' => '17:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/api-rest-laravel',
                'LinkVideo' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'Estado' => 'published',
                'Inactivo' => false,
                'Draft' => false,
            ],

            // 3. Capacitación en 3 DÍAS
            [
                'IDCapacitacion' => 3,
                'IDUsuario' => 1,
                'Titulo' => 'Testing con PHPUnit',
                'Descripcion' => 'Aprende a escribir pruebas unitarias y de integración para tus aplicaciones Laravel. Feature tests, unit tests, mocking y TDD.',
                'FechaInicio' => $now->copy()->addDays(3)->format('Y-m-d'),
                'FechaFin' => $now->copy()->addDays(3)->format('Y-m-d'),
                'HoraInicio' => '09:00:00',
                'HoraFin' => '11:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/testing-phpunit',
                'LinkVideo' => null,
                'Estado' => 'published',
                'Inactivo' => false,
                'Draft' => false,
            ],

            // 4. Capacitación en 5 DÍAS
            [
                'IDCapacitacion' => 4,
                'IDUsuario' => 1,
                'Titulo' => 'Eloquent ORM Avanzado',
                'Descripcion' => 'Domina las características avanzadas de Eloquent: relaciones complejas, eager loading, scopes, observers, mutators y accessors.',
                'FechaInicio' => $now->copy()->addDays(5)->format('Y-m-d'),
                'FechaFin' => $now->copy()->addDays(5)->format('Y-m-d'),
                'HoraInicio' => '14:00:00',
                'HoraFin' => '16:30:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/eloquent-avanzado',
                'LinkVideo' => 'https://www.youtube.com/watch?v=example-eloquent',
                'Estado' => 'published',
                'Inactivo' => false,
                'Draft' => false,
            ],

            // 5. Capacitación en 1 SEMANA
            [
                'IDCapacitacion' => 5,
                'IDUsuario' => 1,
                'Titulo' => 'Laravel Queue y Jobs',
                'Descripcion' => 'Implementa procesamiento asíncrono en tus aplicaciones. Queues, jobs, workers, y manejo de tareas en background.',
                'FechaInicio' => $now->copy()->addWeek()->format('Y-m-d'),
                'FechaFin' => $now->copy()->addWeek()->format('Y-m-d'),
                'HoraInicio' => '11:00:00',
                'HoraFin' => '13:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/laravel-queues',
                'LinkVideo' => null,
                'Estado' => 'published',
                'Inactivo' => false,
                'Draft' => false,
            ],

            // 6. Capacitación en 10 DÍAS
            [
                'IDCapacitacion' => 6,
                'IDUsuario' => 1,
                'Titulo' => 'Seguridad en Laravel',
                'Descripcion' => 'Protege tus aplicaciones Laravel contra vulnerabilidades comunes. OWASP Top 10, CSRF, XSS, SQL Injection y mejores prácticas de seguridad.',
                'FechaInicio' => $now->copy()->addDays(10)->format('Y-m-d'),
                'FechaFin' => $now->copy()->addDays(10)->format('Y-m-d'),
                'HoraInicio' => '16:00:00',
                'HoraFin' => '18:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/seguridad-laravel',
                'LinkVideo' => 'https://www.youtube.com/watch?v=example-security',
                'Estado' => 'published',
                'Inactivo' => false,
                'Draft' => false,
            ],

            // 7. Capacitación en 2 SEMANAS
            [
                'IDCapacitacion' => 7,
                'IDUsuario' => 1,
                'Titulo' => 'Laravel y Vue.js',
                'Descripcion' => 'Integra Vue.js 3 con Laravel para crear aplicaciones SPA modernas. Composition API, Inertia.js y comunicación con API.',
                'FechaInicio' => $now->copy()->addWeeks(2)->format('Y-m-d'),
                'FechaFin' => $now->copy()->addWeeks(2)->format('Y-m-d'),
                'HoraInicio' => '10:00:00',
                'HoraFin' => '12:30:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/laravel-vuejs',
                'LinkVideo' => null,
                'Estado' => 'published',
                'Inactivo' => false,
                'Draft' => false,
            ],

            // 8. Capacitación MES PRÓXIMO
            [
                'IDCapacitacion' => 8,
                'IDUsuario' => 1,
                'Titulo' => 'Microservicios con Laravel',
                'Descripcion' => 'Arquitectura de microservicios, patrones de comunicación, event sourcing y CQRS con Laravel.',
                'FechaInicio' => $now->copy()->addMonth()->startOfMonth()->addDays(5)->format('Y-m-d'),
                'FechaFin' => $now->copy()->addMonth()->startOfMonth()->addDays(5)->format('Y-m-d'),
                'HoraInicio' => '10:00:00',
                'HoraFin' => '13:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/microservicios',
                'LinkVideo' => 'https://www.youtube.com/watch?v=example-microservices',
                'Estado' => 'published',
                'Inactivo' => false,
                'Draft' => false,
            ],

            // 9. Capacitación MES PRÓXIMO (sin video)
            [
                'IDCapacitacion' => 9,
                'IDUsuario' => 1,
                'Titulo' => 'Performance y Optimización',
                'Descripcion' => 'Optimiza el rendimiento de tus aplicaciones Laravel. Caching, database optimization, CDN y mejores prácticas.',
                'FechaInicio' => $now->copy()->addMonth()->addWeek()->format('Y-m-d'),
                'FechaFin' => $now->copy()->addMonth()->addWeek()->format('Y-m-d'),
                'HoraInicio' => '14:00:00',
                'HoraFin' => '16:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/performance',
                'LinkVideo' => null,
                'Estado' => 'published',
                'Inactivo' => false,
                'Draft' => false,
            ],

            // 10. Capacitación en 2 MESES
            [
                'IDCapacitacion' => 10,
                'IDUsuario' => 1,
                'Titulo' => 'Deploy y DevOps para Laravel',
                'Descripcion' => 'Despliega aplicaciones Laravel en producción. Docker, CI/CD, AWS, Digital Ocean y automatización.',
                'FechaInicio' => $now->copy()->addMonths(2)->format('Y-m-d'),
                'FechaFin' => $now->copy()->addMonths(2)->format('Y-m-d'),
                'HoraInicio' => '09:00:00',
                'HoraFin' => '12:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/devops-laravel',
                'LinkVideo' => 'https://www.youtube.com/watch?v=example-devops',
                'Estado' => 'published',
                'Inactivo' => false,
                'Draft' => false,
            ],

            // 11. Capacitación PASADA (NO debe aparecer en resultados)
            [
                'IDCapacitacion' => 11,
                'IDUsuario' => 1,
                'Titulo' => 'Capacitación Pasada - NO MOSTRAR',
                'Descripcion' => 'Esta capacitación ya pasó y NO debe aparecer en ningún endpoint.',
                'FechaInicio' => $now->copy()->subWeek()->format('Y-m-d'),
                'FechaFin' => $now->copy()->subWeek()->format('Y-m-d'),
                'HoraInicio' => '10:00:00',
                'HoraFin' => '12:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/pasada',
                'LinkVideo' => 'https://www.youtube.com/watch?v=past-training',
                'Estado' => 'published',
                'Inactivo' => false,
                'Draft' => false,
            ],

            // 12. Capacitación con estado INACTIVO (NO debe aparecer)
            [
                'IDCapacitacion' => 12,
                'IDUsuario' => 1,
                'Titulo' => 'Capacitación Cancelada',
                'Descripcion' => 'Esta capacitación está inactiva/cancelada.',
                'FechaInicio' => $now->copy()->addDays(7)->format('Y-m-d'),
                'FechaFin' => $now->copy()->addDays(7)->format('Y-m-d'),
                'HoraInicio' => '15:00:00',
                'HoraFin' => '17:00:00',
                'LinkRegistro' => 'https://zoom.us/meeting/registro/cancelada',
                'LinkVideo' => null,
                'Estado' => 'archived',
                'Inactivo' => true,
                'Draft' => false,
            ],
        ];
    }
}
