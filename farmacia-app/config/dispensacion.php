<?php

return [
    'disco_respaldos' => env('TERCEROS_DISK', 'local'),
    // Códigos explícitos del catálogo que habilitan gratuidad; confirmar con el cliente.
    'programas_gratuidad' => ['GES', 'AUGE', 'CRONICO'],
    'comprobante_simulado' => env('COMPROBANTE_SIMULADO', in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)),
];
