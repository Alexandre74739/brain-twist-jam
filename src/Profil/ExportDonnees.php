<?php

namespace App\Profil;

use App\Entity\Utilisateur;
use App\Repository\PhotoProfilRepository;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Environment;

final readonly class ExportDonnees
{
    public function __construct(
        private Environment $twig,
        private PhotoProfilRepository $photos,
        #[Autowire('%kernel.project_dir%/assets/images/logo/BrainTwist_horizontal.png')]
        private string $cheminLogo,
    ) {}

    public function genererPdf(Utilisateur $utilisateur): string
    {
        $photo = $this->photos->trouverPour($utilisateur);

        $html = $this->twig->render('parametres/rgpd/export.pdf.twig', [
            'utilisateur' => $utilisateur,
            'exporte_le' => new \DateTimeImmutable(),
            'logo' => $this->enDataUri((string) file_get_contents($this->cheminLogo), 'image/png'),
            'photo' => null === $photo ? null : $this->enDataUri($photo->getContenu(), $photo->getTypeMime()),
        ]);

        $options = (new Options())
            ->setDefaultFont('DejaVu Sans')
            ->setIsRemoteEnabled(false)
            ->setTempDir(sys_get_temp_dir())
            ->setFontCache(sys_get_temp_dir());

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function genererJson(Utilisateur $utilisateur): string
    {
        $photo = $this->photos->trouverPour($utilisateur);

        return json_encode([
            'exporte_le' => (new \DateTimeImmutable())->format(\DATE_ATOM),
            'identite' => [
                'prenom' => $utilisateur->getPrenom(),
                'nom' => $utilisateur->getNom(),
                'pseudo' => $utilisateur->getPseudo(),
                'date_naissance' => $utilisateur->getDateNaissance()?->format('Y-m-d'),
                'ville' => $utilisateur->getVille(),
            ],
            'compte' => [
                'email' => $utilisateur->getEmail(),
                'email_confirme' => $utilisateur->estVerifie(),
                'cree_le' => $utilisateur->getCreeLe()->format(\DATE_ATOM),
                'derniere_connexion_le' => $utilisateur->getDerniereActiviteLe()->format(\DATE_ATOM),
                'mot_de_passe_defini' => null !== $utilisateur->getPassword(),
                'google_id' => $utilisateur->getGoogleId(),
                'photo_google' => $utilisateur->getAvatarUrl(),
            ],
            'photo_profil' => null === $photo ? null : [
                'ajoutee_le' => $utilisateur->getPhotoModifieeLe()?->format(\DATE_ATOM),
                'type' => $photo->getTypeMime(),
                'contenu_base64' => base64_encode($photo->getContenu()),
            ],
        ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR);
    }

    private function enDataUri(string $contenu, string $typeMime): string
    {
        return \sprintf('data:%s;base64,%s', $typeMime, base64_encode($contenu));
    }
}
