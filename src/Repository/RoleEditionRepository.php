<?php

namespace App\Repository;

use App\Entity\Edition;
use App\Entity\RoleEdition;
use App\Entity\Utilisateur;
use App\Security\Role;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class RoleEditionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RoleEdition::class);
    }

    public function historique(Utilisateur $utilisateur): array
    {
        return $this->createQueryBuilder('r')
            ->addSelect('ed')
            ->join('r.edition', 'ed')
            ->where('r.utilisateur = :utilisateur')
            ->setParameter('utilisateur', $utilisateur)
            ->orderBy('ed.annee', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function dejaArchives(Edition $edition): array
    {
        return array_map(
            static fn (RoleEdition $role) => self::cle($role->getUtilisateur(), $role->getRole()),
            $this->findBy(['edition' => $edition]),
        );
    }

    public static function cle(Utilisateur $utilisateur, Role $role): string
    {
        return $utilisateur->getId().'-'.$role->value;
    }
}
