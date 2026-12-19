<?php

namespace App\Controller\Admin;

use App\Entity\Edition;
use App\Entity\EvenementPlanning;
use App\Form\EditionType;
use App\Form\EvenementPlanningType;
use App\Planning\TypeEvenement;
use App\Repository\EditionRepository;
use App\Repository\EquipeEditionRepository;
use App\Repository\EvenementPlanningRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/editions', requirements: ['annee' => '\d{4}', 'id' => '\d+'])]
final class EditionController extends AbstractController
{
    private const PAR_PAGE = 5;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    #[Route('', name: 'app_admin_editions', methods: ['GET'])]
    public function index(
        EditionRepository $editions,
        EvenementPlanningRepository $evenements,
        EquipeEditionRepository $equipes,
        #[MapQueryParameter] int $page = 1,
    ): Response {
        $pages = max(1, (int) ceil($editions->count() / self::PAR_PAGE));
        $page = min(max(1, $page), $pages);

        return $this->render('admin/edition/index.html.twig', [
            'editions' => $editions->listerPage($page, self::PAR_PAGE),
            'page' => $page,
            'pages' => $pages,
            'nombres_evenements' => $evenements->compterParEdition(),
            'nombres_equipes' => $equipes->compterParEdition(),
            'maintenant' => new \DateTimeImmutable(),
        ]);
    }

    #[Route('/nouvelle', name: 'app_admin_edition_nouvelle', methods: ['GET', 'POST'])]
    public function nouvelle(Request $request): Response
    {
        $formulaire = $this->createForm(EditionType::class, options: ['creation' => true]);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $edition = $formulaire->getData();
            $this->entityManager->persist($edition);
            $this->entityManager->flush();
            $this->addFlash('succes', \sprintf('L\'édition %d est créée.', $edition->getAnnee()));

            return $this->redirectToRoute('app_admin_edition', ['annee' => $edition->getAnnee()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/edition/nouvelle.html.twig', [
            'formulaire' => $formulaire,
        ], new Response(status: $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{annee}', name: 'app_admin_edition', methods: ['GET', 'POST'])]
    public function edition(
        Request $request,
        #[MapEntity(id: 'annee')] Edition $edition,
        EvenementPlanningRepository $evenements,
    ): Response {
        $formulaire = $this->createForm(EditionType::class, $edition);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $this->entityManager->flush();
            $this->addFlash('succes', 'L\'édition est à jour.');

            return $this->redirectToRoute('app_admin_edition', ['annee' => $edition->getAnnee()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/edition/edition.html.twig', [
            'edition' => $edition,
            'evenements' => $evenements->listerPourEdition($edition),
            'maintenant' => new \DateTimeImmutable(),
            'formulaire' => $formulaire,
        ], new Response(status: $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{annee}/en-cours', name: 'app_admin_edition_en_cours', methods: ['POST'])]
    #[IsCsrfTokenValid('edition-en-cours', tokenKey: '_token')]
    public function definirEnCours(#[MapEntity(id: 'annee')] Edition $edition, EditionRepository $editions): Response
    {
        $editions->definirEnCours($edition);
        $this->addFlash('succes', \sprintf('L\'édition %d est maintenant l\'édition en cours.', $edition->getAnnee()));

        return $this->redirectToRoute('app_admin_editions', status: Response::HTTP_SEE_OTHER);
    }

    #[Route('/{annee}/supprimer', name: 'app_admin_edition_supprimer', methods: ['POST'])]
    #[IsCsrfTokenValid('supprimer-edition', tokenKey: '_token')]
    public function supprimer(#[MapEntity(id: 'annee')] Edition $edition): Response
    {
        if ($edition->isEnCours()) {
            $this->addFlash('erreur', 'L\'édition en cours ne peut pas être supprimée : passe d\'abord une autre édition en cours.');

            return $this->redirectToRoute('app_admin_editions', status: Response::HTTP_SEE_OTHER);
        }

        $this->entityManager->remove($edition);
        $this->entityManager->flush();
        $this->addFlash('succes', \sprintf('L\'édition %d est supprimée.', $edition->getAnnee()));

        return $this->redirectToRoute('app_admin_editions', status: Response::HTTP_SEE_OTHER);
    }

    #[Route('/{annee}/evenements/nouveau', name: 'app_admin_evenement_nouveau', methods: ['GET', 'POST'])]
    public function nouvelEvenement(
        Request $request,
        #[MapEntity(id: 'annee')] Edition $edition,
        #[MapQueryParameter] ?TypeEvenement $type = null,
    ): Response {
        return $this->enregistrerEvenement($request, (new EvenementPlanning($edition))->setType($type ?? TypeEvenement::Evenement), 'L\'événement est ajouté au planning.');
    }

    #[Route('/{annee}/evenements/{id}/valider', name: 'app_admin_evenement_valider', methods: ['POST'])]
    #[IsCsrfTokenValid('valider-evenement', tokenKey: '_token')]
    public function validerEvenement(#[MapEntity(mapping: ['annee' => 'edition', 'id' => 'id'])] EvenementPlanning $evenement): Response
    {
        $evenement->setValide(true);
        $this->entityManager->flush();
        $this->addFlash('succes', 'L\'annonce est validée : elle apparaît dans le planning.');

        return $this->redirectToRoute('app_admin_edition', ['annee' => $evenement->getEdition()->getAnnee()], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{annee}/evenements/{id}/modifier', name: 'app_admin_evenement', methods: ['GET', 'POST'])]
    public function modifierEvenement(
        Request $request,
        #[MapEntity(mapping: ['annee' => 'edition', 'id' => 'id'])] EvenementPlanning $evenement,
    ): Response {
        return $this->enregistrerEvenement($request, $evenement, 'L\'événement est à jour.');
    }

    #[Route('/{annee}/evenements/{id}/supprimer', name: 'app_admin_evenement_supprimer', methods: ['POST'])]
    #[IsCsrfTokenValid('supprimer-evenement', tokenKey: '_token')]
    public function supprimerEvenement(#[MapEntity(mapping: ['annee' => 'edition', 'id' => 'id'])] EvenementPlanning $evenement): Response
    {
        $annee = $evenement->getEdition()->getAnnee();
        $this->entityManager->remove($evenement);
        $this->entityManager->flush();
        $this->addFlash('succes', 'L\'événement est supprimé du planning.');

        return $this->redirectToRoute('app_admin_edition', ['annee' => $annee], Response::HTTP_SEE_OTHER);
    }

    private function enregistrerEvenement(Request $request, EvenementPlanning $evenement, string $message): Response
    {
        $formulaire = $this->createForm(EvenementPlanningType::class, $evenement);
        $formulaire->handleRequest($request);
        $annee = $evenement->getEdition()->getAnnee();

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $this->entityManager->persist($evenement);
            $this->entityManager->flush();
            $this->addFlash('succes', $message);

            return $this->redirectToRoute('app_admin_edition', ['annee' => $annee], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/edition/evenement.html.twig', [
            'evenement' => $evenement,
            'edition' => $evenement->getEdition(),
            'formulaire' => $formulaire,
        ], new Response(status: $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }
}
