<?php

namespace App\Tests\E2E;

use App\Entity\Equipe;
use App\Entity\Utilisateur;
use Symfony\Component\Panther\Client;

final class ActualisationEquipeTest extends E2ETestCase
{
    public function testUnNouveauChefVoitSesDroitsSansRecharger(): void
    {
        $equipe = $this->creerEquipe();
        $chef = $this->creerUtilisateur($equipe);
        $membre = $this->creerUtilisateur($equipe);
        $this->nommerChef($equipe, $chef);
        $client = $this->ouvrirPage($membre);

        self::assertStringNotContainsString('Nommer chef', $this->texte($client, '#membres'));

        $this->nommerChef($equipe, $membre);
        $this->signaler($client, ['membres', 'quitter']);

        $client->waitForElementToContain('#membres', 'Nommer chef', 10);
        self::assertTrue($this->pageConservee($client));
    }

    public function testUnChampEnCoursDeSaisieNEstPasEcrase(): void
    {
        $equipe = $this->creerEquipe();
        $membre = $this->creerUtilisateur($equipe);
        $client = $this->ouvrirPage($membre);
        $saisie = 'Nom en cours '.bin2hex(random_bytes(2));

        $client->executeScript('const champ = document.querySelector("#equipe_nom"); champ.value = arguments[0]; champ.focus();', [$saisie]);
        $this->modifierEquipe($equipe, static fn (Equipe $equipe) => $equipe->setRecrute(true));
        $this->signaler($client, ['entete', 'informations']);

        $client->waitForElementToContain('#entete', 'On recrute', 10);
        self::assertSame($saisie, $client->executeScript('return document.querySelector("#equipe_nom").value;'));
        self::assertTrue($this->pageConservee($client));
    }

    public function testUnExMembreEstRenvoyeVersLaPageSansEquipe(): void
    {
        $equipe = $this->creerEquipe();
        $this->creerUtilisateur($equipe);
        $membre = $this->creerUtilisateur($equipe);
        $client = $this->ouvrirPage($membre);

        $entityManager = $this->baseFraiche();
        $entityManager->find(Utilisateur::class, $membre->getId())?->quitterEquipe();
        $entityManager->flush();
        $this->signaler($client, ['membres']);

        $client->waitFor('form[action$="/profil/equipe/creer"]', 10);
        self::assertFalse($this->pageConservee($client));
    }

    public function testLeRafraichissementDesZonesEstLimite(): void
    {
        $equipe = $this->creerEquipe();
        $membre = $this->creerUtilisateur($equipe);
        $client = $this->ouvrirPage($membre);
        $client->manage()->timeouts()->setScriptTimeout(120);

        $statuts = $client->executeAsyncScript(<<<'JS'
            const terminer = arguments[arguments.length - 1];
            const statuts = [];
            (async () => {
                for (let i = 0; i < 65; i++) {
                    const reponse = await fetch("/profil/equipe/zones?zones=entete");
                    statuts.push(reponse.status);
                }
                terminer(statuts);
            })();
            JS);

        self::assertContains(200, $statuts);
        self::assertContains(429, $statuts);
        self::assertLessThanOrEqual(60, \count(array_filter($statuts, static fn (int $statut) => 200 === $statut)));
    }

    public function testLesZonesNeRenvoientQueCeQuiEstDemande(): void
    {
        $equipe = $this->creerEquipe();
        $membre = $this->creerUtilisateur($equipe);
        $client = $this->ouvrirPage($membre);

        $html = $client->executeAsyncScript(<<<'JS'
            const terminer = arguments[arguments.length - 1];
            fetch("/profil/equipe/zones?zones=membres,inconnue").then((reponse) => reponse.text()).then(terminer);
            JS);

        self::assertStringContainsString('id="membres"', $html);
        self::assertStringNotContainsString('id="documents-liste"', $html);
        self::assertStringNotContainsString('id="informations"', $html);
    }

    private function ouvrirPage(Utilisateur $utilisateur): Client
    {
        $client = $this->navigateur();
        $this->connecter($client, $utilisateur);
        $client->request('GET', '/profil/equipe');
        $client->waitFor('#membres');
        $client->executeScript('window.marqueurE2E = true;');

        return $client;
    }

    private function signaler(Client $client, array $zones): void
    {
        $client->executeScript(
            'window.dispatchEvent(new CustomEvent("equipe:actualisation", {detail: {zones: arguments[0]}}));',
            [$zones],
        );
    }

    private function pageConservee(Client $client): bool
    {
        return true === $client->executeScript('return window.marqueurE2E === true;');
    }

    private function texte(Client $client, string $selecteur): string
    {
        return (string) $client->executeScript('return document.querySelector(arguments[0]).textContent;', [$selecteur]);
    }

    private function nommerChef(Equipe $equipe, Utilisateur $chef): void
    {
        $this->modifierEquipe($equipe, fn (Equipe $equipe) => $equipe->nommerChef($this->entityManager()->find(Utilisateur::class, $chef->getId())));
    }

    private function modifierEquipe(Equipe $equipe, callable $modification): void
    {
        $entityManager = $this->baseFraiche();
        $modification($entityManager->find(Equipe::class, $equipe->getId()));
        $entityManager->flush();
    }
}
