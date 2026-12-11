<?php

namespace App\Command;

use App\Jam\ArchivageJam;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:jam:archiver', description: 'Archive les équipes et leurs membres dans l\'historique de l\'édition')]
final readonly class ArchiverJamCommand
{
    public function __construct(
        private ArchivageJam $archivage,
        #[Autowire('%app.date_lancement%')] private string $dateLancement,
    ) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Année de l\'édition, celle du lancement par défaut')] ?int $annee = null,
        #[Option(description: 'Thème de l\'édition')] ?string $theme = null,
    ): int {
        $annee ??= (int) (new \DateTimeImmutable($this->dateLancement))->format('Y');
        $archivees = $this->archivage->archiver($annee, $theme);

        $io->success(\sprintf('%d équipe(s) archivée(s) pour l\'édition %d.', $archivees, $annee));

        return 0;
    }
}
