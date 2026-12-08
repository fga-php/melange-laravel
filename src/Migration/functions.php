<?php

declare(strict_types=1);

namespace Melange\Laravel\Migration;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Psl\Type;

use function date;
use function rtrim;
use function sprintf;
use function str_contains;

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
