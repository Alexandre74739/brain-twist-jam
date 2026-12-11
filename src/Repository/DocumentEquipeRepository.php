<?php

namespace App\Repository;

use App\Entity\DocumentEquipe;
use App\Entity\Equipe;
use App\Equipe\CategorieDocument;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class DocumentEquipeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DocumentEquipe::class);
    }

    public function parCategorie(Equipe $equipe): array
    {
        $documents = $this->createQueryBuilder('d')
            ->addSelect('a')
            ->leftJoin('d.deposePar', 'a')
            ->where('d.equipe = :equipe')
            ->andWhere('d.complet = true')
            ->setParameter('equipe', $equipe)
            ->orderBy('d.deposeLe', 'DESC')
            ->getQuery()
            ->getResult();

        $categories = [];
        foreach (CategorieDocument::cases() as $categorie) {
            $categories[$categorie->value] = [
                'categorie' => $categorie,
                'documents' => array_values(array_filter(
                    $documents,
                    static fn (DocumentEquipe $document) => $document->getCategorie() === $categorie,
                )),
            ];
        }

        return $categories;
    }

    public function espaceUtilise(Equipe $equipe, \DateTimeImmutable $debutReservations): int
    {
        return (int) $this->createQueryBuilder('d')
            ->select('COALESCE(SUM(d.tailleStockee), 0)')
            ->where('d.equipe = :equipe')
            ->andWhere('d.complet = true OR d.deposeLe >= :debut')
            ->setParameter('equipe', $equipe)
            ->setParameter('debut', $debutReservations)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return list<DocumentEquipe>
     */
    public function inachevesAvant(\DateTimeImmutable $limite, ?Equipe $equipe = null): array
    {
        $requete = $this->createQueryBuilder('d')
            ->where('d.complet = false')
            ->andWhere('d.deposeLe < :limite')
            ->setParameter('limite', $limite);

        if (null !== $equipe) {
            $requete->andWhere('d.equipe = :equipe')->setParameter('equipe', $equipe);
        }

        return $requete->getQuery()->getResult();
    }

    /**
     * @return array<string, true>
     */
    public function cles(): array
    {
        $cles = $this->createQueryBuilder('d')
            ->select('d.cle')
            ->getQuery()
            ->getSingleColumnResult();

        return array_fill_keys($cles, true);
    }
}
