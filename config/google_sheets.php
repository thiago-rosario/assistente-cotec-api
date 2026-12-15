<?php

declare(strict_types=1);

return [
    'cotec_spreadsheet' => [
        'spreadsheet_id' => env('GOOGLE_SHEETS_COTEC_SPREADSHEET_ID', '1pcjdC19nNJAPKIYCirgwIBZIJsBrcFuCTpDEOUbpPOw'),

        'sheets' => [
            615480757 => [
                'key' => 'demanda-de-construcao',
                'name' => 'DEMANDA DE CONSTRUÇÃO',
            ],
            1355441995 => [
                'key' => 'caderno',
                'name' => 'Caderno',
            ],
            62463680 => [
                'key' => 'backup',
                'name' => 'BACKUP',
            ],
            1142334527 => [
                'key' => 'rotas',
                'name' => 'ROTAS',
            ],
            1964615295 => [
                'key' => 'reformas',
                'name' => 'Reformas',
            ],
            941971074 => [
                'key' => 'tamanhos',
                'name' => 'TAMANHOS',
            ],
            1426277740 => [
                'key' => 'pesquisa',
                'name' => 'PESQUISA',
            ],
            2106669123 => [
                'key' => 'caderno-tecnico',
                'name' => 'CADERNO TÉCNICO',
            ],
        ],
    ],

    'finance_spreadsheet' => [
        'spreadsheet_id' => env('GOOGLE_SHEETS_FINANCE_SPREADSHEET_ID', '1BhcLSzDUpY2alY2yy-GcJlUerPcdA8iZgl7XSWYtiKE'),

        'sheets' => [
            1483209858 => [
                'key' => 'fiplan',
                'name' => 'FIPLAN',
            ],
        ],
    ],
];
