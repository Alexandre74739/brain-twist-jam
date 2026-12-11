<?php

namespace App\Repository;

use App\Entity\DemandeEquipe;
use App\Entity\Equipe;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class DemandeEquipeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DemandeEquipe::class);
    }

    public function recuesPar(Equipe $equipe): array
    {
        return $this->createQueryBuilder('d')
            ->addSelect('u')
            ->join('d.demandeur', 'u')
            ->where('d.equipe = :equipe')
            ->setParameter('equipe', $equipe)
            ->orderBy('d.creeLe', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function envoyeesPar(Utilisateur $utilisateur): array
    {
        return $this->createQueryBuilder('d')
            ->addSelect('e')
            ->join('d.equipe', 'e')
            ->where('d.demandeur = :utilisateur')
            ->setParameter('utilisateur', $utilisateur)
            ->orderBy('d.creeLe', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function trouver(Equipe $equipe, Utilisateur $demandeur): ?DemandeEquipe
    {
        return $this->findOneBy(['equipe' => $equipe, 'demandeur' => $demandeur]);
    }

    public function compterEnvoyeesPar(Utilisateur $utilisateur): int
    {
        return $this->count(['demandeur' => $utilisateur]);
    }

    public function supprimerCellesDe(Utilisateur $demandeur): void
    {
        $this->createQueryBuilder('d')
            ->delete()
            ->where('d.demandeur = :demandeur')
            ->setParameter('demandeur', $demandeur)
            ->getQuery()
            ->execute();
    }
}
