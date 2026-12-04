<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204012311 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add maximum HP and armor class to D&D character profiles.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE dnd_character ADD max_hp INT DEFAULT 10 NOT NULL');
        $this->addSql('ALTER TABLE dnd_character ADD armor_class INT DEFAULT 10 NOT NULL');

        $this->addSql('ALTER TABLE dnd_character ALTER COLUMN max_hp DROP DEFAULT');
        $this->addSql('ALTER TABLE dnd_character ALTER COLUMN armor_class DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE dnd_character DROP max_hp');
        $this->addSql('ALTER TABLE dnd_character DROP armor_class');
    }
}
