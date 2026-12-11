<?php

namespace App\Admin;

use App\Repository\EquipeRepository;
use App\Repository\StatistiqueQuotidienneRepository;
use App\Repository\UtilisateurRepository;
use App\Statistiques\Indicateur;

final readonly class StatistiquesInscriptions
{
    private const JOURS_AVANT_SEMAINES = 90;
    private const TRANCHES_AGE = ['Moins de 18 ans', '18 à 20 ans', '21 à 24 ans', '25 à 29 ans', '30 ans et plus'];

    public function __construct(
        private UtilisateurRepository $utilisateurs,
        private EquipeRepository $equipes,
        private StatistiqueQuotidienneRepository $quotidiennes,
    ) {
    }

    public function calculer(Periode $periode, array $courbes, \DateTimeImmutable $maintenant): array
    {
        $depuis = $periode->debut($maintenant);
        $comptes = $this->utilisateurs->compterInscriptions($depuis);
        $ages = $this->utilisateurs->repartitionAges($depuis);

        return [
            'inscrits' => $comptes['inscrits'],
            'confirmes' => $comptes['confirmes'],
            'google' => $comptes['google'],
            'actifs' => $this->utilisateurs->compterActifsDepuis($maintenant->modify('-30 days')),
            'courbe' => $this->courbe($courbes, $depuis, $maintenant),
            'ages' => $this->barres(array_map(static fn (string $tranche): int => $ages[$tranche] ?? 0, array_combine(self::TRANCHES_AGE, self::TRANCHES_AGE))),
            'villes' => $this->barres($this->utilisateurs->villesLesPlusRepresentees($depuis, 8), $comptes['inscrits']),
            'connexions' => $this->barres(['Google' => $comptes['google'], 'E-mail et mot de passe' => $comptes['inscrits'] - $comptes['google']]),
        ];
    }

    private function parJour(Courbe $courbe, ?\DateTimeImmutable $depuis): array
    {
        return match ($courbe) {
            Courbe::Inscriptions => $this->utilisateurs->inscriptionsParJour($depuis),
            Courbe::Connexions => $this->quotidiennes->parJour(Indicateur::Connexions, $depuis),
            Courbe::Desinscriptions => $this->quotidiennes->parJour(Indicateur::Desinscriptions, $depuis),
            Courbe::Equipes => $this->equipes->creationsParJour($depuis),
        };
    }

    private function courbe(array $choisies, ?\DateTimeImmutable $depuis, \DateTimeImmutable $maintenant): array
    {
        $paris = new \DateTimeZone('Europe/Paris');
        $fin = $maintenant->setTimezone($paris)->modify('midnight');
        $donnees = [];
        foreach (Courbe::cases() as $courbe) {
            $donnees[$courbe->value] = $this->parJour($courbe, $depuis);
        }

        $premierJour = min(array_filter(array_map(static fn (array $parJour): ?string => array_key_first($parJour), $donnees)) ?: ['today']);
        $debut = $depuis ?? min($fin->modify('-6 days'), new \DateTimeImmutable($premierJour, $paris));
        $parSemaine = $debut->diff($fin)->days > self::JOURS_AVANT_SEMAINES;

        if ($parSemaine) {
            $debut = $debut->modify('monday this week');
            foreach ($donnees as $cle => $parJour) {
                $parSemaineSerie = [];
                foreach ($parJour as $jour => $nombre) {
                    $semaine = (new \DateTimeImmutable($jour, $paris))->modify('monday this week')->format('Y-m-d');
                    $parSemaineSerie[$semaine] = ($parSemaineSerie[$semaine] ?? 0) + $nombre;
                }
                $donnees[$cle] = $parSemaineSerie;
            }
        }

        $dates = [];
        for ($curseur = $debut; $curseur <= $fin; $curseur = $curseur->modify($parSemaine ? '+1 week' : '+1 day')) {
            $dates[] = $curseur;
        }

        $dernier = \count($dates) - 1;
        $abscisses = array_map(static fn (int $index): float => 0 === $dernier ? 50 : round($index / $dernier * 100, 3), array_keys($dates));
        $valeurs = [];
        foreach (Courbe::cases() as $courbe) {
            $valeurs[$courbe->value] = array_map(static fn (\DateTimeImmutable $date): int => $donnees[$courbe->value][$date->format('Y-m-d')] ?? 0, $dates);
        }

        $maximum = $this->maximumArrondi(max([0, ...array_merge(...array_map(static fn (Courbe $courbe): array => $valeurs[$courbe->value], $choisies))]));
        $series = [];
        foreach ($choisies as $courbe) {
            $trace = implode(' L', array_map(
                static fn (float $x, int $valeur): string => $x.' '.round(100 - $valeur / $maximum * 100, 3),
                $abscisses,
                $valeurs[$courbe->value],
            ));
            $series[] = [
                'courbe' => $courbe,
                'valeurs' => $valeurs[$courbe->value],
                'ordonnees' => array_map(static fn (int $valeur): float => round(100 - $valeur / $maximum * 100, 3), $valeurs[$courbe->value]),
                'ligne' => 'M'.$trace,
                'aire' => 1 === \count($choisies) ? 'M0 100 L'.$trace.' L100 100 Z' : null,
            ];
        }

        $choix = [];
        foreach (Courbe::cases() as $courbe) {
            $active = \in_array($courbe, $choisies, true);
            $choix[] = [
                'courbe' => $courbe,
                'active' => $active,
                'total' => array_sum($valeurs[$courbe->value]),
                'parametre' => Courbe::enRequete(array_values(array_filter(
                    Courbe::cases(),
                    static fn (Courbe $autre): bool => $autre === $courbe ? !$active : \in_array($autre, $choisies, true),
                ))),
            ];
        }

        return [
            'par_semaine' => $parSemaine,
            'dates' => $dates,
            'abscisses' => $abscisses,
            'maximum' => $maximum,
            'series' => $series,
            'choix' => $choix,
        ];
    }

    private function maximumArrondi(int $valeur): int
    {
        if ($valeur <= 4) {
            return 4;
        }

        $ordre = 10 ** (int) floor(log10($valeur));

        foreach ([1, 1.2, 1.6, 2, 3, 4, 5, 6, 8, 10] as $facteur) {
            if ($facteur * $ordre >= $valeur && 0 === (int) round($facteur * $ordre) % 2) {
                return (int) round($facteur * $ordre);
            }
        }

        return 10 * $ordre;
    }

    private function barres(array $valeurs, ?int $total = null): array
    {
        $total ??= array_sum($valeurs);
        $plusGrande = max([1, ...array_values($valeurs)]);
        $barres = [];

        foreach ($valeurs as $libelle => $valeur) {
            $barres[] = [
                'libelle' => (string) $libelle,
                'valeur' => $valeur,
                'part' => 0 === $total ? 0 : (int) round($valeur / $total * 100),
                'largeur' => round($valeur / $plusGrande * 100, 2),
            ];
        }

        return $barres;
    }
}
