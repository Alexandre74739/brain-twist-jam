<?php

namespace App\Controller\Admin;

use App\Admin\AttributionRoles;
use App\Admin\CreationCompte;
use App\Admin\FiltreUtilisateurs;
use App\Entity\Utilisateur;
use App\Equipe\ActionEquipeImpossible;
use App\Equipe\GestionEquipe;
use App\Form\ChangementMotDePasseAdminType;
use App\Form\RolesUtilisateurType;
use App\Form\UtilisateurAdminType;
use App\Jam\HistoriqueJams;
use App\Profil\ExportDonnees;
use App\Profil\GestionCompte;
use App\Repository\EquipeRepository;
use App\Repository\UtilisateurRepository;
use App\Security\Role;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/utilisateurs', requirements: ['pseudo' => '[^/]+'])]
final class UtilisateurController extends AbstractController
{
    public const int PAR_PAGE = 20;
    public const int EQUIPES_PAR_PAGE = 20;

    #[Route('', name: 'app_admin_utilisateurs', methods: ['GET'])]
    public function index(
        UtilisateurRepository $utilisateurs,
        #[MapQueryString] FiltreUtilisateurs $filtre = new FiltreUtilisateurs(),
    ): Response {
        $resultat = $utilisateurs->rechercherPourAdmin($filtre, self::PAR_PAGE);

        return $this->render('admin/utilisateur/index.html.twig', [
            'filtre' => $filtre,
            'utilisateurs' => $resultat['utilisateurs'],
            'total' => $resultat['total'],
            'pages' => max(1, (int) ceil($resultat['total'] / self::PAR_PAGE)),
        ]);
    }

    #[Route('/equipes', name: 'app_admin_utilisateur_equipes', methods: ['GET'])]
    public function equipes(
        EquipeRepository $equipes,
        #[MapQueryParameter] string $recherche = '',
        #[MapQueryParameter] int $decalage = 0,
        #[MapQueryParameter] ?int $actuelle = null,
        #[MapQueryParameter] bool $chef = false,
    ): Response {
        $decalage = max(0, $decalage);
        $resultats = $equipes->rechercherPourChoix(mb_substr($recherche, 0, 60), $decalage, self::EQUIPES_PAR_PAGE + 1);

        return $this->render('admin/utilisateur/_options_equipes.html.twig', [
            'resultats' => \array_slice($resultats, 0, self::EQUIPES_PAR_PAGE),
            'suite' => \count($resultats) > self::EQUIPES_PAR_PAGE ? $decalage + self::EQUIPES_PAR_PAGE : null,
            'actuelle' => $actuelle,
            'chef' => $chef,
        ]);
    }

    #[Route('/nouveau', name: 'app_admin_utilisateur_nouveau', methods: ['GET', 'POST'])]
    public function nouveau(Request $request, CreationCompte $creation): Response
    {
        $formulaire = $this->createForm(UtilisateurAdminType::class, new Utilisateur(), ['creation' => true]);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $utilisateur = $formulaire->getData();

            try {
                $creation->creer($utilisateur, $formulaire->get('motDePasse')->getData(), $formulaire->get('roles')->getData(), $formulaire->get('equipe')->getData());
            } catch (ActionEquipeImpossible $exception) {
                $formulaire->get('equipe')->addError(new FormError($exception->getMessage()));

                return $this->render('admin/utilisateur/nouveau.html.twig', [
                    'formulaire' => $formulaire,
                    'equipe_choisie' => $formulaire->get('equipe')->getData(),
                ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
            }

            $this->addFlash('succes', \sprintf('Le compte de %s est créé et actif : il peut se connecter dès maintenant.', $utilisateur->getPseudo()));

            return $this->redirectToRoute('app_admin_utilisateur', ['pseudo' => $utilisateur->getPseudo()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/utilisateur/nouveau.html.twig', [
            'formulaire' => $formulaire,
            'equipe_choisie' => $formulaire->get('equipe')->getData(),
        ], new Response(status: $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/@{pseudo}', name: 'app_admin_utilisateur', methods: ['GET', 'POST'])]
    public function fiche(
        Request $request,
        #[MapEntity(mapping: ['pseudo' => 'pseudo'])] Utilisateur $utilisateur,
        #[CurrentUser] Utilisateur $admin,
        HistoriqueJams $historique,
        EntityManagerInterface $entityManager,
        GestionEquipe $gestionEquipe,
        GestionCompte $gestionCompte,
        AttributionRoles $attribution,
    ): Response {
        $informations = $this->createForm(UtilisateurAdminType::class, $utilisateur);
        $informations->handleRequest($request);

        if ($informations->isSubmitted() && $informations->isValid()) {
            try {
                $gestionEquipe->affecter($utilisateur, $informations->get('equipe')->getData());
                $entityManager->flush();
                $this->addFlash('succes', \sprintf('Le compte de %s est à jour.', $utilisateur->getPseudo()));

                return $this->redirectToRoute('app_admin_utilisateur', ['pseudo' => $utilisateur->getPseudo()], Response::HTTP_SEE_OTHER);
            } catch (ActionEquipeImpossible $exception) {
                $informations->get('equipe')->addError(new FormError($exception->getMessage()));
            }
        }

        $actuels = array_values(array_filter(Role::cases(), $utilisateur->aLeRole(...)));
        $roles = $this->createForm(RolesUtilisateurType::class, ['roles' => $actuels], [
            'soi_meme' => $utilisateur === $admin,
        ]);
        $roles->handleRequest($request);

        if ($roles->isSubmitted() && $roles->isValid()) {
            $equipeQuittee = $attribution->attribuer($utilisateur, $roles->get('roles')->getData());
            $this->addFlash('succes', null === $equipeQuittee
                ? \sprintf('Les rôles de %s sont à jour.', $utilisateur->getPseudo())
                : \sprintf('Les rôles de %s sont à jour. Ce compte ne fait plus partie de l\'équipe %s.', $utilisateur->getPseudo(), $equipeQuittee));

            return $this->redirectToRoute('app_admin_utilisateur', ['pseudo' => $utilisateur->getPseudo()], Response::HTTP_SEE_OTHER);
        }

        $motDePasse = $utilisateur === $admin ? null : $this->createForm(ChangementMotDePasseAdminType::class);
        $motDePasse?->handleRequest($request);

        if ($motDePasse?->isSubmitted() && $motDePasse->isValid()) {
            $gestionCompte->imposerMotDePasse($utilisateur, $motDePasse->get('motDePasse')->getData());
            $this->addFlash('succes', \sprintf('Le mot de passe de %s est changé : il devra le remplacer à sa prochaine connexion.', $utilisateur->getPseudo()));

            return $this->redirectToRoute('app_admin_utilisateur', ['pseudo' => $utilisateur->getPseudo()], Response::HTTP_SEE_OTHER);
        }

        if ($informations->isSubmitted()) {
            $entityManager->refresh($utilisateur);
        }

        return $this->render('admin/utilisateur/fiche.html.twig', [
            'utilisateur' => $utilisateur,
            'historique' => $historique->de($utilisateur),
            'informations' => $informations,
            'equipe_choisie' => $informations->get('equipe')->getData(),
            'roles' => $roles,
            'mot_de_passe' => $motDePasse,
        ], new Response(status: $informations->isSubmitted() || $roles->isSubmitted() || $motDePasse?->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/@{pseudo}/export', name: 'app_admin_utilisateur_export', methods: ['GET'])]
    public function export(#[MapEntity(mapping: ['pseudo' => 'pseudo'])] Utilisateur $utilisateur, ExportDonnees $exportDonnees): Response
    {
        $reponse = new Response($exportDonnees->genererPdf($utilisateur, parAdmin: true), Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, \sprintf('brain-twist-jam-donnees-%d.pdf', $utilisateur->getId())),
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $reponse->headers->set('Cache-Control', 'no-store, private');

        return $reponse;
    }

    #[Route('/@{pseudo}/confirmer', name: 'app_admin_utilisateur_confirmer', methods: ['POST'])]
    #[IsCsrfTokenValid('confirmer-utilisateur', tokenKey: '_token')]
    public function confirmer(#[MapEntity(mapping: ['pseudo' => 'pseudo'])] Utilisateur $utilisateur, EntityManagerInterface $entityManager): Response
    {
        $utilisateur->marquerVerifie();
        $entityManager->flush();
        $this->addFlash('succes', \sprintf('L\'e-mail de %s est confirmé.', $utilisateur->getPseudo()));

        return $this->redirectToRoute('app_admin_utilisateur', ['pseudo' => $utilisateur->getPseudo()], Response::HTTP_SEE_OTHER);
    }
}
