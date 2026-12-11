<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261211153913 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Date de révélation du thème';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE edition ADD theme_revele_le TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE edition DROP theme_revele_le');
    }
}
