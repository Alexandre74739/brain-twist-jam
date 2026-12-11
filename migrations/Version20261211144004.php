<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Entity\Equipe;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261211144004 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Slug des équipes pour leur adresse';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE equipe ADD slug VARCHAR(80) DEFAULT NULL');
    }

    public function postUp(Schema $schema): void
    {
        $pris = [];
        foreach ($this->connection->fetchAllAssociative('SELECT id, nom FROM equipe ORDER BY id') as $equipe) {
            $slug = Equipe::slugifier($equipe['nom']);
            if (isset($pris[$slug])) {
                $slug .= '-'.$equipe['id'];
            }
            $pris[$slug] = true;
            $this->connection->executeStatement('UPDATE equipe SET slug = :slug WHERE id = :id', ['slug' => $slug, 'id' => $equipe['id']]);
        }

        $this->connection->executeStatement('ALTER TABLE equipe ALTER slug SET NOT NULL');
        $this->connection->executeStatement('CREATE UNIQUE INDEX UNIQ_2449BA15989D9B62 ON equipe (slug)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_2449BA15989D9B62');
        $this->addSql('ALTER TABLE equipe DROP slug');
    }
}
