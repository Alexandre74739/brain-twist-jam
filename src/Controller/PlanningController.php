<?php

namespace App\Controller;

use App\Entity\EvenementPlanning;
use App\Entity\Utilisateur;
use App\Form\EvenementPlanningType;
use App\Planning\AgendaPlanning;
use App\Planning\Calendrier;
use App\Planning\PropositionAnnonce;
use App\Repository\EditionRepository;
use App\Repository\EvenementPlanningRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class PlanningController extends AbstractController
{
    #[Route('/planning', name: 'app_planning', methods: ['GET'])]
    public function index(
        Calendrier $calendrier,
        EvenementPlanningRepository $evenements,
        #[CurrentUser] Utilisateur $utilisateur,
    ): Response {
        $planning = $calendrier->construire();

        return $this->render('planning/index.html.twig', [
            'planning' => $planning,
            'annonces_en_attente' => null === $planning ? 0 : $evenements->compterEnAttentePour($planning->edition, $utilisateur),
            'annonces_a_valider' => null !== $planning && $this->isGranted('ROLE_ADMIN') ? $evenements->count(['edition' => $planning->edition, 'valide' => false]) : 0,
        ]);
    }

    #[Route('/planning/agenda.ics', name: 'app_planning_agenda', methods: ['GET'])]
    public function agenda(Calendrier $calendrier, AgendaPlanning $agenda): Response
    {
        $planning = $calendrier->construire();

        if (null === $planning || $planning->estVide()) {
            throw $this->createNotFoundException();
        }

        return new Response($agenda->exporter($planning, $this->generateUrl('app_planning', referenceType: UrlGeneratorInterface::ABSOLUTE_URL)), Response::HTTP_OK, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, \sprintf('brain-twist-jam-%d.ics', $planning->edition->getAnnee())),
        ]);
    }

    #[Route('/planning/annonce', name: 'app_planning_annonce', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_JURY')]
    public function proposerAnnonce(
        Request $request,
        EditionRepository $editions,
        PropositionAnnonce $proposition,
        #[CurrentUser] Utilisateur $utilisateur,
    ): Response {
        $edition = $editions->trouverEnCours() ?? throw $this->createNotFoundException();
        $annonce = new EvenementPlanning($edition);
        $formulaire = $this->createForm(EvenementPlanningType::class, $annonce, ['proposition' => true]);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $proposition->proposer($annonce, $utilisateur);
            $this->addFlash('succes', 'Ton annonce est envoyée aux admins. Elle apparaîtra dans le planning dès qu\'ils l\'auront validée.');

            return $this->redirectToRoute('app_planning', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('planning/annonce.html.twig', [
            'formulaire' => $formulaire,
        ], new Response(status: $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }
}
