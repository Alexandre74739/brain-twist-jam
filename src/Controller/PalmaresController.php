<?php

namespace App\Controller;

use App\Controller\Admin\UtilisateurController;
use App\Entity\EquipeEdition;
use App\Form\LaureatType;
use App\Jam\NouveauLaureat;
use App\Jam\Palmares;
use App\Jam\RecompenseImpossible;
use App\Repository\EditionRepository;
use App\Repository\EquipeRepository;
use App\Security\Role;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/palmares')]
final class PalmaresController extends AbstractController
{
    #[Route('', name: 'app_palmares', methods: ['GET'])]
    public function index(EditionRepository $editions, Palmares $palmares, ClockInterface $horloge): Response
    {
        $edition = $editions->trouverEnCours();
        $jury = $this->isGranted(Role::Jury->value);
        $publie = null !== $edition?->getResultatsLe() && $horloge->now() >= $edition->getResultatsLe();

        return $this->render('palmares/index.html.twig', [
            'edition' => $edition,
            'publie' => $publie,
            'laureats' => null !== $edition && ($publie || $jury) ? $palmares->laureats($edition) : [],
            'passees' => $palmares->editionsPassees($edition),
            'formulaire' => null !== $edition && $jury ? $this->formulaire() : null,
        ]);
    }

    #[Route('/equipes', name: 'app_palmares_equipes', methods: ['GET'])]
    #[IsGranted(Role::Jury->value)]
    public function equipes(
        EquipeRepository $equipes,
        #[MapQueryParameter] string $recherche = '',
        #[MapQueryParameter] int $decalage = 0,
    ): Response {
        $decalage = max(0, $decalage);
        $resultats = $equipes->rechercherPourChoix(mb_substr($recherche, 0, 60), $decalage, UtilisateurController::EQUIPES_PAR_PAGE + 1);

        return $this->render('admin/utilisateur/_options_equipes.html.twig', [
            'resultats' => \array_slice($resultats, 0, UtilisateurController::EQUIPES_PAR_PAGE),
            'suite' => \count($resultats) > UtilisateurController::EQUIPES_PAR_PAGE ? $decalage + UtilisateurController::EQUIPES_PAR_PAGE : null,
            'actuelle' => null,
            'chef' => false,
            'laureat' => true,
        ]);
    }

    #[Route('/laureats', name: 'app_palmares_ajouter', methods: ['POST'])]
    #[IsGranted(Role::Jury->value)]
    public function ajouter(Request $request, EditionRepository $editions, Palmares $palmares): Response
    {
        $edition = $editions->trouverEnCours() ?? throw $this->createNotFoundException();
        $laureat = new NouveauLaureat();
        $formulaire = $this->formulaire($laureat)->handleRequest($request);

        if (!$formulaire->isSubmitted() || !$formulaire->isValid()) {
            $erreur = $formulaire->getErrors(true)->current();
            $this->addFlash('erreur', $erreur ? $erreur->getMessage() : 'Le formulaire n\'a pas pu être envoyé.');

            return $this->retour();
        }

        try {
            $palmares->recompenser($edition, $laureat->equipe, $laureat->recompense);
            $this->addFlash('succes', \sprintf('%s reçoit « %s ».', $laureat->equipe->getNom(), $laureat->recompense->libelle()));
        } catch (RecompenseImpossible $erreur) {
            $this->addFlash('erreur', $erreur->getMessage());
        }

        return $this->retour();
    }

    #[Route('/laureats/{id}/retirer', name: 'app_palmares_retirer', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    #[IsGranted(Role::Jury->value)]
    #[IsCsrfTokenValid('retirer-laureat', tokenKey: '_token')]
    public function retirer(EquipeEdition $laureat, EditionRepository $editions, Palmares $palmares): Response
    {
        if ($laureat->getEdition() !== $editions->trouverEnCours()) {
            throw $this->createAccessDeniedException();
        }

        $palmares->retirer($laureat);
        $this->addFlash('succes', \sprintf('%s ne fait plus partie du palmarès.', $laureat->getNom()));

        return $this->retour();
    }

    private function formulaire(?NouveauLaureat $laureat = null): FormInterface
    {
        return $this->createForm(LaureatType::class, $laureat ?? new NouveauLaureat(), [
            'action' => $this->generateUrl('app_palmares_ajouter'),
        ]);
    }

    private function retour(): Response
    {
        return $this->redirect($this->generateUrl('app_palmares').'#edition-en-cours', Response::HTTP_SEE_OTHER);
    }
}
