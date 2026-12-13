<?php

namespace App\Repository;

use App\Entity\Actu;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

class ActuRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Actu::class);
    }

    public function listerPubliees(\DateTimeImmutable $maintenant): array
    {
        return $this->requete()
            ->where('a.valide = true')
            ->andWhere('a.publieeLe <= :maintenant')
            ->setParameter('maintenant', $maintenant)
            ->orderBy('a.publieeLe', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function listerProgrammees(\DateTimeImmutable $maintenant, ?Utilisateur $auteur = null): array
    {
        return $this->pourAuteur($this->requete(), $auteur)
            ->andWhere('a.valide = true')
            ->andWhere('a.publieeLe > :maintenant')
            ->setParameter('maintenant', $maintenant)
            ->orderBy('a.publieeLe', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function listerEnAttente(?Utilisateur $auteur = null): array
    {
        return $this->pourAuteur($this->requete(), $auteur)
            ->andWhere('a.valide = false')
            ->orderBy('a.creeLe', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function slugEstPris(string $slug, ?Actu $sauf = null): bool
    {
        $requete = $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.slug = :slug')
            ->setParameter('slug', $slug);

        if (null !== $sauf?->getId()) {
            $requete->andWhere('a.id <> :id')->setParameter('id', $sauf->getId());
        }

        return (int) $requete->getQuery()->getSingleScalarResult() > 0;
    }

    private function requete(): QueryBuilder
    {
        return $this->createQueryBuilder('a')
            ->addSelect('auteur')
            ->leftJoin('a.auteur', 'auteur');
    }

    private function pourAuteur(QueryBuilder $requete, ?Utilisateur $auteur): QueryBuilder
    {
        if (null !== $auteur) {
            $requete->andWhere('a.auteur = :auteur')->setParameter('auteur', $auteur);
        }

        return $requete;
    }
}
