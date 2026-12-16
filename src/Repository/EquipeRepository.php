<?php

namespace App\Repository;

use App\Entity\Equipe;
use App\Entity\Utilisateur;
use App\Equipe\FiltreEquipes;
use App\Jeu\FiltreJeux;
use App\Jeu\Genre;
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

    public function creationsParJour(?\DateTimeImmutable $depuis): array
    {
        return array_map('intval', $this->getEntityManager()->getConnection()->fetchAllKeyValue(
            "SELECT to_char(cree_le AT TIME ZONE 'UTC' AT TIME ZONE 'Europe/Paris', 'YYYY-MM-DD'), COUNT(*) FROM equipe WHERE cree_le >= :depuis GROUP BY 1 ORDER BY 1",
            ['depuis' => null === $depuis ? '1970-01-01' : $depuis->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s')],
        ));
    }

    public function listerJeuxMisEnAvant(): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.jeuItch IS NOT NULL')
            ->andWhere('e.misEnAvantLe IS NOT NULL')
            ->orderBy('e.misEnAvantLe', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function rechercherJeux(FiltreJeux $filtre, int $parPage): array
    {
        $requete = $this->getEntityManager()->getConnection()->createQueryBuilder()
            ->select('e.id')
            ->from('equipe', 'e')
            ->where('e.jeu_itch IS NOT NULL');

        if (!$filtre->estActif()) {
            $requete->andWhere('e.mis_en_avant_le IS NULL');
        }
        if ('' !== $filtre->recherche()) {
            $requete->andWhere("(LOWER(e.nom) LIKE :motif OR LOWER(e.jeu_itch->>'titre') LIKE :motif)")
                ->setParameter('motif', '%'.addcslashes(mb_strtolower($filtre->recherche()), '%_\\').'%');
        }
        if ([] !== $filtre->genresChoisis()) {
            $requete->andWhere("jsonb_exists_any(CAST(e.jeu_itch AS jsonb)->'genres', CAST(:genres AS text[]))")
                ->setParameter('genres', '{'.implode(',', array_map(static fn (Genre $genre) => $genre->value, $filtre->genresChoisis())).'}');
        }
        if ($filtre->selection) {
            $requete->andWhere('e.mis_en_avant_le IS NOT NULL');
        }
        $total = (int) (clone $requete)->select('COUNT(*)')->executeQuery()->fetchOne();

        $ids = $requete
            ->orderBy("LOWER(e.jeu_itch->>'titre')")
            ->addOrderBy('e.id')
            ->setFirstResult(($filtre->page - 1) * $parPage)
            ->setMaxResults($parPage)
            ->executeQuery()
            ->fetchFirstColumn();

        if ([] === $ids) {
            return ['equipes' => [], 'total' => $total];
        }

        $equipes = $this->createQueryBuilder('e')
            ->where('e.id IN (:ids)')
            ->setParameter('ids', array_map('intval', $ids), ArrayParameterType::INTEGER)
            ->getQuery()
            ->getResult();

        $positions = array_flip(array_map('intval', $ids));
        usort($equipes, static fn (Equipe $a, Equipe $b) => $positions[$a->getId()] <=> $positions[$b->getId()]);

        return ['equipes' => $equipes, 'total' => $total];
    }

    public function listerJeuxAActualiser(int $nombre): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.lienItch IS NOT NULL')
            ->orderBy('CASE WHEN e.jeuActualiseLe IS NULL THEN 0 ELSE 1 END')
            ->addOrderBy('e.jeuActualiseLe')
            ->setMaxResults($nombre)
            ->getQuery()
            ->getResult();
    }

    public function rechercherPourChoix(string $recherche, int $decalage, int $nombre): array
    {
        $requete = $this->createQueryBuilder('e')
            ->select('e', 'c')
            ->addSelect(\sprintf('(SELECT COUNT(u.id) FROM %s u WHERE u.equipe = e) AS membres', Utilisateur::class))
            ->leftJoin('e.chef', 'c')
            ->orderBy('LOWER(e.nom)')
            ->addOrderBy('e.id')
            ->setFirstResult($decalage)
            ->setMaxResults($nombre);

        if ('' !== trim($recherche)) {
            $requete->where('LOWER(e.nom) LIKE :motif')
                ->setParameter('motif', '%'.addcslashes(mb_strtolower(trim($recherche)), '%_\\').'%');
        }

        return array_map(static fn (array $ligne) => ['equipe' => $ligne[0], 'membres' => (int) $ligne['membres']], $requete->getQuery()->getResult());
    }

    public function trouverParSlugAvecMembres(string $slug): ?Equipe
    {
        return $this->createQueryBuilder('e')
            ->addSelect('m')
            ->leftJoin('e.membres', 'm')
            ->where('e.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();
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
