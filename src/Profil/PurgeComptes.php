<?php

namespace App\Profil;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class PurgeComptes
{
    public const string INACTIVITE = '2 years';
    public const string PREAVIS = '30 days';
    public const string NON_CONFIRME = '7 days';
    private const int PAR_PASSAGE = 25;

    public function __construct(
        private UtilisateurRepository $utilisateurs,
        private GestionCompte $gestionCompte,
        private MailerInterface $mailer,
        private UrlGeneratorInterface $urlGenerator,
    ) {}

    public function purger(): RapportPurge
    {
        $maintenant = new \DateTimeImmutable();

        $nonConfirmes = $this->supprimerTous(
            $this->utilisateurs->trouverNonConfirmesCreesAvant($maintenant->modify('-'.self::NON_CONFIRME), self::PAR_PASSAGE),
            MotifSuppression::NonConfirme,
        );

        $inactifs = $this->supprimerTous(
            $this->utilisateurs->trouverInactifsASupprimer(
                $maintenant->modify('-'.self::INACTIVITE),
                $maintenant->modify('-'.self::PREAVIS),
                self::PAR_PASSAGE,
            ),
            MotifSuppression::Inactivite,
        );

        $avertis = 0;
        $limiteAvertissement = $maintenant->modify('-'.self::INACTIVITE)->modify('+'.self::PREAVIS);
        foreach ($this->utilisateurs->trouverInactifsAAvertir($limiteAvertissement, self::PAR_PASSAGE) as $utilisateur) {
            if (!$this->utilisateurs->marquerAverti($utilisateur)) {
                continue;
            }

            try {
                $this->avertir($utilisateur, $maintenant->modify('+'.self::PREAVIS));
                ++$avertis;
            } catch (TransportExceptionInterface) {
                $this->utilisateurs->annulerAvertissement($utilisateur);
            }
        }

        return new RapportPurge($nonConfirmes, $inactifs, $avertis);
    }

    private function supprimerTous(array $utilisateurs, MotifSuppression $motif): int
    {
        foreach ($utilisateurs as $utilisateur) {
            $this->gestionCompte->supprimer($utilisateur, $motif);
        }

        return \count($utilisateurs);
    }

    private function avertir(Utilisateur $utilisateur, \DateTimeImmutable $suppressionLe): void
    {
        $email = (new TemplatedEmail())
            ->to(new Address((string) $utilisateur->getEmail(), $utilisateur->getPrenom().' '.$utilisateur->getNom()))
            ->subject('Ton compte Brain Twist Jam sera bientôt supprimé')
            ->htmlTemplate('emails/inactivite.html.twig')
            ->textTemplate('emails/inactivite.txt.twig')
            ->context([
                'prenom' => $utilisateur->getPrenom(),
                'suppression_le' => $suppressionLe,
                'lien' => $this->urlGenerator->generate('app_login', referenceType: UrlGeneratorInterface::ABSOLUTE_URL),
            ]);

        $this->mailer->send($email);
    }
}
