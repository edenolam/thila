<?php

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261103190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Positionnement national des trois formats THILA, sans remplacer les métadonnées personnalisées.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('UPDATE section SET title = ? WHERE code = ? AND title = ?', [
            'THILA | Accompagnements, ateliers et conférences', 'seo', 'THILA · Une autre façon d’habiter le monde',
        ]);
        $this->addSql('UPDATE section SET intro = ? WHERE code = ? AND intro = ?', [
            'Accompagnements, ateliers et conférences sur la neurodiversité, l’entrepreneuriat inclusif et l’accessibilité cognitive, pour des publics partout en France.',
            'seo',
            'THILA accompagne les entrepreneurs neurodivergents, les structures d’accompagnement et les organisations pour un entrepreneuriat accessible et inclusif.',
        ]);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('UPDATE section SET title = ? WHERE code = ? AND title = ?', [
            'THILA · Une autre façon d’habiter le monde', 'seo', 'THILA | Accompagnements, ateliers et conférences',
        ]);
        $this->addSql('UPDATE section SET intro = ? WHERE code = ? AND intro = ?', [
            'THILA accompagne les entrepreneurs neurodivergents, les structures d’accompagnement et les organisations pour un entrepreneuriat accessible et inclusif.',
            'seo',
            'Accompagnements, ateliers et conférences sur la neurodiversité, l’entrepreneuriat inclusif et l’accessibilité cognitive, pour des publics partout en France.',
        ]);
    }
}
