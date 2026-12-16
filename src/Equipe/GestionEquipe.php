<?php

namespace App\Equipe;

use App\Entity\DemandeEquipe;
use App\Entity\Equipe;
use App\Entity\InvitationEquipe;
use App\Entity\Utilisateur;
use App\Jeu\ActualisationJeux;
use App\Repository\DemandeEquipeRepository;
use App\Repository\EquipeRepository;
use App\Repository\InvitationEquipeRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class GestionEquipe
{
    private const string ORGANISATION = 'Tu fais partie de l\'organisation de la jam : tu ne peux pas faire partie d\'une équipe.';
    private const array ZONES_COMPOSITION = [ZoneEquipe::Entete, ZoneEquipe::Membres, ZoneEquipe::Quitter, ZoneEquipe::Inviter];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private EquipeRepository $equipes,
        private InvitationEquipeRepository $invitations,
        private DemandeEquipeRepository $demandes,
        private MailerInterface $mailer,
        private UrlGeneratorInterface $urlGenerator,
        private ActualisationEquipe $actualisation,
        private ActualisationJeux $jeux,
    ) {}

    public function creer(Utilisateur $fondateur, Equipe $equipe): void
    {
        if (!$fondateur->estParticipant()) {
            throw new ActionEquipeImpossible(self::ORGANISATION);
        }
        if (null !== $fondateur->getEquipe()) {
            throw new ActionEquipeImpossible('Tu fais déjà partie d\'une équipe.');
        }

        $this->jeux->siNecessaire($equipe);

        $this->entityManager->wrapInTransaction(function () use ($fondateur, $equipe): void {
            $this->entityManager->persist($equipe);
            $fondateur->rejoindre($equipe);
            $equipe->nommerChef($fondateur);
            $this->retirerSollicitations($fondateur);
            $this->entityManager->flush();
        });
    }

    public function enregistrer(Equipe $equipe): void
    {
        $this->jeux->siNecessaire($equipe);
        $this->entityManager->flush();
        $this->actualisation->signaler($equipe, ZoneEquipe::Entete, ZoneEquipe::Informations, ZoneEquipe::Quitter, ZoneEquipe::Inviter);
    }

    public function annulerModifications(Equipe $equipe): void
    {
        $this->entityManager->refresh($equipe);
    }

    public function inviter(Equipe $equipe, Utilisateur $invitePar, Utilisateur $invite): void
    {
        if (!$invite->estParticipant()) {
            throw new ActionEquipeImpossible(\sprintf('%s fait partie de l\'organisation et ne peut pas rejoindre d\'équipe.', $invite->getPseudo()));
        }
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
        if (null !== $this->demandes->trouver($equipe, $invite)) {
            throw new ActionEquipeImpossible(\sprintf('%s a déjà demandé à rejoindre ton équipe : accepte sa demande.', $invite->getPseudo()));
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
        $equipe = $invitation->getEquipe();
        $this->integrer($invitation->getInvite(), $equipe, 'Tu fais déjà partie d\'une équipe. Quitte-la avant d\'en rejoindre une autre.');

        return $equipe;
    }

    public function demander(Equipe $equipe, Utilisateur $demandeur, ?string $message): void
    {
        if (!$equipe->isRecrute()) {
            throw new ActionEquipeImpossible(\sprintf('L\'équipe %s ne recrute pas pour le moment.', $equipe->getNom()));
        }
        if ($equipe->estComplete()) {
            throw new ActionEquipeImpossible(\sprintf('L\'équipe %s est déjà complète.', $equipe->getNom()));
        }
        if (!$demandeur->estParticipant()) {
            throw new ActionEquipeImpossible(self::ORGANISATION);
        }
        if (!$demandeur->estVerifie()) {
            throw new ActionEquipeImpossible('Confirme ton adresse e-mail avant de demander à rejoindre une équipe.');
        }
        if ($this->invitations->existe($equipe, $demandeur)) {
            throw new ActionEquipeImpossible(\sprintf('L\'équipe %s t\'a déjà invité : accepte son invitation depuis Mon équipe.', $equipe->getNom()));
        }

        $connexion = $this->entityManager->getConnection();
        $connexion->beginTransaction();

        try {
            $this->entityManager->refresh($demandeur, LockMode::PESSIMISTIC_WRITE);
            if (null !== $demandeur->getEquipe()) {
                throw new ActionEquipeImpossible('Tu fais déjà partie d\'une équipe. Quitte-la avant d\'en rejoindre une autre.');
            }
            if (null !== $this->demandes->trouver($equipe, $demandeur)) {
                throw new ActionEquipeImpossible(\sprintf('Tu as déjà demandé à rejoindre l\'équipe %s.', $equipe->getNom()));
            }
            if ($this->demandes->compterEnvoyeesPar($demandeur) >= DemandeEquipe::EN_COURS_MAX) {
                throw new ActionEquipeImpossible(\sprintf('Tu as déjà %d demandes en cours. Annule-en une pour en envoyer une nouvelle.', DemandeEquipe::EN_COURS_MAX));
            }

            $this->entityManager->persist(new DemandeEquipe($equipe, $demandeur, $message));
            $this->entityManager->flush();
            $connexion->commit();
        } catch (UniqueConstraintViolationException) {
            $connexion->rollBack();

            throw new ActionEquipeImpossible(\sprintf('Tu as déjà demandé à rejoindre l\'équipe %s.', $equipe->getNom()));
        } catch (\Throwable $erreur) {
            if ($connexion->isTransactionActive()) {
                $connexion->rollBack();
            }

            throw $erreur;
        }

        $this->actualisation->signaler($equipe, ZoneEquipe::Inviter);
        $this->prevenirDemande($equipe, $demandeur);
    }

    public function retirerDemande(DemandeEquipe $demande): void
    {
        $this->entityManager->remove($demande);
        $this->entityManager->flush();
        $this->actualisation->signaler($demande->getEquipe(), ZoneEquipe::Inviter);
    }

    public function accepterDemande(DemandeEquipe $demande): Utilisateur
    {
        $demandeur = $demande->getDemandeur();
        $equipe = $demande->getEquipe();
        $this->integrer($demandeur, $equipe, \sprintf('%s a déjà rejoint une autre équipe.', $demandeur->getPseudo()));
        $this->prevenirAcceptation($equipe, $demandeur);

        return $demandeur;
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

    public function affecter(Utilisateur $membre, ?Equipe $cible): void
    {
        $ancienne = $membre->getEquipe();
        if ($ancienne?->getId() === $cible?->getId()) {
            return;
        }

        if (null !== $ancienne) {
            $this->actualisation->signaler($ancienne, ...self::ZONES_COMPOSITION);
        }

        $connexion = $this->entityManager->getConnection();
        $connexion->beginTransaction();

        try {
            if (null !== $cible) {
                if (!$membre->estParticipant()) {
                    throw new ActionEquipeImpossible(\sprintf('%s fait partie de l\'organisation et ne peut pas rejoindre d\'équipe.', $membre->getPseudo()));
                }
                $this->equipes->verrouiller($cible);
                if ($this->equipes->compterMembres($cible) >= Equipe::TAILLE_MAX) {
                    throw new ActionEquipeImpossible(\sprintf('L\'équipe %s est déjà complète.', $cible->getNom()));
                }
            }

            if (null !== $ancienne) {
                $this->equipes->verrouiller($ancienne);
                $successeur = $ancienne->estChef($membre) ? $ancienne->successeurDe($membre) : null;
                $membre->quitterEquipe();
                if (null !== $successeur) {
                    $ancienne->nommerChef($successeur);
                }
            }

            if (null !== $cible) {
                $membre->rejoindre($cible);
                $this->retirerSollicitations($membre);
            }

            $this->entityManager->flush();

            if (null !== $ancienne && 0 === $this->equipes->compterMembres($ancienne)) {
                $this->entityManager->remove($ancienne);
                $this->entityManager->flush();
            }

            $connexion->commit();
        } catch (\Throwable $erreur) {
            if ($connexion->isTransactionActive()) {
                $connexion->rollBack();
            }

            throw $erreur;
        }

        if (null !== $cible) {
            $this->actualisation->signaler($cible, ...self::ZONES_COMPOSITION);
        }
    }

    public function exclure(Utilisateur $utilisateur): ?string
    {
        $nomEquipe = $utilisateur->getEquipe()?->getNom();
        $this->affecter($utilisateur, null);
        $this->retirerSollicitations($utilisateur);
        $this->entityManager->flush();

        return $nomEquipe;
    }

    private function integrer(Utilisateur $nouveau, Equipe $equipe, string $dejaEquipe): void
    {
        $connexion = $this->entityManager->getConnection();
        $connexion->beginTransaction();

        try {
            $this->entityManager->refresh($nouveau, LockMode::PESSIMISTIC_WRITE);
            if (!$nouveau->estParticipant()) {
                throw new ActionEquipeImpossible(\sprintf('%s fait partie de l\'organisation et ne peut pas rejoindre d\'équipe.', $nouveau->getPseudo()));
            }
            if (null !== $nouveau->getEquipe()) {
                throw new ActionEquipeImpossible($dejaEquipe);
            }

            $this->equipes->verrouiller($equipe);
            if ($this->equipes->compterMembres($equipe) >= Equipe::TAILLE_MAX) {
                throw new ActionEquipeImpossible(\sprintf('L\'équipe %s est déjà complète.', $equipe->getNom()));
            }

            $nouveau->rejoindre($equipe);
            $this->retirerSollicitations($nouveau);
            $this->entityManager->flush();
            $connexion->commit();
            $this->actualisation->signaler($equipe, ...self::ZONES_COMPOSITION);
        } catch (\Throwable $erreur) {
            if ($connexion->isTransactionActive()) {
                $connexion->rollBack();
            }

            throw $erreur;
        }
    }

    private function retirerSollicitations(Utilisateur $utilisateur): void
    {
        foreach ($this->demandes->envoyeesPar($utilisateur) as $demande) {
            $this->actualisation->signaler($demande->getEquipe(), ZoneEquipe::Inviter);
        }

        $this->invitations->supprimerCellesDe($utilisateur);
        $this->demandes->supprimerCellesDe($utilisateur);
    }

    private function prevenirDemande(Equipe $equipe, Utilisateur $demandeur): void
    {
        $lien = $this->urlGenerator->generate('app_profil_equipe', referenceType: UrlGeneratorInterface::ABSOLUTE_URL).'#inviter';

        foreach ($equipe->getMembres() as $membre) {
            $this->envoyer((new TemplatedEmail())
                ->to(new Address((string) $membre->getEmail(), $membre->getPrenom().' '.$membre->getNom()))
                ->subject(\sprintf('%s veut rejoindre l\'équipe %s', $demandeur->getPseudo(), $equipe->getNom()))
                ->htmlTemplate('emails/demande_equipe.html.twig')
                ->textTemplate('emails/demande_equipe.txt.twig')
                ->context([
                    'prenom' => $membre->getPrenom(),
                    'equipe' => $equipe->getNom(),
                    'demandeur' => $demandeur->getPseudo(),
                    'lien' => $lien,
                ]));
        }
    }

    private function prevenirAcceptation(Equipe $equipe, Utilisateur $demandeur): void
    {
        $this->envoyer((new TemplatedEmail())
            ->to(new Address((string) $demandeur->getEmail(), $demandeur->getPrenom().' '.$demandeur->getNom()))
            ->subject(\sprintf('Bienvenue dans l\'équipe %s', $equipe->getNom()))
            ->htmlTemplate('emails/demande_acceptee.html.twig')
            ->textTemplate('emails/demande_acceptee.txt.twig')
            ->context([
                'prenom' => $demandeur->getPrenom(),
                'equipe' => $equipe->getNom(),
                'lien' => $this->urlGenerator->generate('app_profil_equipe', referenceType: UrlGeneratorInterface::ABSOLUTE_URL),
            ]));
    }

    private function envoyer(TemplatedEmail $email): void
    {
        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface) {
        }
    }

    private function prevenir(Equipe $equipe, Utilisateur $invitePar, Utilisateur $invite): void
    {
        $this->envoyer((new TemplatedEmail())
            ->to(new Address((string) $invite->getEmail(), $invite->getPrenom().' '.$invite->getNom()))
            ->subject(\sprintf('%s t\'invite dans l\'équipe %s', $invitePar->getPseudo(), $equipe->getNom()))
            ->htmlTemplate('emails/invitation_equipe.html.twig')
            ->textTemplate('emails/invitation_equipe.txt.twig')
            ->context([
                'prenom' => $invite->getPrenom(),
                'equipe' => $equipe->getNom(),
                'invite_par' => $invitePar->getPseudo(),
                'lien' => $this->urlGenerator->generate('app_profil_equipe', referenceType: UrlGeneratorInterface::ABSOLUTE_URL),
            ]));
    }
}
