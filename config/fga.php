<?php

declare(strict_types=1);

return [
    'driver' => 'melange',

    /*
     | The database connection used by the Melange checker. Null uses the
     | application's default connection. Melange requires PostgreSQL.
     */
    'connection' => env('FGA_DB_CONNECTION'),

    /*
     | The PostgreSQL schema holding the Melange functions and the
     | melange_tuples view. An empty string uses the connection search_path.
     */
    'database_schema' => env('FGA_DATABASE_SCHEMA', ''),

    /*
     | Generated accessible function names, keyed by "type.relation".
     | `php artisan fga:generate` writes this map to config/fga-generated.php.
     */
    'accessible_functions' => [],

    /*
     | Gate abilities mapped to FGA relations. For example:
     | 'can_read' => 'can_read' makes `@can('can_read', $document)` work.
     */
    'gates' => [],

    /*
     | The subject type used for authenticated users that do not use the
     | HasFgaIdentity trait.
     */
    'subject_type' => 'user',

    'melange' => [
        'binary' => env('FGA_MELANGE_BINARY', 'melange'),
        'config' => env('FGA_MELANGE_CONFIG', base_path('melange.yaml')),
        'schema' => env('FGA_MELANGE_SCHEMA', base_path('melange/schema.fga')),
    ],

    'generate' => [
        'path' => env('FGA_GENERATE_PATH', app_path('FGA/Generated')),
        'namespace' => env('FGA_GENERATE_NAMESPACE', 'App\\FGA\\Generated'),
        'config_path' => env('FGA_GENERATE_CONFIG', config_path('fga-generated.php')),
    ],
];
