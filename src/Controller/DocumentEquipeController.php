<?php

namespace App\Controller;

use App\Entity\DocumentEquipe;
use App\Entity\Equipe;
use App\Entity\Utilisateur;
use App\Equipe\ActionEquipeImpossible;
use App\Equipe\DocumentsEquipe;
use App\Equipe\EquipeConsultee;
use App\Equipe\LiensEquipe;
use App\Equipe\PreparationDocument;
use App\Equipe\StockageDocuments;
use App\Security\EquipeVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[IsGranted(EquipeVoter::ESPACE)]
#[Route('/profil/equipe/documents')]
final class DocumentEquipeController extends AbstractController
{
    public const string JETON_DEPOT = 'depot-document';
    public const string ENTETE_JETON = 'X-CSRF-Token';

    public function __construct(
        private readonly DocumentsEquipe $documents,
        private readonly LiensEquipe $liens,
    ) {}

    #[Route('', name: 'app_equipe_document_preparer', methods: ['POST'])]
    #[IsCsrfTokenValid(self::JETON_DEPOT, tokenKey: self::ENTETE_JETON, tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function preparer(
        #[MapRequestPayload] PreparationDocument $preparation,
        #[CurrentUser] Utilisateur $utilisateur,
        #[EquipeConsultee] Equipe $equipe,
        RateLimiterFactoryInterface $documentEquipeLimiter,
    ): JsonResponse {

        if (!$documentEquipeLimiter->create((string) $utilisateur->getId())->consume()->isAccepted()) {
            return $this->json(['message' => 'Tu as déposé beaucoup de fichiers. Patiente un peu avant d\'en ajouter d\'autres.'], Response::HTTP_TOO_MANY_REQUESTS);
        }

        try {
            $document = $this->documents->preparer($equipe, $utilisateur, $preparation);
        } catch (ActionEquipeImpossible $erreur) {
            return $this->json(['message' => $erreur->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->json([
            'depot' => $this->documents->urlDepot($document),
            'entetes' => array_filter(['Content-Encoding' => $document->getCompression()]),
            'finaliser' => $this->generateUrl('app_equipe_document_finaliser', ['id' => $document->getId()]),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}/finaliser', name: 'app_equipe_document_finaliser', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    #[IsGranted(EquipeVoter::MEMBRE, subject: 'document')]
    #[IsCsrfTokenValid(self::JETON_DEPOT, tokenKey: self::ENTETE_JETON, tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function finaliser(DocumentEquipe $document): Response
    {
        try {
            $this->documents->finaliser($document);
        } catch (ActionEquipeImpossible $erreur) {
            return $this->json(['message' => $erreur->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->addFlash('succes', \sprintf('« %s » est ajouté aux documents de l\'équipe.', $document->getNomFichier()));

        return $this->json(['id' => $document->getId()]);
    }

    #[Route('/{id}', name: 'app_equipe_document_telecharger', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    #[IsGranted(EquipeVoter::MEMBRE, subject: 'document')]
    public function telecharger(DocumentEquipe $document, StockageDocuments $stockage, SluggerInterface $slugger): RedirectResponse
    {
        if (!$document->estComplet()) {
            throw $this->createNotFoundException();
        }

        $nomSecours = $slugger->slug($document->getTitre())->toString() ?: 'document';
        $extension = preg_replace('/[^A-Za-z0-9]/', '', mb_strtolower($document->getExtension()));

        $reponse = $this->redirect($stockage->urlTelechargement(
            $document->getCle(),
            $document->getNomFichier(),
            $nomSecours.('' === $extension ? '' : '.'.$extension),
            $document->getTypeMime(),
        ));
        $reponse->headers->set('Cache-Control', 'no-store, private');

        return $reponse;
    }

    #[Route('/{id}/supprimer', name: 'app_equipe_document_supprimer', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    #[IsGranted(EquipeVoter::MEMBRE, subject: 'document')]
    #[IsCsrfTokenValid('supprimer-document', tokenKey: '_token')]
    public function supprimer(DocumentEquipe $document, #[CurrentUser] Utilisateur $utilisateur, RateLimiterFactoryInterface $modificationEquipeLimiter): Response
    {
        $retour = $this->liens->page($document->getEquipe(), 'documents');

        if (!$modificationEquipeLimiter->create((string) $utilisateur->getId())->consume()->isAccepted()) {
            $this->addFlash('erreur', MonEquipeController::MESSAGE_LIMITE);

            return $this->redirect($retour, Response::HTTP_SEE_OTHER);
        }

        $nom = $document->getNomFichier();
        $this->documents->supprimer($document);
        $this->addFlash('succes', \sprintf('« %s » a été supprimé.', $nom));

        return $this->redirect($retour, Response::HTTP_SEE_OTHER);
    }
}
