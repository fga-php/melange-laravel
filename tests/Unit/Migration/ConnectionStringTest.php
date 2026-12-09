<?php

declare(strict_types=1);

namespace Melange\Laravel\Tests\Unit\Migration;

use Melange;
use PHPUnit\Framework\TestCase;

final class ConnectionStringTest extends TestCase
{
    public function testItBuildsAKeywordValueDsn(): void
    {
        $dsn = Melange\Laravel\Migration\dsn([
            'driver' => 'pgsql',
            'host' => 'localhost',
            'port' => 5432,
            'database' => 'app',
            'username' => 'app',
            'password' => 'secret',
        ]);

        self::assertSame("host='localhost' port='5432' dbname='app' user='app' sslmode='prefer'", $dsn);
        self::assertStringNotContainsString('secret', $dsn);
    }

    public function testItUsesTheFirstHostFromAnArray(): void
    {
        $dsn = Melange\Laravel\Migration\dsn([
            'host' => ['primary', 'replica'],
            'database' => 'app',
        ]);

        self::assertStringContainsString("host='primary'", $dsn);
        self::assertStringNotContainsString('replica', $dsn);
    }

    public function testItUsesTheFirstPortFromAnArray(): void
    {
        $dsn = Melange\Laravel\Migration\dsn([
            'host' => 'localhost',
            'port' => ['5432', '5433'],
            'database' => 'app',
        ]);

        self::assertStringContainsString("port='5432'", $dsn);
        self::assertStringNotContainsString('5433', $dsn);
    }

    public function testItKeepsExplicitSslSettings(): void
    {
        $dsn = Melange\Laravel\Migration\dsn([
            'host' => 'db.example.com',
            'database' => 'app',
            'sslmode' => 'verify-full',
            'sslcert' => '/certs/client.crt',
            'sslkey' => '/certs/client.key',
            'sslrootcert' => '/certs/root.crt',
            'connect_timeout' => 5,
            'application_name' => 'melange-laravel',
        ]);

        self::assertSame(
            "host='db.example.com' dbname='app' sslmode='verify-full' sslcert='/certs/client.crt' sslkey='/certs/client.key' sslrootcert='/certs/root.crt' connect_timeout='5' application_name='melange-laravel'",
            $dsn,
        );
    }

    public function testItQuotesSpecialCharacters(): void
    {
        $dsn = Melange\Laravel\Migration\dsn([
            'host' => "db'host",
            'database' => 'app\\name',
        ]);

        self::assertSame("host='db\\'host' dbname='app\\\\name' sslmode='prefer'", $dsn);
    }
}
