<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261029162552 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création du blog, des contenus éditables et des administrateurs (SQLite / MariaDB).';
    }

    public function up(Schema $schema): void
    {
        $initial = new Schema();
        $article = $initial->createTable('article');
        $article->addColumn('id', 'integer', ['autoincrement' => true]);
        $article->setPrimaryKey(['id']);
        $article->addColumn('title', 'string', ['length' => 180]);
        $article->addColumn('slug', 'string', ['length' => 180]);
        $article->addUniqueIndex(['slug'], 'UNIQ_23A0E66989D9B62');
        $article->addColumn('category', 'string', ['length' => 80]);
        $article->addColumn('excerpt', 'text');
        $article->addColumn('content', 'text');
        $article->addColumn('image', 'string', ['length' => 255, 'notnull' => false]);
        $article->addColumn('image_alt', 'string', ['length' => 255]);
        $article->addColumn('published', 'boolean');
        $article->addColumn('published_at', 'datetime_immutable', ['notnull' => false]);
        $section = $initial->createTable('section');
        $section->addColumn('id', 'integer', ['autoincrement' => true]);
        $section->setPrimaryKey(['id']);
        $section->addColumn('code', 'string', ['length' => 80]);
        $section->addUniqueIndex(['code'], 'UNIQ_2D737AEF77153098');
        $section->addColumn('title', 'string', ['length' => 255]);
        $section->addColumn('intro', 'text');
        $section->addColumn('content', 'text');
        $section->addColumn('image', 'string', ['length' => 255, 'notnull' => false]);
        $section->addColumn('image_alt', 'string', ['length' => 255]);
        $user = $initial->createTable('user');
        $user->addColumn('id', 'integer', ['autoincrement' => true]);
        $user->setPrimaryKey(['id']);
        $user->addColumn('email', 'string', ['length' => 180]);
        $user->addUniqueIndex(['email'], 'UNIQ_8D93D649E7927C74');
        $user->addColumn('password', 'string', ['length' => 255]);
        foreach ($initial->toSql($this->connection->getDatabasePlatform()) as $sql) {
            $this->addSql($sql);
        }
    }

    public function down(Schema $schema): void
    {
        foreach (['article', 'section', 'user'] as $table) {
            $this->addSql('DROP TABLE '.$this->connection->getDatabasePlatform()->quoteIdentifier($table));
        }
    }
}
