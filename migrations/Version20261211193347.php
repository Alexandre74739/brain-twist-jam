<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261211193347 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Changement de mot de passe imposé après une création ou une modification par un admin';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utilisateur ADD mot_de_passe_a_changer BOOLEAN DEFAULT false NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utilisateur DROP mot_de_passe_a_changer');
    }
}
