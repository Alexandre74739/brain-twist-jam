<?php

namespace App\Controller;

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
        if ('' === $this->secret || !hash_equals('Bearer '.$this->secret, (string) $request->headers->get('Authorization'))) {
            throw $this->createNotFoundException();
        }

        $reponse = $this->json($purgeComptes->purger());
        $reponse->headers->set('Cache-Control', 'no-store, private');

        return $reponse;
    }
}
