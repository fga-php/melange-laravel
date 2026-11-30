<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel;

use Fga\Contracts\AccessFilter;
use Fga\Contracts\Checker;
use Fga\Exceptions\UnsupportedOperation;
use Fga\Melange\Laravel\Commands\CheckCommand;
use Fga\Melange\Laravel\Commands\ExplainCommand;
use Fga\Melange\Laravel\Commands\GenerateCommand;
use Fga\Melange\Laravel\Commands\InstallCommand;
use Fga\Melange\Laravel\Commands\ListObjectsCommand;
use Fga\Melange\Laravel\Commands\ListSubjectsCommand;
use Fga\Melange\Laravel\Commands\MigrationCommand;
use Fga\Melange\Laravel\Commands\ValidateCommand;
use Fga\Melange\Laravel\Exceptions\ConfigurationException;
use Fga\Melange\MelangeChecker;
use Fga\Melange\MelangeConfig;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
                InstallCommand::class,
                ValidateCommand::class,
                MigrationCommand::class,
                GenerateCommand::class,
                CheckCommand::class,
                ExplainCommand::class,
                ListObjectsCommand::class,
                ListSubjectsCommand::class,
            ]);
        }
    }

    private function makeChecker(Application $app): Checker
    {
        $config = $app->make(Repository::class);
        $driver = $config->get('fga.driver', 'melange');

        if ($driver !== 'melange') {
            throw ConfigurationException::create('Only the "melange" driver is supported.');
        }

        $connectionName = $config->get('fga.connection');
        $manager = $app->make('db');

        if (!$manager instanceof DatabaseManager) {
            throw ConfigurationException::create('The database manager is not available.');
        }

        $connection = $manager->connection(is_string($connectionName) ? $connectionName : null);
        $schema = $config->get('fga.database_schema', '');
        $functions = $config->get('fga.accessible_functions', []);
        $generated = $config->get('fga.generated.accessible_functions', []);

        /** @var array<string, string> $accessible */
        $accessible = array_replace(is_array($functions) ? $functions : [], is_array($generated) ? $generated : []);

        return new MelangeChecker(
            $connection->getPdo(),
            new MelangeConfig(is_string($schema) ? $schema : '', $accessible),
        );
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
