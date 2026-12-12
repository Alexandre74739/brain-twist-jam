<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Equipe\DiscussionEquipe;
use App\Equipe\PublicationDiscussion;
use App\Form\MessageEquipeType;
use App\Security\Role;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

#[IsGranted(Role::PARTICIPANT)]
#[Route('/profil/equipe/messages')]
final class DiscussionEquipeController extends AbstractController
{
    #[Route('', name: 'app_equipe_messages', methods: ['GET'])]
    public function nouveaux(#[CurrentUser] Utilisateur $utilisateur, DiscussionEquipe $discussion, #[MapQueryParameter] int $apres = 0): Response
    {
        $equipe = $utilisateur->getEquipe() ?? throw $this->createAccessDeniedException();

        $reponse = $this->json([
            'html' => $this->renderView('mon_equipe/_messages.html.twig', [
                'messages' => $discussion->nouveaux($equipe, $apres),
            ]),
        ]);
        $reponse->headers->set('Cache-Control', 'no-store, private');

        return $reponse;
    }

    #[Route('/jeton', name: 'app_equipe_messages_jeton', methods: ['GET'])]
    public function jeton(
        #[CurrentUser] Utilisateur $utilisateur,
        PublicationDiscussion $publication,
        RateLimiterFactoryInterface $jetonDiscussionLimiter,
    ): JsonResponse {
        $equipe = $utilisateur->getEquipe() ?? throw $this->createAccessDeniedException();

        if (!$publication->estActive()) {
            throw $this->createNotFoundException();
        }

        $limite = $jetonDiscussionLimiter->create((string) $utilisateur->getId())->consume();
        if (!$limite->isAccepted()) {
            return new JsonResponse(null, Response::HTTP_TOO_MANY_REQUESTS, ['Retry-After' => (string) max(1, $limite->getRetryAfter()->getTimestamp() - time())]);
        }

        try {
            $jeton = $publication->jetonAbonnement('utilisateur-'.$utilisateur->getId(), PublicationDiscussion::canal($equipe));
        } catch (ExceptionInterface|\UnexpectedValueException) {
            return new JsonResponse(null, Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $reponse = $this->json($jeton);
        $reponse->headers->set('Cache-Control', 'no-store, private');

        return $reponse;
    }

    #[Route('', name: 'app_equipe_message_envoyer', methods: ['POST'])]
    public function envoyer(
        Request $request,
        #[CurrentUser] Utilisateur $utilisateur,
        DiscussionEquipe $discussion,
        RateLimiterFactoryInterface $messageEquipeLimiter,
    ): Response {
        $equipe = $utilisateur->getEquipe() ?? throw $this->createAccessDeniedException();
        $formulaire = $this->createForm(MessageEquipeType::class);
        $formulaire->handleRequest($request);

        $erreur = null;
        $message = null;
        if (!$formulaire->isSubmitted() || !$formulaire->isValid()) {
            $erreur = $formulaire->isSubmitted()
                ? ($formulaire->getErrors(true)->current()?->getMessage() ?? 'Ton message n\'a pas pu être envoyé.')
                : 'Ton message n\'a pas pu être envoyé.';
        } elseif (!$messageEquipeLimiter->create((string) $utilisateur->getId())->consume()->isAccepted()) {
            $erreur = 'Tu envoies beaucoup de messages. Patiente quelques secondes.';
        } else {
            $message = $discussion->envoyer($equipe, $utilisateur, $formulaire->get('contenu')->getData());
        }

        if ($request->isXmlHttpRequest()) {
            return null === $erreur
                ? $this->json(['id' => $message?->getId()], Response::HTTP_CREATED)
                : new Response($erreur, Response::HTTP_UNPROCESSABLE_ENTITY, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        if (null !== $erreur) {
            $this->addFlash('erreur', $erreur);
        }

        return $this->redirect($this->generateUrl('app_profil_equipe').'#discussion', Response::HTTP_SEE_OTHER);
    }
}
