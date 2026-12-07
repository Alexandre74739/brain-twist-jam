<?php

namespace App\Security;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

final readonly class ConfirmationEmail
{
    public function __construct(
        private VerifyEmailHelperInterface $verifyEmailHelper,
        private MailerInterface $mailer,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function envoyer(Utilisateur $utilisateur): void
    {
        $signature = $this->verifyEmailHelper->generateSignature(
            'app_verifier_email',
            (string) $utilisateur->getId(),
            (string) $utilisateur->getEmail(),
            ['id' => $utilisateur->getId()],
        );

        $email = (new TemplatedEmail())
            ->to(new Address((string) $utilisateur->getEmail(), $utilisateur->getPrenom().' '.$utilisateur->getNom()))
            ->subject('Confirme ton inscription à la Brain Twist Jam')
            ->htmlTemplate('emails/confirmation.html.twig')
            ->textTemplate('emails/confirmation.txt.twig')
            ->context([
                'prenom' => $utilisateur->getPrenom(),
                'lien' => $signature->getSignedUrl(),
            ]);

        $this->mailer->send($email);
    }

    public function confirmer(Request $request, Utilisateur $utilisateur): void
    {
        $this->verifyEmailHelper->validateEmailConfirmationFromRequest(
            $request,
            (string) $utilisateur->getId(),
            (string) $utilisateur->getEmail(),
        );

        $utilisateur->marquerVerifie();
        $this->entityManager->flush();
    }
}
