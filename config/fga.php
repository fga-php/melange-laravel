<?php

declare(strict_types=1);

return [
    'drivers' => [
        'melange' => [
            'driver' => 'melange',

            /*
             | The database connection used by the Melange checker and the
             | `melange:migrate` command. Null uses the application's default
             | connection. Melange requires PostgreSQL.
             */
            'connection' => env('FGA_DB_CONNECTION'),

            /*
             | The PostgreSQL schema holding the Melange functions and the
             | melange_tuples view. An empty string uses the search_path.
             */
            'database_schema' => env('FGA_DATABASE_SCHEMA', ''),

            /*
             | Generated accessible function names, keyed by "type.relation".
             | `php artisan melange:generate` writes this map to
             | config/fga-generated.php.
             */
            'accessible_functions' => [],

            'cli' => [
                'binary' => env('FGA_MELANGE_BINARY', 'melange'),
                'config' => env('FGA_MELANGE_CONFIG', base_path('melange.yaml')),
                'schema' => env('FGA_MELANGE_SCHEMA', base_path('melange/schema.fga')),
            ],

            'generate' => [
                'path' => env('FGA_GENERATE_PATH', app_path('FGA/Generated')),
                'namespace' => env('FGA_GENERATE_NAMESPACE', 'App\\FGA\\Generated'),
                'config_path' => env('FGA_GENERATE_CONFIG', config_path('fga-generated.php')),
            ],
        ],
    ],
];
