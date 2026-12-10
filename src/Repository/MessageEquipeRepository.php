<?php

namespace App\Repository;

use App\Entity\Equipe;
use App\Entity\MessageEquipe;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

class MessageEquipeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MessageEquipe::class);
    }

    public function derniers(Equipe $equipe, int $nombre): array
    {
        $messages = $this->requete($equipe)
            ->orderBy('m.id', 'DESC')
            ->setMaxResults($nombre)
            ->getQuery()
            ->getResult();

        return array_reverse($messages);
    }

    public function apres(Equipe $equipe, int $dernierId, int $nombre): array
    {
        return $this->requete($equipe)
            ->andWhere('m.id > :dernierId')
            ->setParameter('dernierId', $dernierId)
            ->orderBy('m.id', 'ASC')
            ->setMaxResults($nombre)
            ->getQuery()
            ->getResult();
    }

    private function requete(Equipe $equipe): QueryBuilder
    {
        return $this->createQueryBuilder('m')
            ->addSelect('a')
            ->leftJoin('m.auteur', 'a')
            ->where('m.equipe = :equipe')
            ->setParameter('equipe', $equipe);
    }
}
