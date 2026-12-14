# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

## [0.8.0] - 2026-12-14

### Changed

- Require `fga-php/laravel` `^0.4.0`.
- Document zero-config gate interception and plain Laravel policies in place of
  `FgaPolicy` and `fga.gates`.

## [0.7.0] - 2026-12-14

### Changed

- Require `fga-php/fga` `^0.4.0`, `fga-php/laravel` `^0.3.0`, and
  `fga-php/melange` `^0.5.0`.

## [0.6.0] - 2026-12-09

### Added

- Add `melange:migrate`, which runs the built-in `melange migrate` workflow
  against the configured Laravel PostgreSQL connection. It is now the
  recommended default.
- Support `--database=`, `--dry-run`, `--reapply`,
  `--if-deployed-checksum=`, and Laravel's `--force` production confirmation.
- Document built-in migrations as the default path and external migrations as
  the advanced path.

### Changed

- `melange:install` now recommends `melange:migrate`. `melange:migration`
  remains available for teams that commit generated SQL migrations.

## [0.5.0] - 2026-12-07

### Changed

- Require `fga-php/melange` `^0.4.0`.
- Refined PHPDoc return types for generated relation/config files and migration helpers.
- Construct `Melange\Client` instead of `Melange\Evaluator`.
- Document the `Melange\Client` concrete class while keeping `Fga\Evaluator`
  as the container-facing contract.

### Breaking

- Applications that instantiate the Melange backend directly must use
  `Melange\Client`; `Melange\Evaluator` no longer exists.

## [0.4.0] - 2026-12-07

### Changed

- Require `fga-php/fga` `^0.3.0`, `fga-php/laravel` `^0.2.0`, and
  `fga-php/melange` `^0.3.0`.
- Register `Melange\Evaluator` instead of `Melange\Checker`.
- Update the generic command names to `fga:search-resources` and
  `fga:search-subjects`; `--after` is now `--cursor`.
- Document `Fga::allows()`/`Fga::evaluate()`, batch evaluations, contextual
  tuples, and the `Fga\Evaluator` capabilities.

### Breaking

- The Melange driver now implements `Fga\Evaluator`, `Fga\SubjectSearcher`,
  `Fga\ResourceSearcher`, `Fga\Explainer`, `Fga\Expander`, and
  `Fga\AccessFilter` from `fga-php/fga` `0.3.0`.
- `Melange\Laravel` no longer refers to `Fga\Checker` or `Fga\ObjectRef`.

## [0.3.0] - 2026-12-07

### Changed

- Split the backend-neutral Laravel integration into
  `fga-php/laravel`; this package now depends on it.
- Keep only the Melange driver, the Melange CLI workflow, and the Melange
  stubs here.
- Move the driver configuration under `fga.drivers.melange` and the CLI
  settings under `fga.drivers.melange.cli`.
- Rename the Melange commands to `melange:install`, `melange:validate`,
  `melange:migration`, and `melange:generate`.
- `melange:install` publishes the base `config/fga.php` from
  `fga-php/laravel` and copies the Melange schema, CLI configuration, and
  tuples-view migration.

### Breaking

The public API is a clean break. There are no aliases or method shims.

| Before | After |
|---|---|
| `Melange\Laravel\Facades\Fga` | `Fga\Laravel\Facades\Fga` |
| `Melange\Laravel\Concerns\HasFgaIdentity` | `Fga\Laravel\Concerns\HasFgaIdentity` |
| `Melange\Laravel\Policies\FgaPolicy` | `Fga\Laravel\Policies\FgaPolicy` |
| `Melange\Laravel\FgaManager` | `Fga\Laravel\FgaManager` |
| `fga:install` | `melange:install` |
| `fga:validate` | `melange:validate` |
| `fga:migration` | `melange:migration` |
| `fga:generate` | `melange:generate` |
| `fga.driver` | `fga.default` |
| `fga.connection` | `fga.drivers.melange.connection` |
| `fga.database_schema` | `fga.drivers.melange.database_schema` |
| `fga.accessible_functions` | `fga.drivers.melange.accessible_functions` |
| `fga.melange.*` | `fga.drivers.melange.cli.*` |
| `fga.generate.*` | `fga.drivers.melange.generate.*` |

The generic `fga:check`, `fga:explain`, `fga:list-objects`, and
`fga:list-subjects` commands remain available from `fga-php/laravel`.

## [0.2.0] - 2026-12-02

### Changed

- Consume `fga-php/fga` `^0.2.0` and `fga-php/melange` `^0.2.0`.
- Keep Laravel's conventional layout (`Commands`, `Concerns`, `Exceptions`,
  `Facades`, `Policies`) and split free functions into feature modules:
  - `Melange\Laravel\Generation` for relation reports and generated files.
  - `Melange\Laravel\Migration` for Laravel migration rendering and writing.
  - `Melange\Laravel\Presentation` for explain-trace text and JSON output.
- Move `RelationReport` to `Melange\Laravel\Generation` and replace its static
  constructor with `from_report()`.
- Add `src/bootstrap.php` and Composer `files` autoloading for module functions.

### Breaking

The public API is a clean break. There are no aliases or method shims.

| Before | After |
|---|---|
| `Melange\Laravel\Support\RelationReport` | `Melange\Laravel\Generation\RelationReport` |
| `RelationReport::fromReport()` | `Melange\Laravel\Generation\from_report()` |
| `Melange\Laravel\generate_relations()` | `Melange\Laravel\Generation\relations()` |
| `Melange\Laravel\relation_class_file()` | `Melange\Laravel\Generation\class_file()` |
| `Melange\Laravel\relation_config_file()` | `Melange\Laravel\Generation\config_file()` |
| `Melange\Laravel\relation_export()` | `Melange\Laravel\Generation\export()` |
| `Melange\Laravel\relation_indent()` | `Melange\Laravel\Generation\indent()` |
| `Melange\Laravel\render_migration()` | `Melange\Laravel\Migration\render()` |
| `Melange\Laravel\write_migration()` | `Melange\Laravel\Migration\write()` |
| `Melange\Laravel\migration_marker()` | `Melange\Laravel\Migration\marker()` |
| `Melange\Laravel\render_trace()` | `Melange\Laravel\Presentation\render()` |
| `Melange\Laravel\trace_json()` | `Melange\Laravel\Presentation\json()` |
| `Melange\Laravel\trace_node()` | `Melange\Laravel\Presentation\node()` |
| `Fga\ObjectRef` | `Fga\ObjectRef\ObjectRef` |
| `Fga\ObjectRef::of()` | `Fga\ObjectRef\of()` |
| `Fga\ObjectRef::parse()` | `Fga\ObjectRef\parse()` |
| `Fga\CheckRequest` | `Fga\Check\CheckRequest` |
| `new CheckRequest(...)` | `Fga\Check\request(...)` |
| `Fga\ContextualTuple` | `Fga\Check\ContextualTuple` |
| `new ContextualTuple(...)` | `Fga\Check\contextual_tuple(...)` |
| `Fga\AccessSet` | `Fga\Access\AccessSet` |
| `Fga\ListResult` | `Fga\ListResult\ListResult` |
| `Fga\Trace` | `Fga\Trace\Trace` |
| `Fga\TraceNode` | `Fga\Trace\TraceNode` |
| `Fga\UsersetTree` | `Fga\UsersetTree\UsersetTree` |
| `Fga\Page` | `Fga\Page\Page` |
| `Fga\Page::of()` | `Fga\Page\of()` |
| `Fga\FakeChecker` | `Fga\Testing\FakeChecker` |
| `Fga\FgaException` | `Fga\Exception\FgaException` |

## [0.1.0] - 2026-11-30

### Added

- Auto-discovered service provider for the Melange checker.
- `Fga` facade with model and `ObjectRef` conversion.
- `HasFgaIdentity` model trait and `accessibleBy` query scope.
- `FgaPolicy` base class and config-driven gate registration.
- Commands: install, validate, migration, generate, check, explain,
  list-objects, and list-subjects.
- Publishable configuration, schema, and tuples view stubs.
- Testbench suite with the in-memory fake checker.
