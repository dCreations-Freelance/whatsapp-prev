<?php

return [

    'reminders' => [
        'first_hour' => env('REMINDERS_FIRST_HOUR', '09:00'),
        'second_hour' => env('REMINDERS_SECOND_HOUR', '14:00'),
        'gap_hours' => (int) env('REMINDERS_GAP_HOURS', 4),
        'timezone' => env('APP_TIMEZONE', 'Europe/Madrid'),
    ],

    'days' => [
        'monday' => 'Lunes',
        'tuesday' => 'Martes',
        'wednesday' => 'Miercoles',
        'thursday' => 'Jueves',
        'friday' => 'Viernes',
        'saturday' => 'Sabado',
        'sunday' => 'Domingo',
    ],

];
