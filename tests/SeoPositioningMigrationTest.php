<?php

namespace App\Tests;

use App\Migrations\Version20261103190000;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class SeoPositioningMigrationTest extends TestCase
{
    public function testMetadataUpdatesPreserveCustomEditorialValues(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        try {
            $connection->executeStatement('CREATE TABLE section (code VARCHAR(80), title VARCHAR(255), intro TEXT)');
            $connection->insert('section', ['code' => 'seo', 'title' => 'THILA · Une autre façon d’habiter le monde', 'intro' => 'Description personnalisée par Nina.']);
            $connection->insert('section', ['code' => 'story', 'title' => 'Notre histoire', 'intro' => 'Un texte à conserver.']);
            $migration = new Version20261103190000($connection, new NullLogger());
            $migration->up(new Schema());
            foreach ($migration->getSql() as $query) {
                $connection->executeStatement($query->getStatement(), $query->getParameters(), $query->getTypes());
            }
            self::assertSame('THILA | Accompagnements, ateliers et conférences', $connection->fetchOne('SELECT title FROM section WHERE code = ?', ['seo']));
            self::assertSame('Description personnalisée par Nina.', $connection->fetchOne('SELECT intro FROM section WHERE code = ?', ['seo']));
            self::assertSame('Un texte à conserver.', $connection->fetchOne('SELECT intro FROM section WHERE code = ?', ['story']));
        } finally {
            $connection->close();
        }
    }
}
