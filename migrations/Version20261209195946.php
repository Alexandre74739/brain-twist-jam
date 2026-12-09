<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209195946 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Suivi de la dernière activité des comptes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utilisateur ADD derniere_activite_le TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('UPDATE utilisateur SET derniere_activite_le = cree_le');
        $this->addSql('ALTER TABLE utilisateur ALTER derniere_activite_le SET NOT NULL');
        $this->addSql('ALTER TABLE utilisateur ADD averti_inactivite_le TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utilisateur DROP derniere_activite_le');
        $this->addSql('ALTER TABLE utilisateur DROP averti_inactivite_le');
    }
}
