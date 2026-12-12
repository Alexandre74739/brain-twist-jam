<?php

namespace App\Planning;

use App\Entity\EvenementPlanning;
use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use App\Security\Role;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class PropositionAnnonce
{
    private const int ADMINS_MAXIMUM = 50;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private UtilisateurRepository $utilisateurs,
        private MailerInterface $mailer,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function proposer(EvenementPlanning $annonce, Utilisateur $auteur): void
    {
        $annonce
            ->setType(TypeEvenement::Annonce)
            ->setValide(false)
            ->setProposePar($auteur);

        $this->entityManager->persist($annonce);
        $this->entityManager->flush();

        $lien = $this->urlGenerator->generate('app_admin_edition', ['annee' => $annonce->getEdition()->getAnnee()], UrlGeneratorInterface::ABSOLUTE_URL).'#a-valider';

        foreach ($this->utilisateurs->listerParRoles([Role::Admin], self::ADMINS_MAXIMUM) as $admin) {
            try {
                $this->mailer->send((new TemplatedEmail())
                    ->to(new Address((string) $admin->getEmail(), $admin->getPrenom().' '.$admin->getNom()))
                    ->subject(\sprintf('Annonce à valider : %s', $annonce->getTitre()))
                    ->htmlTemplate('emails/annonce_a_valider.html.twig')
                    ->textTemplate('emails/annonce_a_valider.txt.twig')
                    ->context([
                        'prenom' => $admin->getPrenom(),
                        'auteur' => $auteur->getPseudo(),
                        'titre' => $annonce->getTitre(),
                        'lien' => $lien,
                    ]));
            } catch (TransportExceptionInterface) {
            }
        }
    }
}
