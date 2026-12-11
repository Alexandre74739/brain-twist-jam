<?php

namespace App\Security;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

final readonly class ReinitialisationMotDePasse
{
    public function __construct(
        private ResetPasswordHelperInterface $resetPasswordHelper,
        private UtilisateurRepository $utilisateurRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private EntityManagerInterface $entityManager,
        private MailerInterface $mailer,
    ) {
    }

    public function demander(string $email): void
    {
        $utilisateur = $this->utilisateurRepository->trouverParEmail($email);

        if (null === $utilisateur) {
            return;
        }

        try {
            $jeton = $this->resetPasswordHelper->generateResetToken($utilisateur);
        } catch (ResetPasswordExceptionInterface) {
            return;
        }

        $this->mailer->send((new TemplatedEmail())
            ->to(new Address((string) $utilisateur->getEmail(), $utilisateur->getPrenom().' '.$utilisateur->getNom()))
            ->subject('Choisis un nouveau mot de passe pour la Brain Twist Jam')
            ->htmlTemplate('emails/reinitialisation.html.twig')
            ->textTemplate('emails/reinitialisation.txt.twig')
            ->context([
                'prenom' => $utilisateur->getPrenom(),
                'jeton' => $jeton->getToken(),
            ]));
    }

    public function utilisateurPourJeton(string $jeton): Utilisateur
    {
        $utilisateur = $this->resetPasswordHelper->validateTokenAndFetchUser($jeton);
        \assert($utilisateur instanceof Utilisateur);

        return $utilisateur;
    }

    public function reinitialiser(string $jeton, Utilisateur $utilisateur, string $motDePasse): void
    {
        $this->resetPasswordHelper->removeResetRequest($jeton);

        $utilisateur->setPassword($this->passwordHasher->hashPassword($utilisateur, $motDePasse));
        $utilisateur->marquerVerifie();
        $utilisateur->confirmerChangementMotDePasse();
        $this->entityManager->flush();
    }
}
