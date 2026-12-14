# FGA Melange Laravel

Melange driver and Artisan workflow for
[`fga-php/laravel`](https://github.com/fga-php/laravel), the Laravel
integration for fine-grained authorization.

[Melange](https://melange.sh) compiles OpenFGA schemas into PostgreSQL
functions. There is no separate authorization service and no tuple
synchronization: permissions come from a `melange_tuples` view over your tables.

This package adds:

- the `melange` driver for the FGA manager;
- `melange:install`, `melange:validate`, `melange:migrate`, and
  `melange:generate`;
- `melange:migration` for teams that commit generated SQL migrations;
- the Melange schema, CLI configuration, and tuples-view stubs.

The generic facade, model trait, gate interception, and `fga:*` commands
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

Edit the schema and the tuples view, then apply them:

```bash
php artisan melange:validate
php artisan migrate
php artisan melange:migrate
```

`php artisan migrate` creates the `melange_tuples` view and your application
tables. `melange:migrate` calls `melange migrate` against the same Laravel
connection and installs the compiled functions directly. Melange records the
applied schema in `melange_migrations`, skips unchanged schemas, and cleans up
functions from removed relations. There is no generated SQL to commit.

If your team requires the generated SQL in version control, use
`php artisan melange:migration` instead of `melange:migrate`, review the
generated file in `database/migrations`, and apply it with `php artisan
migrate`. Pick one strategy per database; do not mix them.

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

    'gate_interception' => true,

    'subject_type' => 'user',
];
```

The driver defaults are merged by the service provider; you only need to
publish or edit the values you want to override.

`connection` is used by both the runtime client and `melange:migrate`.
`melange:migrate` reads that connection's configuration and passes a PostgreSQL
connection string to the Melange CLI, so keep database credentials out of
`melange.yaml`. Use `--database=` on the command to target another connection.
If a database needs a connection string that Laravel cannot express, run
`melange migrate --db ...` directly.

With a custom `database_schema`, include it in the connection's `search_path`
(for example `'search_path' => 'authz,public'` in `config/database.php`): the
generated function bodies resolve `melange_tuples` through the search path.

## Usage

Use the generic FGA facade and trait from `fga-php/laravel`:

```php
use Fga\Laravel\Facades\Fga;
use Fga\Laravel\Concerns\HasFgaIdentity;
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

The `accessibleBy` scope is available because `Melange\Client` implements
`Fga\AccessFilter`:

```php
$documents = Document::query()
    ->accessibleBy($user, 'can_read')
    ->latest()
    ->paginate();
```

Gate checks delegate to FGA automatically when no explicit gate or policy method
handles the ability, using the ability name as the action:

```php
use Illuminate\Support\Facades\Gate;

Gate::forUser($user)->allows('can_read', $document);
$user->can('can_read', $document);
```

```blade
@can('can_read', $document)
    <a href="{{ route('documents.show', $document) }}">Open</a>
@endcan
```

Guests are evaluated as the wildcard subject for `fga.subject_type` (`user:*` by
default), so wildcard grants apply to public access. Write a plain Laravel policy
only when you need local rules around FGA:

```php
use Fga\Laravel\Facades\Fga;

final class DocumentPolicy
{
    public function update(User $user, Document $document): bool
    {
        return $document->isDraft() && Fga::allows($user, 'can_write', $document);
    }
}
```

See the [`fga-php/laravel` README](https://github.com/fga-php/laravel) for the
facade, gate interception, batch evaluations, searches, explain/expand calls,
custom drivers, and testing with `Fga::fake()`.

## Commands

| Command | Description |
| --- | --- |
| `php artisan melange:install` | Publish config, schema, CLI config, and the tuples view. |
| `php artisan melange:validate` | Validate the OpenFGA schema. |
| `php artisan melange:migrate` | Apply the schema with the built-in Melange migration. |
| `php artisan melange:migration` | Generate a Laravel migration for committed SQL (advanced). |
| `php artisan melange:generate` | Generate relation constants and accessible function names. |

`melange:migrate` accepts `--database=`, `--dry-run`, `--reapply`,
`--if-deployed-checksum=`, and `--force` (the production confirmation flag).
`--reapply` maps to Melange's `--force` and can drop dependent views or
policies with `CASCADE`; use it only when you intend to re-apply or remove
functions.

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
