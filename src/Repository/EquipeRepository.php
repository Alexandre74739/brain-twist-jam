<?php

namespace App\Repository;

use App\Entity\Equipe;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

class EquipeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Equipe::class);
    }

    public function verrouiller(Equipe $equipe): void
    {
        $this->getEntityManager()->lock($equipe, LockMode::PESSIMISTIC_WRITE);
    }

    public function compterMembres(Equipe $equipe): int
    {
        return (int) $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(u.id)')
            ->from(Utilisateur::class, 'u')
            ->where('u.equipe = :equipe')
            ->setParameter('equipe', $equipe)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
