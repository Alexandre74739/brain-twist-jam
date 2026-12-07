<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207220549 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Connexion avec Google : identifiant, photo et mot de passe facultatif';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utilisateur ADD google_id VARCHAR(64) DEFAULT NULL');
        $this->addSql('ALTER TABLE utilisateur ADD avatar_url VARCHAR(500) DEFAULT NULL');
        $this->addSql('ALTER TABLE utilisateur ALTER password DROP NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1D1C63B376F5C865 ON utilisateur (google_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_1D1C63B376F5C865');
        $this->addSql('ALTER TABLE utilisateur DROP google_id');
        $this->addSql('ALTER TABLE utilisateur DROP avatar_url');
        $this->addSql('ALTER TABLE utilisateur ALTER password SET NOT NULL');
    }
}
