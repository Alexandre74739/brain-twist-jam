<?php

namespace App\Repository;

use App\Entity\Equipe;
use App\Entity\Utilisateur;
use App\Equipe\FiltreEquipes;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\LockMode;
use Doctrine\DBAL\Query\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

class EquipeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Equipe::class);
    }

    public function verrouiller(Equipe $equipe): void
    {
        $this->getEntityManager()->lock($equipe, LockMode::PESSIMISTIC_WRITE);
    }

    public function compterMembres(Equipe $equipe): int
    {
        return (int) $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(u.id)')
            ->from(Utilisateur::class, 'u')
            ->where('u.equipe = :equipe')
            ->setParameter('equipe', $equipe)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function rechercher(FiltreEquipes $filtre, ?Equipe $exclue, int $parPage): array
    {
        $requete = $this->requeteRecherche($filtre, $exclue);

        $total = (int) $this->getEntityManager()->getConnection()
            ->executeQuery(\sprintf('SELECT COUNT(*) FROM (%s) resultats', $requete->getSQL()), $requete->getParameters(), $requete->getParameterTypes())
            ->fetchOne();

        $ids = $requete
            ->orderBy('e.recrute', 'DESC')
            ->addOrderBy('COUNT(u.id)', 'ASC')
            ->addOrderBy('LOWER(e.nom)', 'ASC')
            ->setFirstResult(($filtre->page - 1) * $parPage)
            ->setMaxResults($parPage)
            ->executeQuery()
            ->fetchFirstColumn();

        return ['equipes' => $this->chargerAvecMembres(array_map('intval', $ids)), 'total' => $total];
    }

    public function statistiques(?Equipe $exclue): array
    {
        $requete = $this->requeteRecherche(new FiltreEquipes(), $exclue)
            ->select('e.recrute', 'COUNT(u.id) AS membres');

        $ligne = $this->getEntityManager()->getConnection()->executeQuery(
            \sprintf('SELECT COUNT(*) AS equipes, COUNT(*) FILTER (WHERE recrute AND membres < :taille) AS recrutent, COALESCE(SUM(:taille - membres) FILTER (WHERE recrute AND membres < :taille), 0) AS places FROM (%s) resultats', $requete->getSQL()),
            $requete->getParameters() + ['taille' => Equipe::TAILLE_MAX],
            $requete->getParameterTypes(),
        )->fetchAssociative();

        return array_map('intval', $ligne ?: ['equipes' => 0, 'recrutent' => 0, 'places' => 0]);
    }

    public function trouverAvecMembres(int $id): ?Equipe
    {
        return $this->chargerAvecMembres([$id])[0] ?? null;
    }

    private function requeteRecherche(FiltreEquipes $filtre, ?Equipe $exclue): QueryBuilder
    {
        $requete = $this->getEntityManager()->getConnection()->createQueryBuilder()
            ->select('e.id')
            ->from('equipe', 'e')
            ->leftJoin('e', 'utilisateur', 'u', 'u.equipe_id = e.id')
            ->groupBy('e.id');

        if (null !== $exclue?->getId()) {
            $requete->andWhere('e.id <> :exclue')->setParameter('exclue', $exclue->getId());
        }
        if ('' !== $filtre->recherche()) {
            $requete->andWhere('LOWER(e.nom) LIKE :motif')
                ->setParameter('motif', '%'.addcslashes(mb_strtolower($filtre->recherche()), '%_\\').'%');
        }
        if ($filtre->recrute) {
            $requete->andWhere('e.recrute = true');
        }
        if (null !== $filtre->specialiteChoisie()) {
            $requete->andWhere('CAST(e.specialites_recherchees AS jsonb) @> CAST(:specialite AS jsonb)')
                ->setParameter('specialite', json_encode([$filtre->specialiteChoisie()->value], \JSON_THROW_ON_ERROR));
        }
        if ($filtre->places) {
            $requete->having('COUNT(u.id) < :taille')->setParameter('taille', Equipe::TAILLE_MAX);
        }

        return $requete;
    }

    private function chargerAvecMembres(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $equipes = $this->createQueryBuilder('e')
            ->addSelect('m')
            ->leftJoin('e.membres', 'm')
            ->where('e.id IN (:ids)')
            ->setParameter('ids', $ids, ArrayParameterType::INTEGER)
            ->getQuery()
            ->getResult();

        $positions = array_flip($ids);
        usort($equipes, static fn (Equipe $a, Equipe $b) => $positions[$a->getId()] <=> $positions[$b->getId()]);

        return $equipes;
    }
}
