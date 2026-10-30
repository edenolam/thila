<?php

namespace App\Tests;

use App\DependencyInjection\DatabaseUrlEnvVarProcessor;
use PHPUnit\Framework\TestCase;

final class DatabaseUrlEnvVarProcessorTest extends TestCase
{
    public function testEncodedDatabaseCredentialsArePreserved(): void
    {
        $url = 'mysql://thila:secret%23xp%40word@localhost/thila?serverVersion=11.8.9-MariaDB';
        $processor = new DatabaseUrlEnvVarProcessor('/app');

        self::assertSame($url, $processor->getEnv('database_url', 'DATABASE_URL', static fn (string $name): string => $url));
    }

    public function testSqliteProjectPathIsResolved(): void
    {
        $processor = new DatabaseUrlEnvVarProcessor('/app');

        self::assertSame('sqlite:////app/var/test.db', $processor->getEnv('database_url', 'DATABASE_URL', static fn (string $name): string => 'sqlite:///%kernel.project_dir%/var/test.db'));
    }
}
