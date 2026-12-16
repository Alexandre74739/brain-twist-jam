<?php

namespace App\Repository;

use App\Entity\CommentaireEquipe;
use App\Entity\Equipe;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\ParameterType;
use Doctrine\Persistence\ManagerRegistry;

class CommentaireEquipeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CommentaireEquipe::class);
    }

    public function listerPour(Equipe $equipe): array
    {
        $commentaires = $this->createQueryBuilder('c')
            ->addSelect('a', 'r', 'ra', 'rm')
            ->leftJoin('c.auteur', 'a')
            ->leftJoin('c.reponses', 'r')
            ->leftJoin('r.auteur', 'ra')
            ->leftJoin('r.reponseA', 'rm')
            ->where('c.equipe = :equipe')
            ->andWhere('c.parent IS NULL')
            ->setParameter('equipe', $equipe)
            ->orderBy('c.ecritLe', 'DESC')
            ->addOrderBy('c.id', 'DESC')
            ->addOrderBy('r.ecritLe', 'ASC')
            ->addOrderBy('r.id', 'ASC')
            ->getQuery()
            ->getResult();

        usort($commentaires, static fn (CommentaireEquipe $a, CommentaireEquipe $b) => $b->estDeLOrganisation() <=> $a->estDeLOrganisation());

        return $commentaires;
    }

    public function compterParEquipe(array $equipes): array
    {
        $ids = array_map(static fn (Equipe $equipe) => $equipe->getId(), $equipes);
        if ([] === $ids) {
            return [];
        }

        return array_map('intval', $this->getEntityManager()->getConnection()->fetchAllKeyValue(
            'SELECT equipe_id, COUNT(*) FROM commentaire_equipe WHERE equipe_id IN (?) GROUP BY equipe_id',
            [$ids],
            [ArrayParameterType::INTEGER],
        ));
    }

    public function aDejaCommente(Equipe $equipe, Utilisateur $utilisateur): bool
    {
        return null !== $this->findOneBy(['equipe' => $equipe, 'auteur' => $utilisateur, 'parent' => null]);
    }

    public function equipesCommenteesPar(array $equipes, Utilisateur $utilisateur): array
    {
        $ids = array_map(static fn (Equipe $equipe) => $equipe->getId(), $equipes);
        if ([] === $ids) {
            return [];
        }

        return array_map('intval', $this->getEntityManager()->getConnection()->fetchFirstColumn(
            'SELECT DISTINCT equipe_id FROM commentaire_equipe WHERE auteur_id = ? AND equipe_id IN (?)',
            [$utilisateur->getId(), $ids],
            [ParameterType::INTEGER, ArrayParameterType::INTEGER],
        ));
    }
}
