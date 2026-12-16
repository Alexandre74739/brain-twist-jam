<?php

namespace App\Controller;

use App\Equipe\NettoyageDocuments;
use App\Jeu\ActualisationJeux;
use App\Profil\PurgeComptes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class TacheController extends AbstractController
{
    public function __construct(
        #[Autowire('%env(CRON_SECRET)%')] private readonly string $secret,
    ) {}

    #[Route('/taches/purger-comptes', name: 'app_tache_purger_comptes', methods: ['GET'])]
    public function purgerComptes(Request $request, PurgeComptes $purgeComptes): JsonResponse
    {
        $this->verifierSecret($request);

        return $this->repondre($purgeComptes->purger());
    }

    #[Route('/taches/nettoyer-documents', name: 'app_tache_nettoyer_documents', methods: ['GET'])]
    public function nettoyerDocuments(Request $request, NettoyageDocuments $nettoyage): JsonResponse
    {
        $this->verifierSecret($request);

        return $this->repondre($nettoyage->nettoyer());
    }

    #[Route('/taches/actualiser-jeux', name: 'app_tache_actualiser_jeux', methods: ['GET'])]
    public function actualiserJeux(Request $request, ActualisationJeux $actualisation): JsonResponse
    {
        $this->verifierSecret($request);

        return $this->repondre($actualisation->actualiserLesPlusAnciens());
    }

    private function verifierSecret(Request $request): void
    {
        if ('' === $this->secret || !hash_equals('Bearer '.$this->secret, (string) $request->headers->get('Authorization'))) {
            throw $this->createNotFoundException();
        }
    }

    private function repondre(mixed $donnees): JsonResponse
    {
        $reponse = $this->json($donnees);
        $reponse->headers->set('Cache-Control', 'no-store, private');

        return $reponse;
    }
}
