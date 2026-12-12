<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261212202543 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phases datées des éditions et annonces du jury à valider';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE edition ADD rendu_le TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('ALTER TABLE edition ADD resultats_le TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('ALTER TABLE evenement_planning ADD valide BOOLEAN DEFAULT true NOT NULL');
        $this->addSql('ALTER TABLE evenement_planning ADD propose_par_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE evenement_planning ADD CONSTRAINT FK_5BFF241E168A12A2 FOREIGN KEY (propose_par_id) REFERENCES utilisateur (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('CREATE INDEX IDX_5BFF241E168A12A2 ON evenement_planning (propose_par_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE edition DROP rendu_le');
        $this->addSql('ALTER TABLE edition DROP resultats_le');
        $this->addSql('ALTER TABLE evenement_planning DROP CONSTRAINT FK_5BFF241E168A12A2');
        $this->addSql('DROP INDEX IDX_5BFF241E168A12A2');
        $this->addSql('ALTER TABLE evenement_planning DROP valide');
        $this->addSql('ALTER TABLE evenement_planning DROP propose_par_id');
    }
}
