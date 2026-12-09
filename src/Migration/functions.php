<?php

declare(strict_types=1);

namespace Melange\Laravel\Migration;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Psl\Type;

use function array_filter;
use function array_first;
use function date;
use function implode;
use function is_array;
use function is_scalar;
use function is_string;
use function rtrim;
use function sprintf;
use function str_contains;
use function str_replace;

/**
 * Render a standard Laravel migration from Melange up/down SQL.
 *
 * @return non-empty-string
 *
 * @api
 */
function render(string $up, string $down): string
{
    $up = rtrim($up);
    $down = rtrim($down);

    $upMarker = namespace\marker($up, 'MELANGE_UP');
    $downMarker = namespace\marker($down, 'MELANGE_DOWN');

    $downBody = $down === ''
        ? "        // The Melange generator did not emit down SQL.\n"
        : "        DB::unprepared(<<<'" . $downMarker . "'\n" . $down . "\n" . $downMarker . ");\n";

    return Type\non_empty_string()->assert(
        "<?php\n\n"
        . "declare(strict_types=1);\n\n"
        . "use Illuminate\\Database\\Migrations\\Migration;\n"
        . "use Illuminate\\Support\\Facades\\DB;\n\n"
        . "return new class extends Migration\n"
        . "{\n"
        . "    public function up(): void\n"
        . "    {\n"
        . "        DB::unprepared(<<<'"
        . $upMarker
        . "'\n"
        . $up
        . "\n"
        . $upMarker
        . ");\n"
        . "    }\n\n"
        . "    public function down(): void\n"
        . "    {\n"
        . $downBody
        . "    }\n"
        . "};\n",
    );
}

/**
 * Build a lib/pq keyword/value DSN from a Laravel PostgreSQL connection config.
 *
 * The password is deliberately omitted. Callers pass it to the Melange process
 * as PGPASSWORD so it does not appear in the process arguments.
 *
 * @param array<array-key, mixed> $config
 *
 * @return non-empty-string
 *
 * @internal
 */
function dsn(array $config): string
{
    $quote = static fn(string $value): string => "'" . str_replace(['\\', "'"], ['\\\\', "\\'"], $value) . "'";

    $parts = [];
    $add = static function (string $key, mixed $value) use (&$parts, $quote): void {
        if (!is_scalar($value) || (string) $value === '') {
            return;
        }

        $parts[] = $key . '=' . $quote((string) $value);
    };

    $host = $config['host'] ?? null;
    if (is_array($host)) {
        $host = array_first(array_filter($host, is_string(...))) ?? null;
    }

    $port = $config['port'] ?? null;
    if (is_array($port)) {
        $port = array_first(array_filter($port, is_scalar(...))) ?? null;
    }

    $sslmode = $config['sslmode'] ?? null;

    $add('host', $host);
    $add('port', $port);
    $add('dbname', $config['database'] ?? null);
    $add('user', $config['username'] ?? null);
    $add('sslmode', is_string($sslmode) && $sslmode !== '' ? $sslmode : 'prefer');
    $add('sslcert', $config['sslcert'] ?? null);
    $add('sslkey', $config['sslkey'] ?? null);
    $add('sslrootcert', $config['sslrootcert'] ?? null);
    $add('connect_timeout', $config['connect_timeout'] ?? null);
    $add('application_name', $config['application_name'] ?? null);

    return Type\non_empty_string()->assert(implode(' ', $parts));
}

/**
 * Write a migration file and return its path.
 *
 * @return non-empty-string
 *
 * @api
 */
function write(string $directory, string $name, string $content): string
{
    File::ensureDirectoryExists($directory);

    $slug = Str::slug($name);
    if ($slug === '') {
        $slug = 'melange';
    }

    $path = sprintf('%s/%s_melange_%s.php', $directory, date('Y_m_d_His'), $slug);

    if (File::exists($path)) {
        $path = sprintf('%s/%s_melange_%s_%s.php', $directory, date('Y_m_d_His'), $slug, Str::random(4));
    }

    File::put($path, $content);

    return Type\non_empty_string()->assert($path);
}

/**
 * @internal
 *
 * @return non-empty-string
 */
function marker(string $sql, string $marker): string
{
    $marker = Type\non_empty_string()->assert($marker);

    while (str_contains($sql, $marker)) {
        $marker .= '_';
    }

    return $marker;
}
