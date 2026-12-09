<?php

namespace App\Command;

use App\Profil\PurgeComptes;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:purger-comptes', description: 'Supprime les comptes non confirmés ou inactifs et avertit ceux qui vont l\'être')]
final readonly class PurgerComptesCommand
{
    public function __construct(
        private PurgeComptes $purgeComptes,
    ) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $rapport = $this->purgeComptes->purger();

        $io->success(\sprintf(
            '%d compte(s) non confirmé(s) supprimé(s), %d compte(s) inactif(s) supprimé(s), %d compte(s) inactif(s) averti(s).',
            $rapport->nonConfirmesSupprimes,
            $rapport->inactifsSupprimes,
            $rapport->inactifsAvertis,
        ));

        return 0;
    }
}
