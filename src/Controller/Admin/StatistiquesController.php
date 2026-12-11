<?php

namespace App\Controller\Admin;

use App\Admin\Courbe;
use App\Admin\Periode;
use App\Admin\StatistiquesInscriptions;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class StatistiquesController extends AbstractController
{
    #[Route('/admin/statistiques', name: 'app_admin_statistiques', methods: ['GET'])]
    public function index(
        StatistiquesInscriptions $statistiques,
        #[MapQueryParameter] Periode $periode = Periode::Mois,
        #[MapQueryParameter] ?string $courbes = null,
    ): Response {
        $choisies = Courbe::depuisRequete($courbes);

        return $this->render('admin/statistiques/index.html.twig', [
            'periode' => $periode,
            'courbes' => Courbe::enRequete($choisies),
            'stats' => $statistiques->calculer($periode, $choisies, new \DateTimeImmutable()),
        ]);
    }
}
