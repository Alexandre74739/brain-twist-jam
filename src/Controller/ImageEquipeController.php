<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Equipe\ImagesEquipe;
use App\Equipe\TypeImage;
use App\Form\ImageEquipeType;
use App\Repository\ImageEquipeRepository;
use App\Security\Role;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\EnumRequirement;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ImageEquipeController extends AbstractController
{
    #[Route('/profil/equipe/images/{type}', name: 'app_equipe_image', requirements: ['type' => new EnumRequirement(TypeImage::class)], methods: ['POST'])]
    #[IsGranted(Role::PARTICIPANT)]
    public function changer(
        TypeImage $type,
        Request $request,
        #[CurrentUser] Utilisateur $utilisateur,
        FormFactoryInterface $formFactory,
        ImagesEquipe $images,
        RateLimiterFactoryInterface $modificationEquipeLimiter,
    ): Response {
        $equipe = $utilisateur->getEquipe() ?? throw $this->createNotFoundException();
        if (!$modificationEquipeLimiter->create((string) $utilisateur->getId())->consume()->isAccepted()) {
            return $this->limiteAtteinte();
        }
        $formulaire = $formFactory->createNamed($type->value, ImageEquipeType::class, options: ['type_image' => $type]);
        $formulaire->handleRequest($request);

        if (!$formulaire->isSubmitted()) {
            $this->addFlash('erreur', 'Ton image est trop lourde pour être envoyée.');
        } elseif ($formulaire->isValid()) {
            if ($images->remplacer($equipe, $type, $formulaire->get('image')->getData())) {
                $this->addFlash('succes', TypeImage::Logo === $type ? 'Le logo de l\'équipe est à jour.' : 'La bannière de l\'équipe est à jour.');
            } else {
                $this->addFlash('erreur', 'Impossible de lire cette image. Essaie avec une autre.');
            }
        } else {
            foreach ($formulaire->getErrors(true) as $erreur) {
                $this->addFlash('erreur', $erreur->getMessage());
            }
        }

        return $this->redirect($this->generateUrl('app_profil_equipe').'#informations', Response::HTTP_SEE_OTHER);
    }

    #[Route('/profil/equipe/images/{type}/supprimer', name: 'app_equipe_image_supprimer', requirements: ['type' => new EnumRequirement(TypeImage::class)], methods: ['POST'])]
    #[IsGranted(Role::PARTICIPANT)]
    #[IsCsrfTokenValid('supprimer-image-equipe', tokenKey: '_token')]
    public function supprimer(TypeImage $type, #[CurrentUser] Utilisateur $utilisateur, ImagesEquipe $images, RateLimiterFactoryInterface $modificationEquipeLimiter): Response
    {
        $equipe = $utilisateur->getEquipe() ?? throw $this->createNotFoundException();
        if (!$modificationEquipeLimiter->create((string) $utilisateur->getId())->consume()->isAccepted()) {
            return $this->limiteAtteinte();
        }
        $images->supprimer($equipe, $type);
        $this->addFlash('succes', TypeImage::Logo === $type ? 'Le logo de l\'équipe a été supprimé.' : 'La bannière de l\'équipe a été supprimée.');

        return $this->redirect($this->generateUrl('app_profil_equipe').'#informations', Response::HTTP_SEE_OTHER);
    }

    #[Route('/equipes/{id}/images/{type}', name: 'app_equipe_image_afficher', requirements: ['id' => Requirement::DIGITS, 'type' => new EnumRequirement(TypeImage::class)], methods: ['GET'])]
    public function afficher(int $id, TypeImage $type, ImageEquipeRepository $imagesEquipe): Response
    {
        $image = $imagesEquipe->trouverPour($id, $type) ?? throw $this->createNotFoundException();

        $reponse = new Response($image->getContenu(), Response::HTTP_OK, [
            'Content-Type' => $image->getTypeMime(),
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $reponse->setPrivate();
        $reponse->setMaxAge(31536000);
        $reponse->setImmutable();

        return $reponse;
    }

    private function limiteAtteinte(): Response
    {
        $this->addFlash('erreur', MonEquipeController::MESSAGE_LIMITE);

        return $this->redirect($this->generateUrl('app_profil_equipe').'#informations', Response::HTTP_SEE_OTHER);
    }
}
