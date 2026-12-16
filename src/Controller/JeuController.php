<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Jeu\FiltreJeux;
use App\Repository\CommentaireEquipeRepository;
use App\Repository\EquipeRepository;
use App\Repository\ReactionEquipeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class JeuController extends AbstractController
{
    public const int PAR_PAGE = 16;

    #[Route('/jeux', name: 'app_jeux', methods: ['GET'])]
    public function index(
        EquipeRepository $equipes,
        CommentaireEquipeRepository $commentaires,
        ReactionEquipeRepository $reactions,
        #[CurrentUser] Utilisateur $utilisateur,
        #[MapQueryString] FiltreJeux $filtre = new FiltreJeux(),
    ): Response {
        $resultat = $equipes->rechercherJeux($filtre, self::PAR_PAGE);
        $pages = max(1, (int) ceil($resultat['total'] / self::PAR_PAGE));

        if ($filtre->page > $pages) {
            return $this->redirectToRoute('app_jeux', $filtre->parametres($pages));
        }

        $selection = $filtre->estActif() ? [] : $equipes->listerJeuxMisEnAvant();

        return $this->render('jeu/index.html.twig', [
            'filtre' => $filtre,
            'selection' => $selection,
            'jeux' => $resultat['equipes'],
            'total' => $resultat['total'],
            'pages' => $pages,
            'commentaires' => $commentaires->compterParEquipe([...$selection, ...$resultat['equipes']]),
            'reactions' => $reactions->resumerPour([...$selection, ...$resultat['equipes']], $utilisateur),
            'commentees' => $commentaires->equipesCommenteesPar([...$selection, ...$resultat['equipes']], $utilisateur),
        ]);
    }
}
