<?php

namespace App\Jam;

use App\Entity\Edition;
use App\Entity\Equipe;
use App\Entity\EquipeEdition;
use App\Repository\EquipeEditionRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class Palmares
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private EquipeEditionRepository $equipesEdition,
        private ArchivageJam $archivage,
    ) {
    }

    /**
     * @return list<EquipeEdition>
     */
    public function laureats(Edition $edition): array
    {
        return $this->trier($this->equipesEdition->listerLaureats($edition));
    }

    /**
     * @return list<array{edition: Edition, laureats: list<EquipeEdition>}>
     */
    public function editionsPassees(?Edition $enCours): array
    {
        $parAnnee = [];

        foreach ($this->equipesEdition->listerLaureats(exclue: $enCours) as $laureat) {
            $annee = $laureat->getEdition()->getAnnee();
            $parAnnee[$annee]['edition'] = $laureat->getEdition();
            $parAnnee[$annee]['laureats'][] = $laureat;
        }

        return array_values(array_map(
            fn (array $annee) => ['edition' => $annee['edition'], 'laureats' => $this->trier($annee['laureats'])],
            $parAnnee,
        ));
    }

    public function recompenser(Edition $edition, Equipe $equipe, Recompense $recompense): void
    {
        if ($equipe->getMembres()->isEmpty()) {
            throw new RecompenseImpossible(\sprintf('%s n\'a plus aucun membre : elle ne peut pas être récompensée.', $equipe->getNom()));
        }

        foreach ($this->equipesEdition->listerLaureats($edition) as $laureat) {
            if ($laureat->getRecompense() === $recompense && $laureat->getNom() !== $equipe->getNom()) {
                throw new RecompenseImpossible(\sprintf('« %s » revient déjà à %s. Retire-la d\'abord.', $recompense->libelle(), $laureat->getNom()));
            }
        }

        $this->archivage->archiverEquipe($edition, $equipe)->recompenser(array_filter([$recompense->badge()]), $recompense->classement());
        $this->entityManager->flush();
    }

    public function retirer(EquipeEdition $laureat): void
    {
        $laureat->recompenser([], null);
        $this->entityManager->flush();
    }

    /**
     * @param list<EquipeEdition> $laureats
     *
     * @return list<EquipeEdition>
     */
    private function trier(array $laureats): array
    {
        $ordre = Recompense::cases();
        usort($laureats, static fn (EquipeEdition $a, EquipeEdition $b) => array_search($a->getRecompense(), $ordre, true) <=> array_search($b->getRecompense(), $ordre, true));

        return $laureats;
    }
}
