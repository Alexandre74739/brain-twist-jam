<?php

namespace App\Repository;

use App\Entity\Equipe;
use App\Entity\ImageEquipe;
use App\Equipe\TypeImage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ImageEquipeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ImageEquipe::class);
    }

    public function trouverPour(Equipe|int $equipe, TypeImage $type): ?ImageEquipe
    {
        return $this->findOneBy(['equipe' => $equipe, 'type' => $type]);
    }
}
