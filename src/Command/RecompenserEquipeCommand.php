<?php

namespace App\Command;

use App\Jam\ArchivageJam;
use App\Jam\Badge;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:jam:recompenser', description: 'Attribue les badges et le classement d\'une équipe archivée')]
final readonly class RecompenserEquipeCommand
{
    public function __construct(private ArchivageJam $archivage) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Année de l\'édition')] int $annee,
        #[Argument(description: 'Nom de l\'équipe')] string $equipe,
        #[Option(description: 'Badge : game-design, direction-artistique, campagne-lancement, prise-de-risque, coup-de-coeur')] array $badge = [],
        #[Option(description: 'Place sur le podium')] ?int $classement = null,
    ): int {
        try {
            $badges = array_map(Badge::depuisCode(...), $badge);
        } catch (\InvalidArgumentException $exception) {
            $io->error($exception->getMessage());

            return 1;
        }

        if (null !== $classement && $classement < 1) {
            $io->error('Le classement doit être un entier positif.');

            return 1;
        }

        if (!$this->archivage->recompenser($annee, $equipe, $badges, $classement)) {
            $io->error(\sprintf('Aucune équipe « %s » archivée pour l\'édition %d.', $equipe, $annee));

            return 1;
        }

        $io->success(\sprintf('Récompenses de « %s » enregistrées.', $equipe));

        return 0;
    }
}
