# FGA Melange Laravel

Melange driver and Artisan workflow for
[`fga-php/laravel`](https://github.com/fga-php/laravel), the Laravel
integration for fine-grained authorization.

[Melange](https://melange.sh) compiles OpenFGA schemas into PostgreSQL
functions. There is no separate authorization service and no tuple
synchronization: permissions come from a `melange_tuples` view over your tables.

This package adds:

- the `melange` driver for the FGA manager;
- `melange:install`, `melange:validate`, `melange:migration`, and
  `melange:generate`;
- the Melange schema, CLI configuration, and tuples-view stubs.

The generic facade, model trait, policy base class, gates, and `fga:*` commands
live in `fga-php/laravel`, which this package requires automatically.

## Requirements

- PHP 8.5 or 8.6
- Laravel 12 or 13 (`illuminate/*`)
- PostgreSQL 14+ with `pdo_pgsql`
- The [Melange CLI](https://melange.sh) v0.11.0 for the `melange:*` commands

## Installation

```bash
composer require fga-php/melange-laravel
```

Publish the configuration, schema, and tuples view:

```bash
php artisan melange:install
```

This writes:

- `config/fga.php` (the base FGA configuration, if missing)
- `melange/schema.fga`
- `melange.yaml`
- a `create_melange_tuples_view` migration

Edit the schema and the tuples view, then generate the SQL functions:

```bash
php artisan melange:validate
php artisan melange:migration
php artisan migrate
```

`melange:migration` wraps `melange generate migration` into a standard Laravel
migration, so `php artisan migrate` remains the only migration runner and the
generated SQL is reviewed with the rest of your code.

## Configuration

```php
return [
    'default' => env('FGA_DRIVER', 'melange'),

    'drivers' => [
        'melange' => [
            'driver' => 'melange',
            'connection' => env('FGA_DB_CONNECTION'), // null = default
            'database_schema' => env('FGA_DATABASE_SCHEMA', ''),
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

    'gates' => [
        'can_read' => 'can_read',
        'can_write' => 'can_write',
    ],

    'subject_type' => 'user',
];
```

The driver defaults are merged by the service provider; you only need to
publish or edit the values you want to override.

With a custom `database_schema`, include it in the connection's `search_path`
(for example `'search_path' => 'authz,public'` in `config/database.php`): the
generated function bodies resolve `melange_tuples` through the search path.

## Usage

Use the generic FGA facade, trait, and policy from `fga-php/laravel`:

```php
use Fga\Laravel\Facades\Fga;
use Fga\Laravel\Concerns\HasFgaIdentity;
use Fga\Laravel\Policies\FgaPolicy;
```

```php
Fga::allows($user, 'can_read', $document);
Fga::allows($user, 'can_read', 'document:123');
```

Add the trait to models that participate in authorization:

```php
final class Document extends Model
{
    use HasFgaIdentity;
}
```

The `accessibleBy` scope is available because `Melange\Evaluator` implements
`Fga\AccessFilter`:

```php
$documents = Document::query()
    ->accessibleBy($user, 'can_read')
    ->latest()
    ->paginate();
```

Policies stay explicit:

```php
final class DocumentPolicy extends FgaPolicy
{
    public function view(User $user, Document $document): bool
    {
        return $this->allows($user, 'can_read', $document);
    }

    public function update(User $user, Document $document): bool
    {
        return $this->allows($user, 'can_write', $document);
    }
}
```

See the [`fga-php/laravel` README](https://github.com/fga-php/laravel) for the
facade, gates, batch evaluations, searches, explain/expand calls, custom drivers,
and testing with `Fga::fake()`.

## Commands

| Command | Description |
| --- | --- |
| `php artisan melange:install` | Publish config, schema, CLI config, and the tuples view. |
| `php artisan melange:validate` | Validate the OpenFGA schema. |
| `php artisan melange:migration` | Generate a Laravel migration from the schema. |
| `php artisan melange:generate` | Generate relation constants and accessible function names. |

The generic commands live in `fga-php/laravel`:

| Command | Description |
| --- | --- |
| `php artisan fga:check user:alice can_read document:123` | Check one permission. |
| `php artisan fga:explain user:alice can_read document:123` | Explain a decision. |
| `php artisan fga:search-resources user:alice can_read document` | Search accessible resources. |
| `php artisan fga:search-subjects document:123 can_read user` | Search subjects with access. |

## Testing

Use the in-memory fake from `fga-php/laravel`:

```php
use Fga\Laravel\Facades\Fga;

Fga::fake()->allow($user->fgaSubject(), Fga\Action\of('can_read'), $document->fgaResource());

$this->assertTrue(Fga::allows($user, 'can_read', $document));
```

The fake defaults to deny and records evaluations. The application's tests do not
need PostgreSQL when the fake is installed.

## License

MIT. See [LICENSE](LICENSE).
