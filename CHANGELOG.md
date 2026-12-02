# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

### Changed

- Relicensed the package under the MIT License.
- Adopted PHP 8.5 idioms: `#[\Override]`, `#[\NoDiscard]` on check results,
  and `new` without the wrapping parentheses.
- Resolve `fga-php/fga` `^0.1.1` and `fga-php/melange` from Packagist.
- Renamed the namespace from `Fga\Melange\Laravel` to `Melange\Laravel`.
- Kept Laravel's conventional layout (`Facades`, `Concerns`, `Policies`,
  `Exceptions`, `Commands`) while replacing the static support helpers with
  Composer-loaded functions in `src/functions.php`.
- Adopted PSL Json and Type for the CLI reports.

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
