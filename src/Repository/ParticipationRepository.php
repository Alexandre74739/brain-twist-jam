<?php

namespace App\Repository;

use App\Entity\Participation;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ParticipationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Participation::class);
    }

    public function historique(Utilisateur $utilisateur): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('e', 'ed', 'autres', 'u')
            ->join('p.equipeEdition', 'e')
            ->join('e.edition', 'ed')
            ->join('e.participations', 'autres')
            ->leftJoin('autres.utilisateur', 'u')
            ->where('p.utilisateur = :utilisateur')
            ->setParameter('utilisateur', $utilisateur)
            ->orderBy('ed.annee', 'DESC')
            ->addOrderBy('u.pseudo', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
