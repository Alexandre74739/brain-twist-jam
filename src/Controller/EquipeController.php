<?php

namespace App\Controller;

use App\Entity\CommentaireEquipe;
use App\Entity\DemandeEquipe;
use App\Entity\Equipe;
use App\Entity\InvitationEquipe;
use App\Entity\Utilisateur;
use App\Equipe\ActionEquipeImpossible;
use App\Equipe\FiltreEquipes;
use App\Equipe\GestionEquipe;
use App\Equipe\Specialite;
use App\Form\CommentaireEquipeType;
use App\Form\DemandeEquipeType;
use App\Jeu\Reaction;
use App\Repository\CommentaireEquipeRepository;
use App\Repository\DemandeEquipeRepository;
use App\Repository\EquipeRepository;
use App\Repository\InvitationEquipeRepository;
use App\Repository\ReactionEquipeRepository;
use App\Security\CommentaireEquipeVoter;
use App\Security\Role;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/equipes')]
final class EquipeController extends AbstractController
{
    public const int PAR_PAGE = 12;
    private const string DEJA_COMMENTE = 'Tu as déjà commenté ce jeu. Modifie ton commentaire ou réponds à ceux des autres.';

    public function __construct(
        private readonly EquipeRepository $equipes,
        private readonly DemandeEquipeRepository $demandes,
        private readonly InvitationEquipeRepository $invitations,
        private readonly CommentaireEquipeRepository $commentaires,
        private readonly ReactionEquipeRepository $reactions,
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

    #[Route('/{slug}/commentaires', name: 'app_equipe_commentaires', requirements: ['slug' => Requirement::ASCII_SLUG], methods: ['GET'])]
    public function commentaires(string $slug): Response
    {
        return $this->filCommentaires($this->equipe($slug));
    }

    #[Route('/{slug}/commentaires', name: 'app_equipe_commenter', requirements: ['slug' => Requirement::ASCII_SLUG], methods: ['POST'])]
    public function commenter(
        string $slug,
        Request $request,
        #[CurrentUser] Utilisateur $utilisateur,
        EntityManagerInterface $entityManager,
        RateLimiterFactoryInterface $commentaireEquipeLimiter,
    ): Response {
        $equipe = $this->equipe($slug);
        $formulaire = $this->formulaireCommentaire($equipe);
        $formulaire->handleRequest($request);

        $idCible = (int) $formulaire->get('repondA')->getData();
        $cible = 0 === $idCible ? null : $this->commentaires->findOneBy(['id' => $idCible, 'equipe' => $equipe]);

        if (0 !== $idCible && null === $cible) {
            throw $this->createNotFoundException('Ce commentaire n\'existe plus.');
        }

        $ajax = $request->isXmlHttpRequest();

        if (null === $cible && $this->commentaires->aDejaCommente($equipe, $utilisateur)) {
            return $this->signalerCommentaire($ajax, $equipe, null, 'erreur', self::DEJA_COMMENTE);
        }

        if (!$formulaire->isSubmitted() || !$formulaire->isValid()) {
            $erreur = $formulaire->getErrors(true)->current()?->getMessage() ?? 'Ton message n\'a pas pu être publié.';

            if ($ajax) {
                return $this->filCommentaires($equipe, null === $cible ? $formulaire : null, ['type' => 'erreur', 'texte' => $erreur], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if (null === $cible) {
                return $this->afficherFiche($equipe, $utilisateur, formulaireCommentaire: $formulaire);
            }

            $this->addFlash('erreur', $erreur);

            return $this->retourCommentaires($equipe, $cible);
        }

        if (!$commentaireEquipeLimiter->create((string) $utilisateur->getId())->consume()->isAccepted()) {
            return $this->signalerCommentaire($ajax, $equipe, $cible, 'erreur', 'Tu publies beaucoup de messages. Patiente une minute.');
        }

        $commentaire = new CommentaireEquipe($equipe, $utilisateur, $formulaire->get('contenu')->getData(), $cible);
        $entityManager->persist($commentaire);

        try {
            $entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            return $this->signalerCommentaire($ajax, $equipe, null, 'erreur', self::DEJA_COMMENTE);
        }

        return $this->signalerCommentaire($ajax, $equipe, $commentaire, 'succes', null === $cible ? 'Ton commentaire est publié.' : 'Ta réponse est publiée.');
    }

    #[Route('/commentaires/{id}/modifier', name: 'app_equipe_commentaire_modifier', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    #[IsGranted(CommentaireEquipeVoter::MODIFIER, 'commentaire')]
    public function modifierCommentaire(CommentaireEquipe $commentaire, Request $request, EntityManagerInterface $entityManager): Response
    {
        $equipe = $commentaire->getEquipe();
        $formulaire = $this->formulaireCommentaire($equipe);
        $formulaire->handleRequest($request);
        $ajax = $request->isXmlHttpRequest();

        if (!$formulaire->isSubmitted() || !$formulaire->isValid()) {
            $erreur = $formulaire->getErrors(true)->current()?->getMessage() ?? 'Ton message n\'a pas pu être modifié.';

            return $ajax
                ? $this->filCommentaires($equipe, message: ['type' => 'erreur', 'texte' => $erreur], statut: Response::HTTP_UNPROCESSABLE_ENTITY)
                : $this->signalerCommentaire(false, $equipe, $commentaire, 'erreur', $erreur);
        }

        $commentaire->modifier($formulaire->get('contenu')->getData());
        $entityManager->flush();

        return $this->signalerCommentaire($ajax, $equipe, $commentaire, 'succes', 'Ton message est modifié.');
    }

    #[Route('/{slug}/reactions', name: 'app_equipe_reagir', requirements: ['slug' => Requirement::ASCII_SLUG], methods: ['POST'])]
    #[IsCsrfTokenValid('reagir', tokenKey: '_token')]
    public function reagir(string $slug, Request $request, #[CurrentUser] Utilisateur $utilisateur): Response
    {
        $equipe = $this->equipe($slug);
        $reaction = Reaction::tryFrom($request->request->getString('reaction')) ?? throw $this->createNotFoundException('Cette réaction n\'existe pas.');
        $this->reactions->choisir($equipe, $utilisateur, $reaction);

        if ($request->isXmlHttpRequest()) {
            return $this->render('jeu/_reactions.html.twig', [
                'equipe' => $equipe,
                'resume' => $this->reactions->resumer($equipe, $utilisateur),
            ]);
        }

        return $this->redirect($this->generateUrl('app_equipe_fiche', ['slug' => $equipe->getSlug()]).'#reactions-equipe-'.$equipe->getId(), Response::HTTP_SEE_OTHER);
    }

    #[Route('/commentaires/{id}/supprimer', name: 'app_equipe_commentaire_supprimer', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    #[IsGranted(CommentaireEquipeVoter::SUPPRIMER, 'commentaire')]
    #[IsCsrfTokenValid('supprimer-commentaire', tokenKey: '_token')]
    public function supprimerCommentaire(CommentaireEquipe $commentaire, Request $request, EntityManagerInterface $entityManager): Response
    {
        $equipe = $commentaire->getEquipe();
        $parent = $commentaire->getParent();
        $entityManager->remove($commentaire);
        $entityManager->flush();
        return $this->signalerCommentaire($request->isXmlHttpRequest(), $equipe, $parent, 'succes', null === $parent ? 'Le commentaire et ses réponses sont supprimés.' : 'La réponse est supprimée.');
    }

    private function afficherFiche(Equipe $equipe, Utilisateur $utilisateur, ?FormInterface $formulaire = null, ?FormInterface $formulaireCommentaire = null): Response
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
            'commentaires' => $this->commentaires->listerPour($equipe),
            'formulaire_commentaire' => ($formulaireCommentaire ?? $this->formulaireCommentaire($equipe))->createView(),
            'reactions' => $this->reactions->resumer($equipe, $utilisateur),
        ], new Response(status: null !== $formulaire || null !== $formulaireCommentaire ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    private function formulaireDemande(Equipe $equipe): FormInterface
    {
        return $this->createForm(DemandeEquipeType::class, options: [
            'action' => $this->generateUrl('app_equipe_demander', ['slug' => $equipe->getSlug()]),
        ]);
    }

    private function formulaireCommentaire(Equipe $equipe): FormInterface
    {
        return $this->createForm(CommentaireEquipeType::class, options: [
            'action' => $this->generateUrl('app_equipe_commenter', ['slug' => $equipe->getSlug()]).'#commentaires',
        ]);
    }

    private function signalerCommentaire(bool $ajax, Equipe $equipe, ?CommentaireEquipe $commentaire, string $type, string $texte): Response
    {
        if ($ajax) {
            return $this->filCommentaires($equipe, message: ['type' => $type, 'texte' => $texte]);
        }

        $this->addFlash($type, $texte);

        return $this->retourCommentaires($equipe, $commentaire);
    }

    private function filCommentaires(Equipe $equipe, ?FormInterface $formulaire = null, ?array $message = null, int $statut = Response::HTTP_OK): Response
    {
        return $this->render('equipe/_fil_commentaires.html.twig', [
            'equipe' => $equipe,
            'commentaires' => $this->commentaires->listerPour($equipe),
            'formulaire_commentaire' => ($formulaire ?? $this->formulaireCommentaire($equipe))->createView(),
            'message_fil' => $message,
        ], new Response(status: $statut));
    }

    private function retourCommentaires(Equipe $equipe, ?CommentaireEquipe $commentaire): Response
    {
        $ancre = null === $commentaire ? 'commentaires' : 'commentaire-'.$commentaire->getId();

        return $this->redirect($this->generateUrl('app_equipe_fiche', ['slug' => $equipe->getSlug()]).'#'.$ancre, Response::HTTP_SEE_OTHER);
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
