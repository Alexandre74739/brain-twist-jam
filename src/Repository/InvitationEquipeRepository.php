<?php

namespace App\Repository;

use App\Entity\Equipe;
use App\Entity\InvitationEquipe;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class InvitationEquipeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InvitationEquipe::class);
    }

    public function envoyeesPar(Equipe $equipe): array
    {
        return $this->createQueryBuilder('i')
            ->addSelect('u')
            ->join('i.invite', 'u')
            ->where('i.equipe = :equipe')
            ->setParameter('equipe', $equipe)
            ->orderBy('i.creeLe', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function recuesPar(Utilisateur $utilisateur): array
    {
        return $this->createQueryBuilder('i')
            ->addSelect('e')
            ->join('i.equipe', 'e')
            ->where('i.invite = :utilisateur')
            ->setParameter('utilisateur', $utilisateur)
            ->orderBy('i.creeLe', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function existe(Equipe $equipe, Utilisateur $invite): bool
    {
        return null !== $this->findOneBy(['equipe' => $equipe, 'invite' => $invite]);
    }

    public function supprimerCellesDe(Utilisateur $invite): void
    {
        $this->createQueryBuilder('i')
            ->delete()
            ->where('i.invite = :invite')
            ->setParameter('invite', $invite)
            ->getQuery()
            ->execute();
    }
}
