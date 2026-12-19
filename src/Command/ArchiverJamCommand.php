<?php

namespace App\Command;

use App\Jam\ArchivageJam;
use App\Jam\CalendrierJam;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:jam:archiver', description: 'Archive les équipes et leurs membres dans l\'historique de l\'édition')]
final readonly class ArchiverJamCommand
{
    public function __construct(
        private ArchivageJam $archivage,
        private CalendrierJam $calendrier,
    ) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Année de l\'édition, celle de l\'édition en cours par défaut')] ?int $annee = null,
        #[Option(description: 'Thème de l\'édition')] ?string $theme = null,
    ): int {
        $annee ??= $this->calendrier->edition()?->annee;

        if (null === $annee) {
            $io->error('Aucune édition en cours : précise l\'année avec --annee.');

            return Command::FAILURE;
        }

        $archivees = $this->archivage->archiver($annee, $theme);

        $io->success(\sprintf('%d équipe(s) archivée(s) pour l\'édition %d.', $archivees, $annee));

        return Command::SUCCESS;
    }
}
