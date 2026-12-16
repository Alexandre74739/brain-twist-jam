<?php

namespace App\Controller;

use App\Entity\DemandeEquipe;
use App\Entity\Equipe;
use App\Entity\InvitationEquipe;
use App\Entity\Utilisateur;
use App\Equipe\ActionEquipeImpossible;
use App\Equipe\FiltreEquipes;
use App\Equipe\GestionEquipe;
use App\Equipe\Specialite;
use App\Form\DemandeEquipeType;
use App\Repository\DemandeEquipeRepository;
use App\Repository\EquipeRepository;
use App\Repository\InvitationEquipeRepository;
use App\Security\Role;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/equipes')]
final class EquipeController extends AbstractController
{
    public const int PAR_PAGE = 12;

    public function __construct(
        private readonly EquipeRepository $equipes,
        private readonly DemandeEquipeRepository $demandes,
        private readonly InvitationEquipeRepository $invitations,
    ) {}

    #[Route('', name: 'app_equipes', methods: ['GET'])]
    public function index(
        #[CurrentUser] Utilisateur $utilisateur,
        #[MapQueryString] FiltreEquipes $filtre = new FiltreEquipes(),
    ): Response {
        $monEquipe = $utilisateur->getEquipe();
        $resultat = $this->equipes->rechercher($filtre, $monEquipe, self::PAR_PAGE);

        return $this->render('equipe/index.html.twig', [
            'filtre' => $filtre,
            'mon_equipe' => null === $monEquipe ? null : $this->equipes->trouverParSlugAvecMembres($monEquipe->getSlug()),
            'equipes' => $resultat['equipes'],
            'total' => $resultat['total'],
            'pages' => max(1, (int) ceil($resultat['total'] / self::PAR_PAGE)),
            'specialites' => Specialite::cases(),
            'demandees' => $this->idsEquipes($this->demandes->envoyeesPar($utilisateur)),
            'invitantes' => $this->idsEquipes($this->invitations->recuesPar($utilisateur)),
        ]);
    }

    #[Route('/{slug}', name: 'app_equipe_fiche', requirements: ['slug' => Requirement::ASCII_SLUG], methods: ['GET'])]
    public function fiche(string $slug, #[CurrentUser] Utilisateur $utilisateur): Response
    {
        return $this->afficherFiche($this->equipe($slug), $utilisateur);
    }

    #[Route('/{slug}/demande', name: 'app_equipe_demander', requirements: ['slug' => Requirement::ASCII_SLUG], methods: ['POST'])]
    #[IsGranted(Role::PARTICIPANT)]
    public function demander(
        string $slug,
        Request $request,
        #[CurrentUser] Utilisateur $utilisateur,
        GestionEquipe $gestionEquipe,
        RateLimiterFactoryInterface $demandeEquipeLimiter,
    ): Response {
        $equipe = $this->equipe($slug);
        $formulaire = $this->formulaireDemande($equipe);
        $formulaire->handleRequest($request);

        if (!$formulaire->isSubmitted() || !$formulaire->isValid()) {
            return $this->afficherFiche($equipe, $utilisateur, $formulaire);
        }

        if (!$demandeEquipeLimiter->create((string) $utilisateur->getId())->consume()->isAccepted()) {
            $this->addFlash('erreur', 'Tu as envoyé beaucoup de demandes. Patiente un peu avant d\'en envoyer d\'autres.');

            return $this->retourFiche($equipe);
        }

        try {
            $gestionEquipe->demander($equipe, $utilisateur, $formulaire->get('message')->getData());
            $this->addFlash('succes', \sprintf('Ta demande est envoyée à l\'équipe %s. Ses membres sont prévenus par e-mail.', $equipe->getNom()));
        } catch (ActionEquipeImpossible $erreur) {
            $this->addFlash('erreur', $erreur->getMessage());
        }

        return $this->retourFiche($equipe);
    }

    #[Route('/{slug}/mise-en-avant', name: 'app_equipe_mise_en_avant', requirements: ['slug' => Requirement::ASCII_SLUG], methods: ['POST'])]
    #[IsGranted(Role::Jury->value)]
    #[IsCsrfTokenValid('mise-en-avant', tokenKey: '_token')]
    public function mettreEnAvant(string $slug, Request $request, EntityManagerInterface $entityManager): Response
    {
        $equipe = $this->equipe($slug);
        $misEnAvant = $request->request->getBoolean('mis_en_avant');

        if ($misEnAvant && null === $equipe->getJeu()) {
            $this->addFlash('erreur', 'Ce jeu n\'a pas encore de page itch.io lisible : il ne peut pas être mis en avant.');
        } else {
            $equipe->mettreEnAvant($misEnAvant);
            $entityManager->flush();
            $this->addFlash('succes', $misEnAvant
                ? \sprintf('Le jeu de %s est mis en avant sur la page Jeux.', $equipe->getNom())
                : \sprintf('Le jeu de %s n\'est plus mis en avant.', $equipe->getNom()));
        }

        return $this->redirect($this->generateUrl('app_equipe_fiche', ['slug' => $equipe->getSlug()]).'#jury', Response::HTTP_SEE_OTHER);
    }

    private function afficherFiche(Equipe $equipe, Utilisateur $utilisateur, ?FormInterface $formulaire = null): Response
    {
        $demande = $this->demandes->trouver($equipe, $utilisateur);
        $invitation = $this->invitations->findOneBy(['equipe' => $equipe, 'invite' => $utilisateur]);

        $etat = match (true) {
            $utilisateur->getEquipe()?->getId() === $equipe->getId() => 'membre',
            null !== $utilisateur->getEquipe() => 'deja_equipe',
            null !== $invitation => 'invitation',
            null !== $demande => 'demande',
            !$equipe->isRecrute() => 'ne_recrute_pas',
            $equipe->estComplete() => 'complete',
            $this->demandes->compterEnvoyeesPar($utilisateur) >= DemandeEquipe::EN_COURS_MAX => 'limite',
            default => 'formulaire',
        };

        return $this->render('equipe/fiche.html.twig', [
            'equipe' => $equipe,
            'etat' => $etat,
            'demande' => $demande,
            'invitation' => $invitation,
            'formulaire' => 'formulaire' === $etat ? ($formulaire ?? $this->formulaireDemande($equipe))->createView() : null,
        ], new Response(status: null !== $formulaire ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    private function formulaireDemande(Equipe $equipe): FormInterface
    {
        return $this->createForm(DemandeEquipeType::class, options: [
            'action' => $this->generateUrl('app_equipe_demander', ['slug' => $equipe->getSlug()]),
        ]);
    }

    private function equipe(string $slug): Equipe
    {
        return $this->equipes->trouverParSlugAvecMembres($slug) ?? throw $this->createNotFoundException('Cette équipe n\'existe pas ou plus.');
    }

    private function idsEquipes(array $sollicitations): array
    {
        return array_map(static fn (DemandeEquipe|InvitationEquipe $sollicitation) => $sollicitation->getEquipe()->getId(), $sollicitations);
    }

    private function retourFiche(Equipe $equipe): Response
    {
        return $this->redirect($this->generateUrl('app_equipe_fiche', ['slug' => $equipe->getSlug()]).'#rejoindre', Response::HTTP_SEE_OTHER);
    }
}
