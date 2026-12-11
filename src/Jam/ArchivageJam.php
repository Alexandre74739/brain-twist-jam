<?php

namespace App\Jam;

use App\Entity\Edition;
use App\Entity\EquipeEdition;
use App\Entity\Participation;
use App\Repository\EditionRepository;
use App\Repository\EquipeEditionRepository;
use App\Repository\EquipeRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class ArchivageJam
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private EquipeRepository $equipes,
        private EditionRepository $editions,
        private EquipeEditionRepository $equipesEdition,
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

            $equipeEdition = new EquipeEdition($edition, $equipe->getNom(), $equipe->getLienItch());
            $this->entityManager->persist($equipeEdition);

            foreach ($equipe->getMembres() as $membre) {
                $this->entityManager->persist(new Participation($membre, $equipeEdition, $membre === $equipe->getChef()));
            }

            ++$archivees;
        }

        $this->entityManager->flush();

        return $archivees;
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
}
