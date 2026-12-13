<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213101550 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adresse lisible des actus';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE actu ADD slug VARCHAR(90) DEFAULT NULL');
        $this->addSql("UPDATE actu SET slug = 'actu-' || id");
        $this->addSql('ALTER TABLE actu ALTER slug SET NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_83730342989D9B62 ON actu (slug)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_83730342989D9B62');
        $this->addSql('ALTER TABLE actu DROP slug');
    }
}
