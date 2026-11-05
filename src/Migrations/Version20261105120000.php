<?php

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261105120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Couleurs de texte et de fond facultatives pour les rubriques administrables.';
    }

    public function up(Schema $schema): void
    {
        $section = $schema->getTable('section');
        $section->addColumn('text_color', 'string', ['length' => 7, 'notnull' => false]);
        $section->addColumn('background_color', 'string', ['length' => 7, 'notnull' => false]);
    }

    public function down(Schema $schema): void
    {
        $section = $schema->getTable('section');
        $section->dropColumn('text_color');
        $section->dropColumn('background_color');
    }
}
