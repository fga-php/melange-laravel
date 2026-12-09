<?php

declare(strict_types=1);

namespace Melange\Laravel;

use Fga\Evaluator;
use Fga\Laravel\FgaManager;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\ServiceProvider;
use Melange;
use Melange\Laravel\Exceptions\ConfigurationException;
use Override;

use function array_replace;
use function base_path;
use function config_path;
use function is_array;
use function is_file;
use function is_string;

/**
 * Registers the Melange driver and the Melange Artisan workflow.
 */
final class MelangeServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->replaceConfigRecursivelyFrom(__DIR__ . '/../config/fga.php', 'fga');

        $generated = config_path('fga-generated.php');
        if (is_file($generated)) {
            $this->mergeConfigFrom($generated, 'fga.generated');
        }

        $registerDriver = static function (FgaManager $manager): void {
            $manager->extend('melange', static function (Application $app, array $config): Evaluator {
                $connectionName = $config['connection'] ?? null;
                $database = $app->make('db');

                if (!$database instanceof DatabaseManager) {
                    throw ConfigurationException::create('The database manager is not available.');
                }

                $connection = $database->connection(is_string($connectionName) ? $connectionName : null);
                $schema = $config['database_schema'] ?? '';
                $functions = $config['accessible_functions'] ?? [];
                $generatedFunctions = $app->make(Repository::class)->get('fga.generated.accessible_functions', []);

                /** @var array<string, string> $accessible */
                $accessible = array_replace(
                    is_array($functions) ? $functions : [],
                    is_array($generatedFunctions) ? $generatedFunctions : [],
                );

                return new Melange\Client($connection->getPdo(), Melange\Config\of(
                    is_string($schema) ? $schema : '',
                    $accessible,
                ));
            });
        };

        if ($this->app->resolved(FgaManager::class)) {
            $registerDriver($this->app->make(FgaManager::class));

            return;
        }

        $this->app->resolving(FgaManager::class, $registerDriver);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../stubs/schema.fga.stub' => base_path('melange/schema.fga'),
            __DIR__ . '/../stubs/melange.yaml.stub' => base_path('melange.yaml'),
        ], 'melange-stubs');

        if ($this->app->runningInConsole()) {
            $this->commands([
                Commands\InstallCommand::class,
                Commands\ValidateCommand::class,
                Commands\MigrateCommand::class,
                Commands\MigrationCommand::class,
                Commands\GenerateCommand::class,
            ]);
        }
    }
}
