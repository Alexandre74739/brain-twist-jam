<?php

namespace App\Controller;

use App\Actu\FilActus;
use App\Actu\RedactionActu;
use App\Entity\Actu;
use App\Entity\Utilisateur;
use App\Form\ActuType;
use App\Planning\Calendrier;
use App\Repository\ActuRepository;
use App\Security\ActuVoter;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/actus', requirements: ['slug' => Requirement::ASCII_SLUG])]
final class ActuController extends AbstractController
{
    #[Route('', name: 'app_actus', methods: ['GET'])]
    public function index(
        FilActus $filActus,
        Calendrier $calendrier,
        ActuRepository $actus,
        ClockInterface $horloge,
        #[CurrentUser] Utilisateur $utilisateur,
    ): Response {
        $planning = $calendrier->construire();
        $fil = $filActus->construire($planning);

        $jury = $this->isGranted('ROLE_JURY') && !$this->isGranted('ROLE_ADMIN');

        return $this->render('actu/index.html.twig', [
            'fil' => $fil,
            'twists' => $filActus->twistsReveles($planning),
            'planning' => null === $planning || $planning->estVide() ? null : $planning,
            'en_attente' => $jury ? $actus->listerEnAttente($utilisateur) : [],
            'programmees' => $jury ? $actus->listerProgrammees($horloge->now(), $utilisateur) : [],
        ]);
    }

    #[Route('/nouvelle', name: 'app_actu_nouvelle', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_JURY')]
    public function nouvelle(Request $request, RedactionActu $redaction, ClockInterface $horloge, #[CurrentUser] Utilisateur $utilisateur): Response
    {
        $actu = new Actu($utilisateur, $horloge->now());
        $formulaire = $this->createForm(ActuType::class, $actu, ['validation' => !$this->isGranted('ROLE_ADMIN')]);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $redaction->rediger($actu, $utilisateur);
            $this->addFlash('succes', match (true) {
                !$actu->isValide() => 'Ton actu est envoyée aux admins. Elle sera publiée dès qu\'ils l\'auront validée.',
                $actu->estProgrammeeA($horloge->now()) => 'Ton actu est programmée. Elle apparaîtra dans le fil à la date choisie.',
                default => 'Ton actu est publiée.',
            });

            return $this->redirectToRoute('app_actus', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('actu/formulaire.html.twig', [
            'actu' => $actu,
            'formulaire' => $formulaire,
        ], new Response(status: $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{slug}/modifier', name: 'app_actu_modifier', methods: ['GET', 'POST'])]
    #[IsGranted(ActuVoter::MODIFIER, 'actu')]
    public function modifier(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] Actu $actu, RedactionActu $redaction): Response
    {
        $formulaire = $this->createForm(ActuType::class, $actu, ['validation' => !$actu->isValide()]);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $redaction->enregistrer($actu);
            $this->addFlash('succes', 'L\'actu est à jour.');

            return $this->retour($request);
        }

        return $this->render('actu/formulaire.html.twig', [
            'actu' => $actu,
            'formulaire' => $formulaire,
        ], new Response(status: $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{slug}/valider', name: 'app_actu_valider', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    #[IsCsrfTokenValid('valider-actu', tokenKey: '_token')]
    public function valider(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] Actu $actu, RedactionActu $redaction): Response
    {
        if (!$actu->isValide()) {
            $redaction->valider($actu);
        }
        $this->addFlash('succes', 'L\'actu est validée.');

        return $this->retour($request);
    }

    #[Route('/{slug}/supprimer', name: 'app_actu_supprimer', methods: ['POST'])]
    #[IsGranted(ActuVoter::MODIFIER, 'actu')]
    #[IsCsrfTokenValid('supprimer-actu', tokenKey: '_token')]
    public function supprimer(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] Actu $actu, EntityManagerInterface $entityManager): Response
    {
        $entityManager->remove($actu);
        $entityManager->flush();
        $this->addFlash('succes', 'L\'actu est supprimée.');

        return $this->retour($request);
    }

    private function retour(Request $request): Response
    {
        $admin = 'admin' === $request->query->getString('retour') && $this->isGranted('ROLE_ADMIN');

        return $this->redirectToRoute($admin ? 'app_admin' : 'app_actus', status: Response::HTTP_SEE_OTHER);
    }
}
