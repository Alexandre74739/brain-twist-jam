<?php

namespace App\Repository;

use App\Entity\StatistiqueSuppression;
use App\Profil\MotifSuppression;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class StatistiqueSuppressionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StatistiqueSuppression::class);
    }

    public function compter(MotifSuppression $motif): void
    {
        $this->getEntityManager()->getConnection()->executeStatement(
            'INSERT INTO statistique_suppression (mois, motif, nombre) VALUES (date_trunc(\'month\', CURRENT_DATE), :motif, 1)
             ON CONFLICT (mois, motif) DO UPDATE SET nombre = statistique_suppression.nombre + 1',
            ['motif' => $motif->value],
        );
    }
}
