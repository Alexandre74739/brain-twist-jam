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

    public function supprimerInachevesAvant(Equipe $equipe, \DateTimeImmutable $limite): void
    {
        $this->createQueryBuilder('d')
            ->delete()
            ->where('d.equipe = :equipe')
            ->andWhere('d.complet = false')
            ->andWhere('d.deposeLe < :limite')
            ->setParameter('equipe', $equipe)
            ->setParameter('limite', $limite)
            ->getQuery()
            ->execute();
    }
}
