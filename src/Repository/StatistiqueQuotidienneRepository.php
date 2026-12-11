<?php

namespace App\Repository;

use App\Entity\StatistiqueQuotidienne;
use App\Statistiques\Indicateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class StatistiqueQuotidienneRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StatistiqueQuotidienne::class);
    }

    public function compter(Indicateur $indicateur): void
    {
        $this->getEntityManager()->getConnection()->executeStatement(
            'INSERT INTO statistique_quotidienne (jour, indicateur, nombre) VALUES (:jour, :indicateur, 1)
             ON CONFLICT (jour, indicateur) DO UPDATE SET nombre = statistique_quotidienne.nombre + 1',
            [
                'jour' => (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('Y-m-d'),
                'indicateur' => $indicateur->value,
            ],
        );
    }

    public function parJour(Indicateur $indicateur, ?\DateTimeImmutable $depuis): array
    {
        return array_map('intval', $this->getEntityManager()->getConnection()->fetchAllKeyValue(
            'SELECT to_char(jour, \'YYYY-MM-DD\'), nombre FROM statistique_quotidienne WHERE indicateur = :indicateur AND jour >= :depuis ORDER BY 1',
            [
                'indicateur' => $indicateur->value,
                'depuis' => null === $depuis ? '1970-01-01' : $depuis->format('Y-m-d'),
            ],
        ));
    }
}
