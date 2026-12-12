<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261212195337 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Type des événements du planning : événement, twist, annonce, résultats';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE evenement_planning ADD type VARCHAR(20) DEFAULT \'evenement\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE evenement_planning DROP type');
    }
}
