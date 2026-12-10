<?php

namespace App\Equipe;

use App\Entity\Equipe;
use App\Entity\InvitationEquipe;
use App\Entity\Utilisateur;
use App\Repository\EquipeRepository;
use App\Repository\InvitationEquipeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class GestionEquipe
{
    private const array ZONES_COMPOSITION = [ZoneEquipe::Entete, ZoneEquipe::Membres, ZoneEquipe::Quitter, ZoneEquipe::Inviter];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private EquipeRepository $equipes,
        private InvitationEquipeRepository $invitations,
        private MailerInterface $mailer,
        private UrlGeneratorInterface $urlGenerator,
        private ActualisationEquipe $actualisation,
    ) {}

    public function creer(Utilisateur $fondateur, Equipe $equipe): void
    {
        if (null !== $fondateur->getEquipe()) {
            throw new ActionEquipeImpossible('Tu fais déjà partie d\'une équipe.');
        }

        $this->entityManager->wrapInTransaction(function () use ($fondateur, $equipe): void {
            $this->entityManager->persist($equipe);
            $fondateur->rejoindre($equipe);
            $equipe->nommerChef($fondateur);
            $this->invitations->supprimerCellesDe($fondateur);
            $this->entityManager->flush();
        });
    }

    public function enregistrer(Equipe $equipe): void
    {
        $this->entityManager->flush();
        $this->actualisation->signaler($equipe, ZoneEquipe::Entete, ZoneEquipe::Informations, ZoneEquipe::Quitter);
    }

    public function annulerModifications(Equipe $equipe): void
    {
        $this->entityManager->refresh($equipe);
    }

    public function inviter(Equipe $equipe, Utilisateur $invitePar, Utilisateur $invite): void
    {
        if (null !== $invite->getEquipe()) {
            throw new ActionEquipeImpossible(\sprintf('%s fait déjà partie d\'une équipe.', $invite->getPseudo()));
        }
        if (!$invite->estVerifie()) {
            throw new ActionEquipeImpossible(\sprintf('%s n\'a pas encore confirmé son compte.', $invite->getPseudo()));
        }
        if ($equipe->estComplete()) {
            throw new ActionEquipeImpossible(\sprintf('Ton équipe est complète : %d membres maximum.', Equipe::TAILLE_MAX));
        }
        if ($this->invitations->existe($equipe, $invite)) {
            throw new ActionEquipeImpossible(\sprintf('%s a déjà reçu une invitation de ton équipe.', $invite->getPseudo()));
        }

        $this->entityManager->persist(new InvitationEquipe($equipe, $invite, $invitePar));
        $this->entityManager->flush();
        $this->actualisation->signaler($equipe, ZoneEquipe::Inviter);

        $this->prevenir($equipe, $invitePar, $invite);
    }

    public function annuler(InvitationEquipe $invitation): void
    {
        $this->entityManager->remove($invitation);
        $this->entityManager->flush();
        $this->actualisation->signaler($invitation->getEquipe(), ZoneEquipe::Inviter);
    }

    public function accepter(InvitationEquipe $invitation): Equipe
    {
        $invite = $invitation->getInvite();
        $equipe = $invitation->getEquipe();

        if (null !== $invite->getEquipe()) {
            throw new ActionEquipeImpossible('Tu fais déjà partie d\'une équipe. Quitte-la avant d\'en rejoindre une autre.');
        }

        $connexion = $this->entityManager->getConnection();
        $connexion->beginTransaction();

        try {
            $this->equipes->verrouiller($equipe);
            if ($this->equipes->compterMembres($equipe) >= Equipe::TAILLE_MAX) {
                throw new ActionEquipeImpossible(\sprintf('L\'équipe %s est déjà complète.', $equipe->getNom()));
            }

            $invite->rejoindre($equipe);
            $this->invitations->supprimerCellesDe($invite);
            $this->entityManager->flush();
            $connexion->commit();
            $this->actualisation->signaler($equipe, ...self::ZONES_COMPOSITION);
        } catch (\Throwable $erreur) {
            if ($connexion->isTransactionActive()) {
                $connexion->rollBack();
            }

            throw $erreur;
        }

        return $equipe;
    }

    public function nommerChef(Equipe $equipe, Utilisateur $nouveauChef): void
    {
        if ($nouveauChef->getEquipe()?->getId() !== $equipe->getId()) {
            throw new ActionEquipeImpossible(\sprintf('%s ne fait pas partie de l\'équipe.', $nouveauChef->getPseudo()));
        }

        $equipe->nommerChef($nouveauChef);
        $this->entityManager->flush();
        $this->actualisation->signaler($equipe, ZoneEquipe::Membres, ZoneEquipe::Quitter);
    }

    public function retirer(Utilisateur $membre): void
    {
        $equipe = $membre->getEquipe();
        if (null === $equipe) {
            return;
        }

        if ($equipe->estChef($membre) && $equipe->nombreMembres() > 1) {
            throw new ActionEquipeImpossible('Tu es chef de l\'équipe : nomme un autre chef avant de la quitter.');
        }

        $this->actualisation->signaler($equipe, ...self::ZONES_COMPOSITION);

        $this->entityManager->wrapInTransaction(function () use ($membre, $equipe): void {
            $this->equipes->verrouiller($equipe);
            $membre->quitterEquipe();
            $this->entityManager->flush();

            if (0 === $this->equipes->compterMembres($equipe)) {
                $this->entityManager->remove($equipe);
                $this->entityManager->flush();
            }
        });
    }

    private function prevenir(Equipe $equipe, Utilisateur $invitePar, Utilisateur $invite): void
    {
        $email = (new TemplatedEmail())
            ->to(new Address((string) $invite->getEmail(), $invite->getPrenom().' '.$invite->getNom()))
            ->subject(\sprintf('%s t\'invite dans l\'équipe %s', $invitePar->getPseudo(), $equipe->getNom()))
            ->htmlTemplate('emails/invitation_equipe.html.twig')
            ->textTemplate('emails/invitation_equipe.txt.twig')
            ->context([
                'prenom' => $invite->getPrenom(),
                'equipe' => $equipe->getNom(),
                'invite_par' => $invitePar->getPseudo(),
                'lien' => $this->urlGenerator->generate('app_profil_equipe', referenceType: UrlGeneratorInterface::ABSOLUTE_URL),
            ]);

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface) {
        }
    }
}
