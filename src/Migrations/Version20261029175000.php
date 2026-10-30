<?php

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261029175000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Textes administrables et exemples de la maquette exclus de la production.';
    }

    public function up(Schema $schema): void
    {
        $schema->getTable('section')->addColumn('eyebrow', 'string', ['length' => 255, 'default' => '']);
        $schema->getTable('section')->addColumn('button_label', 'string', ['length' => 255, 'default' => '']);
        $schema->getTable('section')->addColumn('secondary_button_label', 'string', ['length' => 255, 'default' => '']);
        $schema->getTable('article')->addColumn('example', 'boolean', ['default' => false]);
        foreach (['Entrepreneuriat' => 'Entrepreneuriat atypique', 'Neurodiversité' => 'Fonctionnement cognitif', 'Innovation inclusive' => 'Accessibilité cognitive'] as $before => $after) {
            $this->addSql('UPDATE article SET category = ? WHERE category = ?', [$after, $before]);
        }
    }

    public function down(Schema $schema): void
    {
        foreach (['eyebrow', 'button_label', 'secondary_button_label'] as $column) {
            $schema->getTable('section')->dropColumn($column);
        }
        $schema->getTable('article')->dropColumn('example');
        foreach (['Entrepreneuriat atypique' => 'Entrepreneuriat', 'Fonctionnement cognitif' => 'Neurodiversité', 'Accessibilité cognitive' => 'Innovation inclusive'] as $before => $after) {
            $this->addSql('UPDATE article SET category = ? WHERE category = ?', [$after, $before]);
        }
    }
}
