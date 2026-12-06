<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204123421 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Prevent duplicate character profiles in the D&D encounter.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_d638d05b1136be75');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_D638D05B1136BE75 ON encounter_combatant (character_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_D638D05B1136BE75');
        $this->addSql('CREATE INDEX idx_d638d05b1136be75 ON encounter_combatant (character_id)');
    }
}
