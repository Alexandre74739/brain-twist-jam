<?php

namespace App\Repository;

use App\Admin\FiltreUtilisateurs;
use App\Entity\Equipe;
use App\Entity\DemandeEquipe;
use App\Entity\InvitationEquipe;
use App\Entity\Utilisateur;
use App\Security\Role;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Query\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use Symfony\Bridge\Doctrine\Security\User\UserLoaderInterface;

class UtilisateurRepository extends ServiceEntityRepository implements PasswordUpgraderInterface, UserLoaderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Utilisateur::class);
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof Utilisateur) {
            throw new UnsupportedUserException(\sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->flush();
    }

    public function loadUserByIdentifier(string $identifier): ?Utilisateur
    {
        return $this->trouverParEmail($identifier);
    }

    public function trouverParEmail(string $email): ?Utilisateur
    {
        return $this->findOneBy(['email' => mb_strtolower(trim($email))]);
    }

    public function listerDerniersInscrits(int $nombre): array
    {
        return $this->createQueryBuilder('u')
            ->leftJoin('u.equipe', 'e')
            ->addSelect('e')
            ->orderBy('u.creeLe', 'DESC')
            ->setMaxResults($nombre)
            ->getQuery()
            ->getResult();
    }

    public function compterInscriptions(?\DateTimeImmutable $depuis): array
    {
        [$filtre, $parametres] = $this->filtrerDepuis($depuis);

        return array_map('intval', $this->getEntityManager()->getConnection()->fetchAssociative(
            \sprintf(
                'SELECT COUNT(*) AS inscrits, COUNT(*) FILTER (WHERE est_verifie) AS confirmes, COUNT(*) FILTER (WHERE google_id IS NOT NULL) AS google FROM %s WHERE %s',
                $this->getClassMetadata()->getTableName(),
                $filtre,
            ),
            $parametres,
        ));
    }

    public function compterActifsDepuis(\DateTimeImmutable $depuis): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.derniereActiviteLe >= :depuis')
            ->setParameter('depuis', $depuis)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function inscriptionsParJour(?\DateTimeImmutable $depuis): array
    {
        [$filtre, $parametres] = $this->filtrerDepuis($depuis);

        return array_map('intval', $this->getEntityManager()->getConnection()->fetchAllKeyValue(
            \sprintf(
                "SELECT to_char(cree_le AT TIME ZONE 'UTC' AT TIME ZONE 'Europe/Paris', 'YYYY-MM-DD'), COUNT(*) FROM %s WHERE %s GROUP BY 1 ORDER BY 1",
                $this->getClassMetadata()->getTableName(),
                $filtre,
            ),
            $parametres,
        ));
    }

    public function repartitionAges(?\DateTimeImmutable $depuis): array
    {
        [$filtre, $parametres] = $this->filtrerDepuis($depuis);

        return array_map('intval', $this->getEntityManager()->getConnection()->fetchAllKeyValue(
            \sprintf(
                "SELECT CASE WHEN a < 18 THEN 'Moins de 18 ans' WHEN a < 21 THEN '18 à 20 ans' WHEN a < 25 THEN '21 à 24 ans' WHEN a < 30 THEN '25 à 29 ans' ELSE '30 ans et plus' END, COUNT(*) FROM (SELECT date_part('year', age(current_date, date_naissance)) AS a FROM %s WHERE date_naissance IS NOT NULL AND %s) ages GROUP BY 1",
                $this->getClassMetadata()->getTableName(),
                $filtre,
            ),
            $parametres,
        ));
    }

    public function villesLesPlusRepresentees(?\DateTimeImmutable $depuis, int $nombre): array
    {
        [$filtre, $parametres] = $this->filtrerDepuis($depuis);

        return array_map('intval', $this->getEntityManager()->getConnection()->fetchAllKeyValue(
            \sprintf(
                "SELECT mode() WITHIN GROUP (ORDER BY initcap(lower(trim(ville)))), COUNT(*) FROM %s WHERE trim(coalesce(ville, '')) <> '' AND %s GROUP BY regexp_replace(lower(ville), '[^[:alnum:]]+', '', 'g') ORDER BY 2 DESC, 1 LIMIT %d",
                $this->getClassMetadata()->getTableName(),
                $filtre,
                $nombre,
            ),
            $parametres,
        ));
    }

    public function listerParRoles(array $roles, int $nombre): array
    {
        $conditions = [];
        $parametres = [];

        foreach (array_values($roles) as $index => $role) {
            $conditions[] = 'roles::text LIKE :role'.$index;
            $parametres['role'.$index] = '%"'.$role->value.'"%';
        }

        $ids = $this->getEntityManager()->getConnection()->fetchFirstColumn(
            \sprintf('SELECT id FROM %s WHERE %s ORDER BY cree_le DESC LIMIT %d', $this->getClassMetadata()->getTableName(), implode(' OR ', $conditions), $nombre),
            $parametres,
        );

        $positions = array_flip(array_map('intval', $ids));
        $utilisateurs = $this->findBy(['id' => array_keys($positions)]);
        usort($utilisateurs, static fn (Utilisateur $a, Utilisateur $b) => $positions[$a->getId()] <=> $positions[$b->getId()]);

        return $utilisateurs;
    }

    public function rechercherPourAdmin(FiltreUtilisateurs $filtre, int $parPage): array
    {
        $requete = $this->requeteAdmin($filtre->texte())->select('u.id');

        if ($filtre->estChoisi('non-confirmes')) {
            $requete->andWhere('u.est_verifie = false');
        }
        if ($filtre->estChoisi('sans-equipe')) {
            $requete->andWhere('u.equipe_id IS NULL');
        }

        $profils = [];
        foreach ($filtre->profilsChoisis() as $profil) {
            $role = FiltreUtilisateurs::role($profil);
            if (null === $role) {
                $profils[] = 'jsonb_array_length(CAST(u.roles AS jsonb)) = 0';
                continue;
            }
            $profils[] = \sprintf('CAST(u.roles AS jsonb) @> CAST(:role_%s AS jsonb)', $profil);
            $requete->setParameter('role_'.$profil, json_encode([$role->value], \JSON_THROW_ON_ERROR));
        }
        if ([] !== $profils) {
            $requete->andWhere('('.implode(' OR ', $profils).')');
        }

        $total = (int) $this->getEntityManager()->getConnection()
            ->executeQuery(\sprintf('SELECT COUNT(*) FROM (%s) resultats', $requete->getSQL()), $requete->getParameters(), $requete->getParameterTypes())
            ->fetchOne();

        $ids = array_map('intval', $requete
            ->orderBy('u.cree_le', 'DESC')
            ->addOrderBy('u.id', 'DESC')
            ->setFirstResult(($filtre->page - 1) * $parPage)
            ->setMaxResults($parPage)
            ->executeQuery()
            ->fetchFirstColumn());

        if ([] === $ids) {
            return ['utilisateurs' => [], 'total' => $total];
        }

        $utilisateurs = $this->createQueryBuilder('u')
            ->leftJoin('u.equipe', 'e')
            ->addSelect('e')
            ->where('u.id IN (:ids)')
            ->setParameter('ids', $ids, ArrayParameterType::INTEGER)
            ->getQuery()
            ->getResult();

        $positions = array_flip($ids);
        usort($utilisateurs, static fn (Utilisateur $a, Utilisateur $b) => $positions[$a->getId()] <=> $positions[$b->getId()]);

        return ['utilisateurs' => $utilisateurs, 'total' => $total];
    }

    private function requeteAdmin(string $texte): QueryBuilder
    {
        $requete = $this->getEntityManager()->getConnection()->createQueryBuilder()
            ->from($this->getClassMetadata()->getTableName(), 'u');

        if ('' !== $texte) {
            $requete->andWhere("(LOWER(u.pseudo) LIKE :motif OR LOWER(u.email) LIKE :motif OR LOWER(u.prenom || ' ' || u.nom) LIKE :motif OR LOWER(u.nom || ' ' || u.prenom) LIKE :motif)")
                ->setParameter('motif', '%'.addcslashes(mb_strtolower($texte), '%_\\').'%');
        }

        return $requete;
    }

    public function listerOrganisation(): array
    {
        $ids = $this->getEntityManager()->getConnection()->fetchFirstColumn(
            \sprintf('SELECT id FROM %s WHERE jsonb_array_length(CAST(roles AS jsonb)) > 0', $this->getClassMetadata()->getTableName()),
        );

        return [] === $ids ? [] : $this->findBy(['id' => array_map('intval', $ids)]);
    }

    public function rechercherInvitables(string $recherche, Equipe $equipe, int $nombre, int $decalage = 0): array
    {
        $motif = addcslashes(mb_strtolower(trim($recherche)), '%_\\').'%';
        $encadrants = $this->getEntityManager()->getConnection()->fetchFirstColumn(
            \sprintf('SELECT id FROM %s WHERE jsonb_array_length(CAST(roles AS jsonb)) > 0', $this->getClassMetadata()->getTableName()),
        );

        $requete = $this->createQueryBuilder('u')
            ->where('LOWER(u.pseudo) LIKE :motif')
            ->andWhere('u.equipe IS NULL')
            ->andWhere('u.estVerifie = true')
            ->andWhere(\sprintf('NOT EXISTS (SELECT i.id FROM %s i WHERE i.invite = u AND i.equipe = :equipe)', InvitationEquipe::class))
            ->andWhere(\sprintf('NOT EXISTS (SELECT d.id FROM %s d WHERE d.demandeur = u AND d.equipe = :equipe)', DemandeEquipe::class))
            ->setParameter('motif', $motif)
            ->setParameter('equipe', $equipe);

        if ([] !== $encadrants) {
            $requete->andWhere('u.id NOT IN (:encadrants)')->setParameter('encadrants', array_map('intval', $encadrants));
        }

        return $requete
            ->orderBy('u.pseudo')
            ->setFirstResult($decalage)
            ->setMaxResults($nombre)
            ->getQuery()
            ->getResult();
    }

    public function trouverNonConfirmesCreesAvant(\DateTimeImmutable $limite, int $nombre): array
    {
        return $this->createQueryBuilder('u')
            ->where('u.estVerifie = false')
            ->andWhere('u.creeLe < :limite')
            ->setParameter('limite', $limite)
            ->orderBy('u.creeLe')
            ->setMaxResults($nombre)
            ->getQuery()
            ->getResult();
    }

    public function trouverInactifsAAvertir(\DateTimeImmutable $limiteActivite, int $nombre): array
    {
        return $this->createQueryBuilder('u')
            ->where('u.estVerifie = true')
            ->andWhere('u.derniereActiviteLe < :limiteActivite')
            ->andWhere('u.avertiInactiviteLe IS NULL')
            ->setParameter('limiteActivite', $limiteActivite)
            ->orderBy('u.derniereActiviteLe')
            ->setMaxResults($nombre)
            ->getQuery()
            ->getResult();
    }

    public function trouverInactifsASupprimer(\DateTimeImmutable $limiteActivite, \DateTimeImmutable $limiteAvertissement, int $nombre): array
    {
        return $this->createQueryBuilder('u')
            ->where('u.estVerifie = true')
            ->andWhere('u.derniereActiviteLe < :limiteActivite')
            ->andWhere('u.avertiInactiviteLe < :limiteAvertissement')
            ->setParameter('limiteActivite', $limiteActivite)
            ->setParameter('limiteAvertissement', $limiteAvertissement)
            ->orderBy('u.derniereActiviteLe')
            ->setMaxResults($nombre)
            ->getQuery()
            ->getResult();
    }

    public function marquerAverti(Utilisateur $utilisateur): bool
    {
        return 1 === $this->createQueryBuilder('u')
            ->update()
            ->set('u.avertiInactiviteLe', ':maintenant')
            ->where('u.id = :id')
            ->andWhere('u.avertiInactiviteLe IS NULL')
            ->setParameter('maintenant', new \DateTimeImmutable(), 'datetime_immutable')
            ->setParameter('id', $utilisateur->getId())
            ->getQuery()
            ->execute();
    }

    public function annulerAvertissement(Utilisateur $utilisateur): void
    {
        $this->createQueryBuilder('u')
            ->update()
            ->set('u.avertiInactiviteLe', 'NULL')
            ->where('u.id = :id')
            ->setParameter('id', $utilisateur->getId())
            ->getQuery()
            ->execute();
    }

    private function filtrerDepuis(?\DateTimeImmutable $depuis): array
    {
        if (null === $depuis) {
            return ['TRUE', []];
        }

        return ['cree_le >= :depuis', ['depuis' => $depuis->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s')]];
    }
}
