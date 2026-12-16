<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261216125402 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commentaire_equipe ADD parent_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE commentaire_equipe ADD reponse_a_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE commentaire_equipe ADD CONSTRAINT FK_30CD6A92727ACA70 FOREIGN KEY (parent_id) REFERENCES commentaire_equipe (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE commentaire_equipe ADD CONSTRAINT FK_30CD6A927B51A1B FOREIGN KEY (reponse_a_id) REFERENCES utilisateur (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('CREATE INDEX IDX_30CD6A92727ACA70 ON commentaire_equipe (parent_id)');
        $this->addSql('CREATE INDEX IDX_30CD6A927B51A1B ON commentaire_equipe (reponse_a_id)');
        $this->addSql('ALTER TABLE commentaire_equipe ADD modifie_le TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commentaire_equipe DROP CONSTRAINT FK_30CD6A92727ACA70');
        $this->addSql('ALTER TABLE commentaire_equipe DROP CONSTRAINT FK_30CD6A927B51A1B');
        $this->addSql('DROP INDEX IDX_30CD6A92727ACA70');
        $this->addSql('DROP INDEX IDX_30CD6A927B51A1B');
        $this->addSql('ALTER TABLE commentaire_equipe DROP parent_id');
        $this->addSql('ALTER TABLE commentaire_equipe DROP reponse_a_id');
        $this->addSql('ALTER TABLE commentaire_equipe DROP modifie_le');
    }
}
