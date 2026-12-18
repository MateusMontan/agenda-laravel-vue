<?php

return [
    // Horário de funcionamento (um profissional por vez).
    'abertura' => env('AGENDA_ABERTURA', '08:00'),
    'fechamento' => env('AGENDA_FECHAMENTO', '19:00'),

    // Dias de funcionamento: 0 = domingo ... 6 = sábado.
    'dias' => [1, 2, 3, 4, 5, 6],
];
