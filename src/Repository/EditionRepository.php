<?php

namespace App\Repository;

use App\Entity\Edition;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class EditionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Edition::class);
    }

    public function trouverEnCours(): ?Edition
    {
        return $this->findOneBy(['enCours' => true]);
    }

    public function listerPage(int $page, int $parPage): array
    {
        return $this->findBy([], ['annee' => 'DESC'], $parPage, ($page - 1) * $parPage);
    }

    public function definirEnCours(Edition $edition): void
    {
        $this->getEntityManager()->wrapInTransaction(function () use ($edition): void {
            $this->createQueryBuilder('e')
                ->update()
                ->set('e.enCours', 'false')
                ->where('e.annee <> :annee')
                ->setParameter('annee', $edition->getAnnee())
                ->getQuery()
                ->execute();

            $edition->setEnCours(true);
        });
    }
}
