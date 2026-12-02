# Contributing

## Requirements

- PHP 8.5 or 8.6 with Composer 2
- [just](https://github.com/casey/just) 1.59 or newer
- Docker and Docker Compose (optional; no local PHP is required)

Both PHP versions are supported. Quality checks run on PHP 8.5.

The package dependencies (`fga-php/fga` and `fga-php/melange`) come from
Packagist. Clone and install this repository:

```bash
git clone https://github.com/fga-php/melange-laravel.git
cd melange-laravel
just install
```

With Docker:

```bash
just docker run install
just docker test-all
```

## Commands

| Command | Description |
| --- | --- |
| `just test [mode]` | Run PHPUnit (`prefer-stable` or `prefer-lowest`). |
| `just quality` | Format, lint, analyze, guard, Rector, and validate. |
| `just qa` | Quality checks and both dependency modes. |
| `just docker test-all` | PHPUnit on PHP 8.5 and 8.6, both dependency modes. |
| `just docker qa` | Full Docker QA matrix. |
| `just coverage` | Run coverage with PCOV. |
| `just fix` | Apply Mago fixes and formatting. |

## Guidelines

- Every PHP file starts with `declare(strict_types=1);`.
- Follow the Mago PER-CS formatter; run `just fmt`.
- Keep application-facing behavior typed and covered by Testbench tests.
- Static support helpers are plain functions in `src/functions.php`; value
  objects and services stay in classes.
- Prefer PHP 8.4/8.5 idioms: `new Foo()->bar()`, `#[\Override]`,
  `#[\NoDiscard]` on important results, and native `array_*` helpers.
- Use `Process::fake()` for command tests; never call the real CLI.
- Do not commit `composer.lock`, `vendor/`, `var/`, or `.composer-cache/`.

## License

MIT. By contributing, you agree that your contributions are licensed under
the same terms as the project.
