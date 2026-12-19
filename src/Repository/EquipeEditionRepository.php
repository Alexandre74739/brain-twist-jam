<?php

namespace App\Repository;

use App\Entity\Edition;
use App\Entity\EquipeEdition;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class EquipeEditionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EquipeEdition::class);
    }

    public function nomsArchives(Edition $edition): array
    {
        return $this->createQueryBuilder('e')
            ->select('e.nom')
            ->where('e.edition = :edition')
            ->setParameter('edition', $edition)
            ->getQuery()
            ->getSingleColumnResult();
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

    public function trouverParNom(Edition $edition, string $nom): ?EquipeEdition
    {
        return $this->findOneBy(['edition' => $edition, 'nom' => $nom]);
    }

    /**
     * @return list<EquipeEdition>
     */
    public function listerLaureats(?Edition $edition = null, ?Edition $exclue = null): array
    {
        $requete = $this->createQueryBuilder('e')
            ->addSelect('ed', 'p', 'u')
            ->join('e.edition', 'ed')
            ->leftJoin('e.participations', 'p')
            ->leftJoin('p.utilisateur', 'u')
            ->where('e.classement IS NOT NULL OR e.badges > 0')
            ->orderBy('ed.annee', 'DESC')
            ->addOrderBy('e.nom', 'ASC');

        if (null !== $edition) {
            $requete->andWhere('e.edition = :edition')->setParameter('edition', $edition);
        }
        if (null !== $exclue) {
            $requete->andWhere('e.edition != :exclue')->setParameter('exclue', $exclue);
        }

        return $requete->getQuery()->getResult();
    }
}
