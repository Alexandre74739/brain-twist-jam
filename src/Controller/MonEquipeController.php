<?php

namespace App\Controller;

use App\Entity\Equipe;
use App\Entity\Utilisateur;
use App\Equipe\ActionEquipeImpossible;
use App\Equipe\DiscussionEquipe;
use App\Equipe\EquipeConsultee;
use App\Equipe\FormatsDocument;
use App\Equipe\GestionEquipe;
use App\Equipe\LiensEquipe;
use App\Equipe\TypeImage;
use App\Equipe\ZoneEquipe;
use App\Form\EquipeType;
use App\Form\ImageEquipeType;
use App\Form\MessageEquipeType;
use App\Repository\DemandeEquipeRepository;
use App\Repository\DocumentEquipeRepository;
use App\Repository\InvitationEquipeRepository;
use App\Repository\UtilisateurRepository;
use App\Security\EquipeVoter;
use App\Security\Role;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(EquipeVoter::ESPACE)]
#[Route('/profil/equipe')]
final class MonEquipeController extends AbstractController
{
    public const int RECHERCHE_MIN = 2;
    public const int RECHERCHE_PAGE = 5;
    public const string MESSAGE_LIMITE = 'Tu modifies l\'équipe très souvent. Patiente quelques minutes.';

    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly GestionEquipe $gestionEquipe,
        private readonly InvitationEquipeRepository $invitations,
        private readonly DemandeEquipeRepository $demandes,
        private readonly UtilisateurRepository $utilisateurs,
        private readonly RateLimiterFactoryInterface $modificationEquipeLimiter,
        private readonly LiensEquipe $liens,
    ) {}

    #[Route('', name: 'app_profil_equipe', methods: ['GET'])]
    public function index(
        #[CurrentUser] Utilisateur $utilisateur,
        #[EquipeConsultee] ?Equipe $equipe,
        DocumentEquipeRepository $documents,
        DiscussionEquipe $discussion,
    ): Response {
        if (null === $equipe && !$this->isGranted(Role::PARTICIPANT)) {
            return $this->redirectToRoute('app_equipes');
        }

        return $this->afficher($equipe, $utilisateur, $documents, $discussion);
    }

    #[Route('/zones', name: 'app_equipe_zones', methods: ['GET'])]
    public function zones(
        #[CurrentUser] Utilisateur $utilisateur,
        #[EquipeConsultee] Equipe $equipe,
        DocumentEquipeRepository $documents,
        RateLimiterFactoryInterface $actualisationEquipeLimiter,
        #[MapQueryParameter] string $zones = '',
    ): Response {
        $limite = $actualisationEquipeLimiter->create((string) $utilisateur->getId())->consume();
        if (!$limite->isAccepted()) {
            return new Response(null, Response::HTTP_TOO_MANY_REQUESTS, ['Retry-After' => (string) max(1, $limite->getRetryAfter()->getTimestamp() - time())]);
        }

        $zones = ZoneEquipe::depuisListe($zones);
        $contexte = ['equipe' => $equipe, 'zones' => $zones];

        if (\in_array(ZoneEquipe::Inviter, $zones, true)) {
            $contexte['invitations'] = $this->invitations->envoyeesPar($equipe);
            $contexte['demandes'] = $this->demandes->recuesPar($equipe);
        }
        if (\in_array(ZoneEquipe::Documents, $zones, true)) {
            $contexte['categories'] = $documents->parCategorie($equipe);
        }
        if (\in_array(ZoneEquipe::Informations, $zones, true)) {
            $contexte['formulaires'] = $this->vues($this->formulairesInformations($equipe));
        }

        $reponse = $this->render('mon_equipe/_zones.html.twig', $contexte);
        $reponse->headers->set('Cache-Control', 'no-store, private');

        return $reponse;
    }

    #[Route('/recherche', name: 'app_equipe_recherche', methods: ['GET'])]
    public function recherche(
        #[CurrentUser] Utilisateur $utilisateur,
        #[EquipeConsultee] Equipe $equipe,
        RateLimiterFactoryInterface $rechercheMembreLimiter,
        #[MapQueryParameter] ?string $recherche = null,
        #[MapQueryParameter] int $decalage = 0,
    ): Response {
        if (!$rechercheMembreLimiter->create((string) $utilisateur->getId())->consume()->isAccepted()) {
            return new Response(null, Response::HTTP_TOO_MANY_REQUESTS);
        }
        $recherche = trim((string) $recherche);
        $decalage = max(0, $decalage);
        $resultats = mb_strlen($recherche) < self::RECHERCHE_MIN || $equipe->estComplete()
            ? []
            : $this->utilisateurs->rechercherInvitables($recherche, $equipe, self::RECHERCHE_PAGE + 1, $decalage);

        $reponse = $this->render('mon_equipe/_suggestions.html.twig', [
            'equipe' => $equipe,
            'recherche' => $recherche,
            'resultats' => \array_slice($resultats, 0, self::RECHERCHE_PAGE),
            'decalage' => $decalage,
            'suite' => \count($resultats) > self::RECHERCHE_PAGE ? $decalage + self::RECHERCHE_PAGE : null,
        ]);
        $reponse->headers->set('Cache-Control', 'no-store, private');

        return $reponse;
    }

    #[Route('/creer', name: 'app_equipe_creer', methods: ['POST'])]
    #[IsGranted(Role::PARTICIPANT)]
    public function creer(
        Request $request,
        #[CurrentUser] Utilisateur $utilisateur,
        DocumentEquipeRepository $documents,
        DiscussionEquipe $discussion,
    ): Response {
        $equipe = new Equipe();
        $formulaire = $this->formulaireEquipe($equipe, 'app_equipe_creer');
        $formulaire->handleRequest($request);

        if (!$formulaire->isSubmitted() || !$formulaire->isValid()) {
            return $this->afficher($utilisateur->getEquipe(), $utilisateur, $documents, $discussion, ['creation' => $formulaire]);
        }

        try {
            $this->gestionEquipe->creer($utilisateur, $equipe);
        } catch (ActionEquipeImpossible $erreur) {
            $this->addFlash('erreur', $erreur->getMessage());

            return $this->redirectToRoute('app_profil_equipe', status: Response::HTTP_SEE_OTHER);
        }

        $this->addFlash('succes', \sprintf('L\'équipe %s est créée. Invite tes coéquipiers !', $equipe->getNom()));

        return $this->retour($equipe, 'inviter');
    }

    #[Route('/informations', name: 'app_equipe_informations', methods: ['POST'])]
    public function informations(
        Request $request,
        #[CurrentUser] Utilisateur $utilisateur,
        #[EquipeConsultee] Equipe $equipe,
        DocumentEquipeRepository $documents,
        DiscussionEquipe $discussion,
    ): Response {
        if (!$this->modificationAutorisee($utilisateur)) {
            return $this->retour($equipe, 'informations');
        }

        $formulaire = $this->formulaireEquipe($equipe, 'app_equipe_informations');
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $this->gestionEquipe->enregistrer($equipe);
            $this->addFlash('succes', 'Les informations de l\'équipe sont à jour.');

            return $this->retour($equipe, 'informations');
        }

        $this->gestionEquipe->annulerModifications($equipe);

        return $this->afficher($equipe, $utilisateur, $documents, $discussion, ['informations' => $formulaire]);
    }

    #[Route('/membres/{id}/retirer', name: 'app_equipe_retirer', methods: ['POST'])]
    #[IsGranted(EquipeVoter::CHEF, subject: 'membre', message: 'Seul le chef de l\'équipe peut retirer un membre.')]
    #[IsCsrfTokenValid('retirer-membre', tokenKey: '_token')]
    public function retirer(Utilisateur $membre, #[CurrentUser] Utilisateur $utilisateur): Response
    {
        $equipe = $membre->getEquipe() ?? throw $this->createNotFoundException('Ce participant ne fait partie d\'aucune équipe.');

        if ($membre->getId() === $utilisateur->getId()) {
            return $this->retour($equipe, 'quitter');
        }
        if (!$this->modificationAutorisee($utilisateur)) {
            return $this->retour($equipe, 'membres');
        }

        $dernier = $equipe->nombreMembres() <= 1;
        $this->gestionEquipe->affecter($membre, null);

        if ($dernier) {
            $this->addFlash('succes', \sprintf('%s ne fait plus partie de l\'équipe. Sans membre, l\'équipe %s est supprimée.', $membre->getPseudo(), $equipe->getNom()));

            return $this->redirectToRoute('app_equipes', status: Response::HTTP_SEE_OTHER);
        }

        $this->addFlash('succes', \sprintf('%s ne fait plus partie de l\'équipe.', $membre->getPseudo()));

        return $this->retour($equipe, 'membres');
    }

    #[Route('/membres/{id}/chef', name: 'app_equipe_nommer_chef', methods: ['POST'])]
    #[IsGranted(EquipeVoter::CHEF, subject: 'membre', message: 'Seul le chef de l\'équipe peut transmettre son rôle.')]
    #[IsCsrfTokenValid('nommer-chef', tokenKey: '_token')]
    public function nommerChef(Utilisateur $membre, #[CurrentUser] Utilisateur $utilisateur): Response
    {
        $equipe = $membre->getEquipe() ?? throw $this->createNotFoundException('Ce participant ne fait partie d\'aucune équipe.');

        if (!$this->modificationAutorisee($utilisateur)) {
            return $this->retour($equipe, 'membres');
        }

        try {
            $this->gestionEquipe->nommerChef($equipe, $membre);
            $this->addFlash('succes', \sprintf('%s est maintenant chef de l\'équipe.', $membre->getPseudo()));
        } catch (ActionEquipeImpossible $erreur) {
            $this->addFlash('erreur', $erreur->getMessage());
        }

        return $this->retour($equipe, 'membres');
    }

    #[Route('/quitter', name: 'app_equipe_quitter', methods: ['POST'])]
    #[IsGranted(Role::PARTICIPANT)]
    #[IsCsrfTokenValid('quitter-equipe', tokenKey: '_token')]
    public function quitter(#[CurrentUser] Utilisateur $utilisateur): Response
    {
        $equipe = $utilisateur->getEquipe() ?? throw $this->createNotFoundException('Tu ne fais partie d\'aucune équipe.');
        $nomEquipe = $equipe->getNom();

        try {
            $this->gestionEquipe->retirer($utilisateur);
        } catch (ActionEquipeImpossible $erreur) {
            $this->addFlash('erreur', $erreur->getMessage());

            return $this->retour($equipe, 'membres');
        }

        $this->addFlash('succes', \sprintf('Tu as quitté l\'équipe %s.', $nomEquipe));

        return $this->redirectToRoute('app_profil_equipe', status: Response::HTTP_SEE_OTHER);
    }

    private function afficher(
        ?Equipe $equipe,
        Utilisateur $utilisateur,
        DocumentEquipeRepository $documents,
        DiscussionEquipe $discussion,
        array $formulairesEnErreur = [],
    ): Response {
        $statut = new Response(status: [] === $formulairesEnErreur ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY);

        if (null === $equipe) {
            $creation = $formulairesEnErreur['creation'] ?? $this->formulaireEquipe(new Equipe(), 'app_equipe_creer');

            return $this->render('mon_equipe/sans_equipe.html.twig', [
                'invitations' => $this->invitations->recuesPar($utilisateur),
                'demandes' => $this->demandes->envoyeesPar($utilisateur),
                'formulaire_creation' => $creation->createView(),
            ], $statut);
        }

        $formulaires = $formulairesEnErreur + $this->formulairesInformations($equipe) + [
            'message' => $this->createForm(MessageEquipeType::class, options: [
                'action' => $this->liens->chemin($equipe, 'app_equipe_message_envoyer'),
            ]),
        ];

        return $this->render('mon_equipe/index.html.twig', [
            'equipe' => $equipe,
            'invitations' => $this->invitations->envoyeesPar($equipe),
            'demandes' => $this->demandes->recuesPar($equipe),
            'categories' => $documents->parCategorie($equipe),
            'extensions_documents' => FormatsDocument::extensions(),
            'messages' => $discussion->historique($equipe),
            'canal_direct' => $discussion->canalDirect($equipe),
            'formulaires' => $this->vues($formulaires),
        ], $statut);
    }

    private function modificationAutorisee(Utilisateur $utilisateur): bool
    {
        if ($this->modificationEquipeLimiter->create((string) $utilisateur->getId())->consume()->isAccepted()) {
            return true;
        }

        $this->addFlash('erreur', self::MESSAGE_LIMITE);

        return false;
    }

    private function formulairesInformations(Equipe $equipe): array
    {
        return [
            'informations' => $this->formulaireEquipe($equipe, 'app_equipe_informations'),
            'banniere' => $this->formulaireImage($equipe, TypeImage::Banniere),
            'logo' => $this->formulaireImage($equipe, TypeImage::Logo),
        ];
    }

    private function vues(array $formulaires): array
    {
        return array_map(static fn (FormInterface $formulaire) => $formulaire->createView(), $formulaires);
    }

    private function formulaireEquipe(Equipe $equipe, string $route): FormInterface
    {
        return $this->createForm(EquipeType::class, $equipe, [
            'action' => null === $equipe->getId()
                ? $this->generateUrl($route)
                : $this->liens->chemin($equipe, $route, ancre: 'informations'),
        ]);
    }

    private function formulaireImage(Equipe $equipe, TypeImage $type): FormInterface
    {
        return $this->formFactory->createNamed($type->value, ImageEquipeType::class, options: [
            'type_image' => $type,
            'action' => $this->liens->chemin($equipe, 'app_equipe_image', ['type' => $type->value]),
        ]);
    }

    private function retour(Equipe $equipe, ?string $ancre = null): Response
    {
        return $this->redirect($this->liens->page($equipe, $ancre), Response::HTTP_SEE_OTHER);
    }
}
