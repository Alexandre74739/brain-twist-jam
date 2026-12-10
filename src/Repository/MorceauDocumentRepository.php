<?php

namespace App\Repository;

use App\Entity\DocumentEquipe;
use App\Entity\MorceauDocument;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class MorceauDocumentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MorceauDocument::class);
    }

    public function trouver(DocumentEquipe $document, int $position): ?MorceauDocument
    {
        return $this->findOneBy(['document' => $document, 'position' => $position]);
    }

    public function supprimer(DocumentEquipe $document, int $position): void
    {
        $this->createQueryBuilder('m')
            ->delete()
            ->where('m.document = :document')
            ->andWhere('m.position = :position')
            ->setParameter('document', $document)
            ->setParameter('position', $position)
            ->getQuery()
            ->execute();
    }

    public function bilan(DocumentEquipe $document): array
    {
        $resultat = $this->createQueryBuilder('m')
            ->select('COUNT(m.id) AS nombre', 'COALESCE(SUM(m.taille), 0) AS taille')
            ->where('m.document = :document')
            ->setParameter('document', $document)
            ->getQuery()
            ->getSingleResult();

        return ['nombre' => (int) $resultat['nombre'], 'taille' => (int) $resultat['taille']];
    }
}
