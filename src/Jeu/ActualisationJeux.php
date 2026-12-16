<?php

namespace App\Jeu;

use App\Entity\Equipe;
use App\Repository\EquipeRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class ActualisationJeux
{
    public const int PAR_PASSAGE = 50;

    public function __construct(
        private LectureItch $lecture,
        private EquipeRepository $equipes,
        private EntityManagerInterface $entityManager,
    ) {}

    public function siNecessaire(Equipe $equipe): void
    {
        if ($equipe->jeuAActualiser()) {
            $this->actualiser($equipe);
        }
    }

    public function actualiser(Equipe $equipe): EtatLecture
    {
        $lien = $equipe->getLienItch();
        if (null === $lien) {
            return EtatLecture::Introuvable;
        }

        return $this->appliquer($equipe, $this->lecture->lirePlusieurs([$lien]));
    }

    public function actualiserLesPlusAnciens(): array
    {
        $equipes = $this->equipes->listerJeuxAActualiser(self::PAR_PASSAGE);
        $jeux = $this->lecture->lirePlusieurs(array_map(static fn (Equipe $equipe) => (string) $equipe->getLienItch(), $equipes));

        $etats = array_map(fn (Equipe $equipe) => $this->appliquer($equipe, $jeux)->name, $equipes);
        $this->entityManager->flush();

        return ['equipes' => \count($equipes)] + array_count_values($etats);
    }

    private function appliquer(Equipe $equipe, array $jeux): EtatLecture
    {
        $lien = (string) $equipe->getLienItch();
        if (!\array_key_exists($lien, $jeux)) {
            return EtatLecture::Indisponible;
        }

        $equipe->actualiserJeu($jeux[$lien]);

        return null === $jeux[$lien] ? EtatLecture::Introuvable : EtatLecture::Trouve;
    }
}
