<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204121248 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Link D&D encounter combatants to character profiles.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE encounter_combatant ADD character_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE encounter_combatant ADD CONSTRAINT FK_D638D05B1136BE75 FOREIGN KEY (character_id) REFERENCES dnd_character (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('CREATE INDEX IDX_D638D05B1136BE75 ON encounter_combatant (character_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE encounter_combatant DROP CONSTRAINT FK_D638D05B1136BE75');
        $this->addSql('DROP INDEX IDX_D638D05B1136BE75');
        $this->addSql('ALTER TABLE encounter_combatant DROP character_id');
    }
}
