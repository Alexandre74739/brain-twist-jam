<?php

namespace App\Actu;

use App\Entity\Actu;
use App\Entity\Utilisateur;
use App\Repository\ActuRepository;
use App\Repository\UtilisateurRepository;
use App\Security\Role;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;

final readonly class RedactionActu
{
    private const int ADMINS_MAXIMUM = 50;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private UtilisateurRepository $utilisateurs,
        private MailerInterface $mailer,
        private UrlGeneratorInterface $urlGenerator,
        private ClockInterface $horloge,
        private ActuRepository $actus,
    ) {
    }

    public function rediger(Actu $actu, Utilisateur $auteur): void
    {
        $directe = $auteur->aLeRole(Role::Admin);

        if ($directe) {
            $actu->publier();
        }

        $this->nommer($actu);
        $this->entityManager->persist($actu);
        $this->entityManager->flush();

        if (!$directe) {
            $this->prevenirLesAdmins($actu, $auteur);
        }
    }

    public function enregistrer(Actu $actu): void
    {
        $this->nommer($actu);
        $this->entityManager->flush();
    }

    public function valider(Actu $actu): void
    {
        $actu->valider($this->horloge->now());
        $this->entityManager->flush();
    }

    private function nommer(Actu $actu): void
    {
        $base = (new AsciiSlugger('fr'))->slug((string) $actu->getTitre())->lower()->truncate(Actu::SLUG_LONGUEUR, cut: false)->trim('-')->toString() ?: 'actu';
        $slug = $base;

        for ($numero = 2; $this->actus->slugEstPris($slug, $actu); ++$numero) {
            $slug = $base.'-'.$numero;
        }

        $actu->setSlug($slug);
    }

    private function prevenirLesAdmins(Actu $actu, Utilisateur $auteur): void
    {
        $lien = $this->urlGenerator->generate('app_admin', ['actu' => $actu->getSlug()], UrlGeneratorInterface::ABSOLUTE_URL);

        foreach ($this->utilisateurs->listerParRoles([Role::Admin], self::ADMINS_MAXIMUM) as $admin) {
            try {
                $this->mailer->send((new TemplatedEmail())
                    ->to(new Address((string) $admin->getEmail(), $admin->getPrenom().' '.$admin->getNom()))
                    ->subject(\sprintf('Actu à valider : %s', $actu->getTitre()))
                    ->htmlTemplate('emails/actu_a_valider.html.twig')
                    ->textTemplate('emails/actu_a_valider.txt.twig')
                    ->context([
                        'prenom' => $admin->getPrenom(),
                        'auteur' => $auteur->getPseudo(),
                        'titre' => $actu->getTitre(),
                        'lien' => $lien,
                    ]));
            } catch (TransportExceptionInterface) {
            }
        }
    }
}
