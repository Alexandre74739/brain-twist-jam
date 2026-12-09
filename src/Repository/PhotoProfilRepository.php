<?php

namespace App\Repository;

use App\Entity\PhotoProfil;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class PhotoProfilRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PhotoProfil::class);
    }

    public function trouverPour(Utilisateur|int $utilisateur): ?PhotoProfil
    {
        return $this->findOneBy(['utilisateur' => $utilisateur]);
    }
}
