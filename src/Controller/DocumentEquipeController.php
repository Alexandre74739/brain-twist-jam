<?php

namespace App\Controller;

use App\Entity\DocumentEquipe;
use App\Entity\Utilisateur;
use App\Equipe\ActionEquipeImpossible;
use App\Equipe\DocumentsEquipe;
use App\Equipe\PreparationDocument;
use App\Repository\MorceauDocumentRepository;
use App\Security\EquipeVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[IsGranted('ROLE_USER')]
#[Route('/profil/equipe/documents')]
final class DocumentEquipeController extends AbstractController
{
    public const string JETON_DEPOT = 'depot-document';
    public const string ENTETE_JETON = 'X-CSRF-Token';

    public function __construct(
        private readonly DocumentsEquipe $documents,
    ) {}

    #[Route('', name: 'app_equipe_document_preparer', methods: ['POST'])]
    #[IsCsrfTokenValid(self::JETON_DEPOT, tokenKey: self::ENTETE_JETON, tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function preparer(
        #[MapRequestPayload] PreparationDocument $preparation,
        #[CurrentUser] Utilisateur $utilisateur,
        RateLimiterFactoryInterface $documentEquipeLimiter,
    ): JsonResponse {
        $equipe = $utilisateur->getEquipe() ?? throw $this->createAccessDeniedException();

        if (!$documentEquipeLimiter->create((string) $utilisateur->getId())->consume()->isAccepted()) {
            return $this->json(['message' => 'Tu as déposé beaucoup de fichiers. Patiente un peu avant d\'en ajouter d\'autres.'], Response::HTTP_TOO_MANY_REQUESTS);
        }

        try {
            $document = $this->documents->preparer($equipe, $utilisateur, $preparation);
        } catch (ActionEquipeImpossible $erreur) {
            return $this->json(['message' => $erreur->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->json([
            'morceaux' => array_map(
                fn (int $position) => $this->generateUrl('app_equipe_document_morceau_envoyer', ['id' => $document->getId(), 'position' => $position]),
                range(0, $document->getNombreMorceaux() - 1),
            ),
            'finaliser' => $this->generateUrl('app_equipe_document_finaliser', ['id' => $document->getId()]),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}/morceaux/{position}', name: 'app_equipe_document_morceau_envoyer', requirements: ['id' => Requirement::DIGITS, 'position' => Requirement::DIGITS], methods: ['PUT'])]
    #[IsGranted(EquipeVoter::MEMBRE, subject: 'document')]
    #[IsCsrfTokenValid(self::JETON_DEPOT, tokenKey: self::ENTETE_JETON, tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function envoyerMorceau(DocumentEquipe $document, int $position, Request $request): Response
    {
        try {
            $this->documents->recevoir($document, $position, $request->getContent());
        } catch (ActionEquipeImpossible $erreur) {
            return $this->json(['message' => $erreur->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->json(['position' => $position]);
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
    public function telecharger(DocumentEquipe $document, MorceauDocumentRepository $morceaux, SluggerInterface $slugger): Response
    {
        if (!$document->estComplet()) {
            throw $this->createNotFoundException();
        }
        if (!$document->telechargeableDirectement()) {
            return new Response('Ce fichier se télécharge en plusieurs parties : active JavaScript pour le récupérer.', Response::HTTP_CONFLICT, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $morceau = $morceaux->trouver($document, 0) ?? throw $this->createNotFoundException();
        $nomSecours = $slugger->slug($document->getTitre())->toString() ?: 'document';
        $extension = preg_replace('/[^A-Za-z0-9]/', '', mb_strtolower($document->getExtension()));

        $reponse = new Response($morceau->getContenu(), Response::HTTP_OK, [
            'Content-Type' => $document->getTypeMime(),
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                $document->getNomFichier(),
                $nomSecours.('' === $extension ? '' : '.'.$extension),
            ),
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $reponse->headers->set('Cache-Control', 'no-store, private');

        return $reponse;
    }

    #[Route('/{id}/morceaux/{position}', name: 'app_equipe_document_morceau', requirements: ['id' => Requirement::DIGITS, 'position' => Requirement::DIGITS], methods: ['GET'])]
    #[IsGranted(EquipeVoter::MEMBRE, subject: 'document')]
    public function morceau(DocumentEquipe $document, int $position, MorceauDocumentRepository $morceaux): Response
    {
        if (!$document->estComplet()) {
            throw $this->createNotFoundException();
        }

        $morceau = $morceaux->trouver($document, $position) ?? throw $this->createNotFoundException();

        $reponse = new Response($morceau->getContenu(), Response::HTTP_OK, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $reponse->headers->set('Cache-Control', 'no-store, private');

        return $reponse;
    }

    #[Route('/{id}/supprimer', name: 'app_equipe_document_supprimer', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    #[IsGranted(EquipeVoter::MEMBRE, subject: 'document')]
    #[IsCsrfTokenValid('supprimer-document', tokenKey: '_token')]
    public function supprimer(DocumentEquipe $document, #[CurrentUser] Utilisateur $utilisateur, RateLimiterFactoryInterface $modificationEquipeLimiter): Response
    {
        if (!$modificationEquipeLimiter->create((string) $utilisateur->getId())->consume()->isAccepted()) {
            $this->addFlash('erreur', MonEquipeController::MESSAGE_LIMITE);

            return $this->redirect($this->generateUrl('app_profil_equipe').'#documents', Response::HTTP_SEE_OTHER);
        }

        $nom = $document->getNomFichier();
        $this->documents->supprimer($document);
        $this->addFlash('succes', \sprintf('« %s » a été supprimé.', $nom));

        return $this->redirect($this->generateUrl('app_profil_equipe').'#documents', Response::HTTP_SEE_OTHER);
    }
}
