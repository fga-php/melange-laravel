<?php

declare(strict_types=1);

namespace Melange\Laravel;

use Fga\AccessFilter;
use Fga\Checker;
use Fga\Exception\UnsupportedOperation;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Melange;
use Override;

use function app;
use function array_replace;
use function base_path;
use function config_path;
use function is_array;
use function is_file;
use function is_string;

/**
 * Registers the Melange checker and the Laravel-facing helpers.
 */
final class MelangeServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/fga.php', 'fga');

        $generated = config_path('fga-generated.php');
        if (is_file($generated)) {
            $this->mergeConfigFrom($generated, 'fga.generated');
        }

        $this->app->singleton(Checker::class, $this->makeChecker(...));
        $this->app->alias(Checker::class, 'fga');

        $this->app->bind(AccessFilter::class, static function (Application $app): AccessFilter {
            $checker = $app->make(Checker::class);

            if (!$checker instanceof AccessFilter) {
                throw UnsupportedOperation::create('AccessFilter', $checker::class . ' does not implement it.');
            }

            return $checker;
        });

        $this->app->singleton(FgaManager::class, static fn(Application $app): FgaManager => new FgaManager($app));
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/fga.php' => config_path('fga.php'),
        ], 'fga-config');

        $this->publishes([
            __DIR__ . '/../stubs/schema.fga.stub' => base_path('melange/schema.fga'),
            __DIR__ . '/../stubs/melange.yaml.stub' => base_path('melange.yaml'),
        ], 'fga-stubs');

        $this->registerGates();

        if ($this->app->runningInConsole()) {
            $this->commands([
                Commands\InstallCommand::class,
                Commands\ValidateCommand::class,
                Commands\MigrationCommand::class,
                Commands\GenerateCommand::class,
                Commands\CheckCommand::class,
                Commands\ExplainCommand::class,
                Commands\ListObjectsCommand::class,
                Commands\ListSubjectsCommand::class,
            ]);
        }
    }

    private function makeChecker(Application $app): Checker
    {
        $config = $app->make(Repository::class);
        $driver = $config->get('fga.driver', 'melange');

        if ($driver !== 'melange') {
            throw Exceptions\ConfigurationException::create('Only the "melange" driver is supported.');
        }

        $connectionName = $config->get('fga.connection');
        $manager = $app->make('db');

        if (!$manager instanceof DatabaseManager) {
            throw Exceptions\ConfigurationException::create('The database manager is not available.');
        }

        $connection = $manager->connection(is_string($connectionName) ? $connectionName : null);
        $schema = $config->get('fga.database_schema', '');
        $functions = $config->get('fga.accessible_functions', []);
        $generated = $config->get('fga.generated.accessible_functions', []);

        /** @var array<string, string> $accessible */
        $accessible = array_replace(is_array($functions) ? $functions : [], is_array($generated) ? $generated : []);

        return new Melange\Checker($connection->getPdo(), Melange\Config\of(
            is_string($schema) ? $schema : '',
            $accessible,
        ));
    }

    private function registerGates(): void
    {
        $config = $this->app->make(Repository::class);
        $gates = $config->get('fga.gates', []);

        if (!is_array($gates)) {
            return;
        }

        foreach ($gates as $ability => $relation) {
            if (!is_string($ability) || !is_string($relation)) {
                continue;
            }

            Gate::define($ability, static fn(Authenticatable $user, mixed $model = null): bool => app(
                FgaManager::class,
            )->check($user, $relation, $model));
        }
    }
}
