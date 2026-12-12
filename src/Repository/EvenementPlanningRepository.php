<?php

namespace App\Repository;

use App\Entity\Edition;
use App\Entity\EvenementPlanning;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class EvenementPlanningRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EvenementPlanning::class);
    }

    public function listerPourEdition(Edition $edition): array
    {
        return $this->findBy(['edition' => $edition], ['debutLe' => 'ASC', 'id' => 'ASC']);
    }

    public function listerValidesPourEdition(Edition $edition): array
    {
        return $this->findBy(['edition' => $edition, 'valide' => true], ['debutLe' => 'ASC', 'id' => 'ASC']);
    }

    public function compterEnAttentePour(Edition $edition, Utilisateur $auteur): int
    {
        return $this->count(['edition' => $edition, 'valide' => false, 'proposePar' => $auteur]);
    }

    public function compterParEdition(): array
    {
        $lignes = $this->createQueryBuilder('e')
            ->select('IDENTITY(e.edition) AS annee', 'COUNT(e.id) AS nombre')
            ->groupBy('e.edition')
            ->getQuery()
            ->getArrayResult();

        return array_column($lignes, 'nombre', 'annee');
    }

    public function listerAVenir(Edition $edition, \DateTimeImmutable $instant, int $nombre): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.edition = :edition')
            ->andWhere('e.valide = true')
            ->andWhere('e.debutLe >= :instant OR e.finLe >= :instant')
            ->setParameter('edition', $edition)
            ->setParameter('instant', $instant)
            ->orderBy('e.debutLe', 'ASC')
            ->setMaxResults($nombre)
            ->getQuery()
            ->getResult();
    }
}
