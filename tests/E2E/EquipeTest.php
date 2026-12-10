<?php

namespace App\Tests\E2E;

use App\Entity\MessageEquipe;
use App\Entity\Utilisateur;

final class EquipeTest extends E2ETestCase
{
    public function testAccepterUneInvitationFaitRejoindreLEquipe(): void
    {
        $equipe = $this->creerEquipe();
        $capitaine = $this->creerUtilisateur($equipe);
        $recrue = $this->creerUtilisateur();
        $this->inviter($equipe, $capitaine, $recrue);
        $client = $this->navigateur();

        $this->connecter($client, $recrue);
        $client->request('GET', '/profil/equipe');
        $client->waitFor('form[action$="/accepter"]');
        $client->submitForm('Rejoindre');
        $client->waitFor('#equipe-titre');

        self::assertSame($equipe->getNom(), trim($client->executeScript('return document.querySelector("#equipe-titre").textContent;')));
        self::assertSelectorTextContains('main', '2/4 membres');

        $recrueEnBase = $this->baseFraiche()->find(Utilisateur::class, $recrue->getId());
        self::assertSame($equipe->getId(), $recrueEnBase?->getEquipe()?->getId());
    }

    public function testUnMessageEnvoyeApparaitChezLesCoequipiers(): void
    {
        $equipe = $this->creerEquipe();
        $auteur = $this->creerUtilisateur($equipe);
        $lecteur = $this->creerUtilisateur($equipe);
        $texte = 'Message E2E '.bin2hex(random_bytes(3));

        $clientLecteur = $this->navigateur();
        $this->connecter($clientLecteur, $lecteur);
        $clientLecteur->request('GET', '/profil/equipe');
        $clientLecteur->waitFor('[data-discussion-target="liste"]');

        $clientAuteur = $this->autreNavigateur();
        $this->connecter($clientAuteur, $auteur);
        $clientAuteur->request('GET', '/profil/equipe');
        $clientAuteur->waitFor('[data-discussion-target="champ"]');
        $clientAuteur->getCrawler()->filter('[data-discussion-target="champ"]')->sendKeys($texte);
        $clientAuteur->getCrawler()->filter('[data-discussion-target="bouton"]')->click();

        $clientAuteur->waitForElementToContain('[data-discussion-target="liste"]', $texte, 15);
        $clientLecteur->waitForElementToContain('[data-discussion-target="liste"]', $texte, 20);

        $message = $this->baseFraiche()->getRepository(MessageEquipe::class)->findOneBy(['contenu' => $texte]);
        self::assertNotNull($message);
        self::assertSame($auteur->getId(), $message->getAuteur()?->getId());
    }
}
