<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204023044 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add armor class to D&D encounter combatants.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE encounter_combatant ADD armor_class INT DEFAULT 10 NOT NULL');
        $this->addSql('ALTER TABLE encounter_combatant ALTER COLUMN armor_class DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE encounter_combatant DROP armor_class');
    }
}
