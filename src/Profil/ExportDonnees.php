<?php

namespace App\Profil;

use App\Entity\Utilisateur;
use App\Jam\HistoriqueJams;
use App\Repository\DemandeEquipeRepository;
use App\Repository\InvitationEquipeRepository;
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
        private HistoriqueJams $historique,
        private DemandeEquipeRepository $demandes,
        private InvitationEquipeRepository $invitations,
        #[Autowire('%kernel.project_dir%/assets/images/logo/BrainTwist_horizontal.png')]
        private string $cheminLogo,
    ) {}

    public function genererPdf(Utilisateur $utilisateur, bool $parAdmin = false): string
    {
        $photo = $this->photos->trouverPour($utilisateur);

        $html = $this->twig->render('parametres/rgpd/export.pdf.twig', [
            'utilisateur' => $utilisateur,
            'exporte_le' => new \DateTimeImmutable(),
            'logo' => $this->enDataUri((string) file_get_contents($this->cheminLogo), 'image/png'),
            'photo' => null === $photo ? null : $this->enDataUri($photo->getContenu(), $photo->getTypeMime()),
            'historique' => $this->historique->de($utilisateur),
            'par_admin' => $parAdmin,
            'demandes' => $this->demandes->envoyeesPar($utilisateur),
            'invitations' => $this->invitations->recuesPar($utilisateur),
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

    private function enDataUri(string $contenu, string $typeMime): string
    {
        return \sprintf('data:%s;base64,%s', $typeMime, base64_encode($contenu));
    }
}
