<?php

namespace App\Equipe;

use App\Entity\Equipe;
use App\Entity\MessageEquipe;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Twig\Environment;

final readonly class PublicationDiscussion
{
    private const string API = 'https://rest.ably.io';
    private const string CLIENT_SERVEUR = 'serveur';
    private const string CACHE_JETON = 'ably_jeton_serveur';
    private const int DUREE_JETON = 3_600_000;
    private const int MARGE_JETON = 600;

    public function __construct(
        private HttpClientInterface $httpClient,
        private Environment $twig,
        private LoggerInterface $logger,
        private CacheInterface $cache,
        #[Autowire(env: 'ABLY_API_KEY')]
        private string $cleApi,
    ) {}

    public static function canal(Equipe $equipe): string
    {
        return 'equipe:'.$equipe->getId();
    }

    public function estActive(): bool
    {
        return '' !== $this->cleApi;
    }

    public function publier(MessageEquipe $message): void
    {
        if (!$this->estActive()) {
            return;
        }

        $auteurId = $message->getAuteur()?->getId();

        $this->diffuser(self::canal($message->getEquipe()), 'message', [
            'id' => $message->getId(),
            'auteur' => $auteurId,
            'moi' => $this->rendre($message, $auteurId),
            'autre' => $this->rendre($message, 0),
        ]);
    }

    public function diffuser(string $canal, string $nom, array $donnees): void
    {
        if (!$this->estActive()) {
            return;
        }

        try {
            $statut = $this->httpClient->request('POST', self::API.'/channels/'.rawurlencode($canal).'/messages', [
                'auth_bearer' => base64_encode($this->jetonServeur()),
                'timeout' => 3,
                'json' => ['name' => $nom, 'data' => $donnees],
            ])->getStatusCode();

            if ($statut >= 300) {
                if (401 === $statut) {
                    $this->cache->delete(self::CACHE_JETON);
                }
                $this->logger->warning('Publication Ably refusée : statut {statut}', ['statut' => $statut]);
            }
        } catch (ExceptionInterface|\UnexpectedValueException $erreur) {
            $this->logger->warning('Publication Ably impossible : {erreur}', ['erreur' => $erreur->getMessage()]);
        }
    }

    public function jetonAbonnement(string $clientId, string $canal): array
    {
        return $this->cache->get('ably_jeton_'.hash('xxh128', $clientId.'|'.$canal), function (ItemInterface $item) use ($clientId, $canal): array {
            $item->expiresAfter(intdiv(self::DUREE_JETON, 1000) - self::MARGE_JETON);

            return $this->jeton($clientId, [$canal => ['subscribe']]);
        });
    }

    public function jeton(string $clientId, array $capacites, int $dureeMs = self::DUREE_JETON): array
    {
        $nomCle = explode(':', $this->cleApi, 2)[0];

        $donnees = $this->httpClient->request('POST', self::API.'/keys/'.rawurlencode($nomCle).'/requestToken', [
            'auth_basic' => $this->cleApi,
            'timeout' => 3,
            'json' => [
                'keyName' => $nomCle,
                'clientId' => $clientId,
                'capability' => json_encode($capacites, \JSON_THROW_ON_ERROR),
                'ttl' => $dureeMs,
                'timestamp' => (int) (microtime(true) * 1000),
            ],
        ])->toArray();

        if (!isset($donnees['token'])) {
            throw new \UnexpectedValueException('Réponse Ably sans jeton.');
        }

        return $donnees;
    }

    private function jetonServeur(): string
    {
        return $this->cache->get(self::CACHE_JETON, function (ItemInterface $item): string {
            $item->expiresAfter(intdiv(self::DUREE_JETON, 1000) - self::MARGE_JETON);

            return $this->jeton(self::CLIENT_SERVEUR, ['equipe:*' => ['publish']], self::DUREE_JETON)['token'];
        });
    }

    private function rendre(MessageEquipe $message, ?int $lecteurId): string
    {
        return trim($this->twig->render('mon_equipe/_messages.html.twig', [
            'messages' => [$message],
            'lecteur_id' => $lecteurId,
        ]));
    }
}
