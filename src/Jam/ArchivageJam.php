<?php

namespace App\Jam;

use App\Entity\Edition;
use App\Entity\Equipe;
use App\Entity\EquipeEdition;
use App\Entity\Participation;
use App\Entity\RoleEdition;
use App\Repository\EditionRepository;
use App\Repository\EquipeEditionRepository;
use App\Repository\EquipeRepository;
use App\Repository\RoleEditionRepository;
use App\Repository\UtilisateurRepository;
use App\Security\Role;
use Doctrine\ORM\EntityManagerInterface;

final readonly class ArchivageJam
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private EquipeRepository $equipes,
        private EditionRepository $editions,
        private EquipeEditionRepository $equipesEdition,
        private UtilisateurRepository $utilisateurs,
        private RoleEditionRepository $rolesEdition,
    ) {}

    public function archiver(int $annee, ?string $theme): int
    {
        $edition = $this->editions->find($annee) ?? new Edition($annee);
        $edition->setTheme($theme ?? $edition->getTheme());
        $this->entityManager->persist($edition);

        $dejaArchivees = $this->equipesEdition->nomsArchives($edition);
        $archivees = 0;

        foreach ($this->equipes->findAll() as $equipe) {
            if ($equipe->getMembres()->isEmpty() || \in_array($equipe->getNom(), $dejaArchivees, true)) {
                continue;
            }

            $this->creer($edition, $equipe);
            ++$archivees;
        }

        $this->archiverRoles($edition);
        $this->entityManager->flush();

        return $archivees;
    }

    public function archiverEquipe(Edition $edition, Equipe $equipe): EquipeEdition
    {
        return $this->equipesEdition->trouverParNom($edition, $equipe->getNom()) ?? $this->creer($edition, $equipe);
    }

    public function recompenser(int $annee, string $nomEquipe, array $badges, ?int $classement): bool
    {
        $equipeEdition = $this->equipesEdition->findOneBy(['edition' => $annee, 'nom' => $nomEquipe]);

        if (null === $equipeEdition) {
            return false;
        }

        $equipeEdition->recompenser($badges, $classement);
        $this->entityManager->flush();

        return true;
    }

    private function creer(Edition $edition, Equipe $equipe): EquipeEdition
    {
        $equipeEdition = new EquipeEdition($edition, $equipe->getNom(), $equipe->getLienItch());
        $this->entityManager->persist($equipeEdition);

        foreach ($equipe->getMembres() as $membre) {
            $this->entityManager->persist(new Participation($membre, $equipeEdition, $membre === $equipe->getChef()));
        }

        return $equipeEdition;
    }

    private function archiverRoles(Edition $edition): void
    {
        $dejaArchives = $this->rolesEdition->dejaArchives($edition);

        foreach ($this->utilisateurs->listerOrganisation() as $utilisateur) {
            foreach (Role::cases() as $role) {
                if ($utilisateur->aLeRole($role) && !\in_array(RoleEditionRepository::cle($utilisateur, $role), $dejaArchives, true)) {
                    $this->entityManager->persist(new RoleEdition($utilisateur, $edition, $role));
                }
            }
        }
    }
}
