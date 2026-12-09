<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\ChangementMotDePasseType;
use App\Form\InformationsPersonnellesType;
use App\Form\SuppressionCompteType;
use App\Profil\ExportDonnees;
use App\Profil\GestionCompte;
use App\Profil\SuppressionCompte;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/parametres')]
final class ParametresController extends AbstractController
{
    #[Route('', name: 'app_parametres', methods: ['GET'])]
    public function index(#[CurrentUser] Utilisateur $utilisateur): Response
    {
        return $this->afficher($utilisateur);
    }

    #[Route('/informations', name: 'app_parametres_informations', methods: ['POST'])]
    public function informations(Request $request, #[CurrentUser] Utilisateur $utilisateur, GestionCompte $gestionCompte): Response
    {
        $formulaire = $this->formulaireInformations($utilisateur);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $gestionCompte->enregistrer();
            $this->addFlash('succes', 'Tes informations sont à jour.');

            return $this->retourSection('informations');
        }

        $gestionCompte->annulerModifications($utilisateur);

        return $this->afficher($utilisateur, ['informations' => $formulaire]);
    }

    #[Route('/mot-de-passe', name: 'app_parametres_mot_de_passe', methods: ['POST'])]
    public function motDePasse(Request $request, #[CurrentUser] Utilisateur $utilisateur, GestionCompte $gestionCompte): Response
    {
        $avaitUnMotDePasse = null !== $utilisateur->getPassword();
        $formulaire = $this->formulaireMotDePasse($utilisateur);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $gestionCompte->changerMotDePasse($utilisateur, $formulaire->get('motDePasse')->getData());
            $this->addFlash('succes', $avaitUnMotDePasse
                ? 'Ton mot de passe a été changé.'
                : 'Ton mot de passe est créé. Tu peux aussi te connecter avec ton adresse e-mail.');

            return $this->retourSection('mot-de-passe');
        }

        return $this->afficher($utilisateur, ['motDePasse' => $formulaire]);
    }

    #[Route('/export', name: 'app_parametres_export', methods: ['GET'])]
    public function export(#[CurrentUser] Utilisateur $utilisateur, ExportDonnees $exportDonnees): Response
    {
        $reponse = new Response($exportDonnees->genererPdf($utilisateur), Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, 'brain-twist-jam-mes-donnees.pdf'),
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $reponse->headers->set('Cache-Control', 'no-store, private');

        return $reponse;
    }

    #[Route('/export.json', name: 'app_parametres_export_json', methods: ['GET'])]
    public function exportJson(#[CurrentUser] Utilisateur $utilisateur, ExportDonnees $exportDonnees): Response
    {
        $reponse = new Response($exportDonnees->genererJson($utilisateur), Response::HTTP_OK, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, 'brain-twist-jam-mes-donnees.json'),
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $reponse->headers->set('Cache-Control', 'no-store, private');

        return $reponse;
    }

    #[Route('/suppression', name: 'app_parametres_suppression', methods: ['POST'])]
    public function suppression(Request $request, #[CurrentUser] Utilisateur $utilisateur, SuppressionCompte $suppressionCompte): Response
    {
        $formulaire = $this->formulaireSuppression($utilisateur);
        $formulaire->handleRequest($request);

        if (!$formulaire->isSubmitted() || !$formulaire->isValid()) {
            return $this->afficher($utilisateur, ['suppression' => $formulaire]);
        }

        $suppressionCompte->envoyerLien($utilisateur);
        $this->addFlash('succes', \sprintf('C\'est presque fini : on t\'a envoyé un e-mail à %s. Clique sur le lien qu\'il contient pour confirmer la suppression.', $utilisateur->getEmail()));

        return $this->retourSection('suppression');
    }

    private function afficher(Utilisateur $utilisateur, array $formulairesEnErreur = []): Response
    {
        $formulaires = $formulairesEnErreur + [
            'informations' => $this->formulaireInformations($utilisateur),
            'motDePasse' => $this->formulaireMotDePasse($utilisateur),
            'suppression' => $this->formulaireSuppression($utilisateur),
        ];

        return $this->render('parametres/index.html.twig', [
            'formulaires' => array_map(static fn (FormInterface $formulaire) => $formulaire->createView(), $formulaires),
        ], new Response(status: [] === $formulairesEnErreur ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY));
    }

    private function retourSection(string $section): Response
    {
        return $this->redirect($this->generateUrl('app_parametres').'#'.$section, Response::HTTP_SEE_OTHER);
    }

    private function formulaireInformations(Utilisateur $utilisateur): FormInterface
    {
        return $this->createForm(InformationsPersonnellesType::class, $utilisateur, [
            'action' => $this->generateUrl('app_parametres_informations').'#informations',
        ]);
    }

    private function formulaireMotDePasse(Utilisateur $utilisateur): FormInterface
    {
        return $this->createForm(ChangementMotDePasseType::class, options: [
            'action' => $this->generateUrl('app_parametres_mot_de_passe').'#mot-de-passe',
            'avec_mot_de_passe_actuel' => null !== $utilisateur->getPassword(),
        ]);
    }

    private function formulaireSuppression(Utilisateur $utilisateur): FormInterface
    {
        return $this->createForm(SuppressionCompteType::class, options: [
            'action' => $this->generateUrl('app_parametres_suppression').'#suppression',
            'pseudo' => (string) $utilisateur->getPseudo(),
        ]);
    }
}
