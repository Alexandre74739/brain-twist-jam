<?php

namespace App\Profil;

use App\Entity\Utilisateur;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

final readonly class SuppressionCompte
{
    public function __construct(
        private VerifyEmailHelperInterface $verifyEmailHelper,
        private MailerInterface $mailer,
    ) {}

    public function envoyerLien(Utilisateur $utilisateur): void
    {
        $signature = $this->verifyEmailHelper->generateSignature(
            'app_suppression_compte_confirmer',
            (string) $utilisateur->getId(),
            (string) $utilisateur->getEmail(),
            ['id' => $utilisateur->getId()],
        );

        $email = (new TemplatedEmail())
            ->to(new Address((string) $utilisateur->getEmail(), $utilisateur->getPrenom().' '.$utilisateur->getNom()))
            ->subject('Confirme la suppression de ton compte Brain Twist Jam')
            ->htmlTemplate('emails/suppression.html.twig')
            ->textTemplate('emails/suppression.txt.twig')
            ->context([
                'prenom' => $utilisateur->getPrenom(),
                'lien' => $signature->getSignedUrl(),
            ]);

        $this->mailer->send($email);
    }

    public function verifierLien(Request $request, Utilisateur $utilisateur): void
    {
        $this->verifyEmailHelper->validateEmailConfirmationFromRequest(
            $request,
            (string) $utilisateur->getId(),
            (string) $utilisateur->getEmail(),
        );
    }
}
