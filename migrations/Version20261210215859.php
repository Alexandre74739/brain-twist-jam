<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210215859 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Équipes : chef d\'équipe, attribué au membre inscrit le plus tôt pour les équipes existantes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE equipe ADD chef_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE equipe ADD CONSTRAINT FK_2449BA15150A48F1 FOREIGN KEY (chef_id) REFERENCES utilisateur (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('CREATE INDEX IDX_2449BA15150A48F1 ON equipe (chef_id)');
        $this->addSql('UPDATE equipe SET chef_id = (SELECT u.id FROM utilisateur u WHERE u.equipe_id = equipe.id ORDER BY u.id ASC LIMIT 1)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE equipe DROP CONSTRAINT FK_2449BA15150A48F1');
        $this->addSql('DROP INDEX IDX_2449BA15150A48F1');
        $this->addSql('ALTER TABLE equipe DROP chef_id');
    }
}
