<?php

namespace App\Admin;

use App\Entity\Utilisateur;
use App\Profil\GestionCompte;
use App\Profil\MotifSuppression;
use App\Security\Role;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

final readonly class SuppressionCompteAdmin
{
    public function __construct(
        private GestionCompte $gestionCompte,
        private MailerInterface $mailer,
    ) {}

    public static function estPossible(Utilisateur $utilisateur): bool
    {
        return !$utilisateur->aLeRole(Role::Admin);
    }

    public function supprimer(Utilisateur $utilisateur): bool
    {
        if (!self::estPossible($utilisateur)) {
            throw new \LogicException('Le compte d\'un admin ne peut pas être supprimé depuis l\'administration.');
        }

        $email = (new TemplatedEmail())
            ->to(new Address((string) $utilisateur->getEmail(), $utilisateur->getPrenom().' '.$utilisateur->getNom()))
            ->subject('Ton compte Brain Twist Jam a été supprimé')
            ->htmlTemplate('emails/suppression_admin.html.twig')
            ->textTemplate('emails/suppression_admin.txt.twig')
            ->context(['prenom' => $utilisateur->getPrenom()]);

        $this->gestionCompte->supprimer($utilisateur, MotifSuppression::Admin);

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface) {
            return false;
        }

        return true;
    }
}
