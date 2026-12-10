<?php

namespace App\Tests\Unitaire\Equipe;

use App\Entity\Equipe;
use App\Equipe\ActualisationEquipe;
use App\Equipe\PublicationDiscussion;
use App\Equipe\ZoneEquipe;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class ActualisationEquipeTest extends TestCase
{
    private array $publications = [];

    public function testRienNEstEnvoyeAvantLaFinDeLaRequete(): void
    {
        $client = $this->client();
        (new ActualisationEquipe($this->publication($client)))->signaler($this->equipe(1), ZoneEquipe::Membres);

        self::assertSame(0, $client->getRequestsCount());
    }

    public function testLesSignauxDUneEquipeSontRegroupesEnUnSeulMessage(): void
    {
        $actualisation = new ActualisationEquipe($this->publication($this->client()));
        $equipe = $this->equipe(3);

        $actualisation->signaler($equipe, ZoneEquipe::Membres, ZoneEquipe::Quitter);
        $actualisation->signaler($equipe, ZoneEquipe::Membres, ZoneEquipe::Entete);
        $actualisation->diffuser();

        self::assertSame([
            ['equipe%3A3', ['name' => 'actualisation', 'data' => ['zones' => ['membres', 'quitter', 'entete']]]],
        ], $this->publications);
    }

    public function testChaqueEquipeRecoitSonPropreMessage(): void
    {
        $actualisation = new ActualisationEquipe($this->publication($this->client()));

        $actualisation->signaler($this->equipe(1), ZoneEquipe::Documents);
        $actualisation->signaler($this->equipe(2), ZoneEquipe::Inviter);
        $actualisation->diffuser();

        self::assertSame(['equipe%3A1', 'equipe%3A2'], array_column($this->publications, 0));
    }

    public function testLesSignauxNeSontEnvoyesQuUneFois(): void
    {
        $actualisation = new ActualisationEquipe($this->publication($this->client()));

        $actualisation->signaler($this->equipe(1), ZoneEquipe::Documents);
        $actualisation->diffuser();
        $actualisation->diffuser();

        self::assertCount(1, $this->publications);
    }

    public function testUneEquipeSansIdentifiantEstIgnoree(): void
    {
        $actualisation = new ActualisationEquipe($this->publication($this->client()));

        $actualisation->signaler(new Equipe(), ZoneEquipe::Membres);
        $actualisation->diffuser();

        self::assertSame([], $this->publications);
    }

    public function testSansCleAblyRienNEstEnvoye(): void
    {
        $client = $this->client();
        $actualisation = new ActualisationEquipe($this->publication($client, ''));

        $actualisation->signaler($this->equipe(1), ZoneEquipe::Membres);
        $actualisation->diffuser();

        self::assertSame(0, $client->getRequestsCount());
    }

    public function testLaReinitialisationOublieLesSignauxEnAttente(): void
    {
        $actualisation = new ActualisationEquipe($this->publication($this->client()));

        $actualisation->signaler($this->equipe(1), ZoneEquipe::Membres);
        $actualisation->reset();
        $actualisation->diffuser();

        self::assertSame([], $this->publications);
    }

    private function client(): MockHttpClient
    {
        return new MockHttpClient(function (string $methode, string $url, array $options) {
            if (str_ends_with($url, '/requestToken')) {
                return new JsonMockResponse(['token' => 'jeton-serveur']);
            }

            $this->publications[] = [
                substr($url, \strlen('https://rest.ably.io/channels/'), -\strlen('/messages')),
                json_decode($options['body'], true),
            ];

            return new MockResponse('{}', ['http_code' => 201]);
        });
    }

    private function publication(MockHttpClient $client, string $cle = 'appli.cle:secret'): PublicationDiscussion
    {
        return new PublicationDiscussion($client, new Environment(new ArrayLoader()), new NullLogger(), new ArrayAdapter(), $cle);
    }

    private function equipe(int $id): Equipe
    {
        $equipe = new Equipe();
        (new \ReflectionProperty(Equipe::class, 'id'))->setValue($equipe, $id);

        return $equipe;
    }
}
