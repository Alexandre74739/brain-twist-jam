<?php

namespace App\Command;

use App\Profil\ExportDonnees;
use App\Repository\UtilisateurRepository;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

#[AsCommand(name: 'app:exporter-donnees', description: 'Exporte en JSON les données d\'un participant qui en fait la demande')]
final readonly class ExporterDonneesCommand
{
    public function __construct(
        private UtilisateurRepository $utilisateurs,
        private ExportDonnees $exportDonnees,
        private Filesystem $filesystem,
        #[Autowire('%kernel.project_dir%/var/exports')]
        private string $dossier,
    ) {}

    public function __invoke(SymfonyStyle $io, #[Argument('Adresse e-mail du compte')] string $email): int
    {
        $utilisateur = $this->utilisateurs->trouverParEmail($email);

        if (null === $utilisateur) {
            $io->error(\sprintf('Aucun compte n\'utilise l\'adresse %s.', $email));

            return 1;
        }

        $fichier = \sprintf('%s/brain-twist-jam-donnees-%s.json', $this->dossier, $utilisateur->getPseudo());
        $this->filesystem->dumpFile($fichier, $this->exportDonnees->genererJson($utilisateur));

        $io->success(\sprintf('Données exportées dans %s. Envoie ce fichier en pièce jointe, puis supprime-le.', realpath($fichier)));

        return 0;
    }
}
