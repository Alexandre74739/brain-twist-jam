<?php

namespace App\Repository;

use App\Entity\Edition;
use App\Entity\EquipeEdition;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class EquipeEditionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EquipeEdition::class);
    }

    public function nomsArchives(Edition $edition): array
    {
        return $this->createQueryBuilder('e')
            ->select('e.nom')
            ->where('e.edition = :edition')
            ->setParameter('edition', $edition)
            ->getQuery()
            ->getSingleColumnResult();
    }
}
