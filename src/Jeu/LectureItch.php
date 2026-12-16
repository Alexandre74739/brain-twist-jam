<?php

namespace App\Jeu;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class LectureItch
{
    private const string MOTIF_PAGE = '#^https://[a-z0-9-]+\.itch\.io/[^/?\#\s]+#i';
    private const string MOTIF_IMAGE = '#^https://img\.itch\.zone/\S+\z#';
    private const int ACCROCHE_MAX = 200;
    private const array TAGS_IGNORES = ['no-ai', 'game-jam'];

    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger,
    ) {}

    public function lirePlusieurs(array $liens): array
    {
        $options = ['timeout' => 5, 'max_duration' => 8, 'max_redirects' => 0, 'headers' => ['Accept-Language' => 'fr,en']];
        $jeux = [];
        $requetes = [];

        foreach (array_unique($liens) as $lien) {
            if (1 !== preg_match(self::MOTIF_PAGE, $lien, $correspondance)) {
                $jeux[$lien] = null;

                continue;
            }

            $requetes[$lien] = [
                $this->httpClient->request('GET', $correspondance[0].'/data.json', $options),
                $this->httpClient->request('GET', $correspondance[0], $options),
            ];
        }

        foreach ($requetes as $lien => [$reponseDonnees, $reponsePage]) {
            try {
                $statut = $reponseDonnees->getStatusCode();

                if ($statut >= 500) {
                    throw new \RuntimeException(\sprintf('itch.io a répondu %d', $statut));
                }
                if (200 !== $statut) {
                    $reponsePage->cancel();
                    $jeux[$lien] = null;

                    continue;
                }

                $donnees = $reponseDonnees->toArray(false);
                $html = 200 === $reponsePage->getStatusCode() ? $reponsePage->getContent(false) : '';
            } catch (ExceptionInterface|\RuntimeException $erreur) {
                $reponseDonnees->cancel();
                $reponsePage->cancel();
                $this->logger->warning('Lecture itch.io impossible pour {lien} : {erreur}', ['lien' => $lien, 'erreur' => $erreur->getMessage()]);

                continue;
            }

            $jeux[$lien] = $this->construire($donnees, $html);
        }

        return $jeux;
    }

    private function construire(array $donnees, string $html): ?JeuItch
    {
        $titre = trim((string) ($donnees['title'] ?? ''));
        if ('' === $titre) {
            return null;
        }

        $document = '' === $html ? null : \Dom\HTMLDocument::createFromString($html, \LIBXML_NOERROR);
        $meta = $this->lireMeta($document);
        $tags = $this->lireTags($document) ?: array_values(array_filter(array_map($this->tag(...), (array) ($donnees['tags'] ?? []))));

        return new JeuItch(
            mb_substr($titre, 0, 120),
            $this->accroche($meta['og:description'] ?? null),
            $this->image($donnees['cover_image'] ?? null),
            \array_slice($tags, 0, JeuItch::TAGS_MAX),
            Genre::depuisTags([...$tags, ...$this->lireGenres($document)]),
        );
    }

    private function lireMeta(?\Dom\HTMLDocument $document): array
    {
        $meta = [];
        foreach ($document?->querySelectorAll('meta[property][content]') ?? [] as $balise) {
            $meta[$balise->getAttribute('property')] ??= $balise->getAttribute('content');
        }

        return $meta;
    }

    private function lireTags(?\Dom\HTMLDocument $document): array
    {
        $tags = [];
        foreach ($document?->querySelectorAll('a[href^="https://itch.io/games/tag-"]') ?? [] as $lien) {
            $slug = substr((string) $lien->getAttribute('href'), \strlen('https://itch.io/games/tag-'));
            $libelle = trim(preg_replace('/\s+/u', ' ', $lien->textContent));

            if (null !== $this->tag($slug) && 1 !== preg_match('/^[a-z\s-]*\z/', $libelle) && mb_strlen($libelle) <= 40) {
                $tags[$libelle] = $libelle;
            }
        }

        return array_values($tags);
    }

    private function lireGenres(?\Dom\HTMLDocument $document): array
    {
        $genres = [];
        foreach ($document?->querySelectorAll('a[href^="https://itch.io/games/genre-"]') ?? [] as $lien) {
            $genres[] = trim($lien->textContent);
        }

        return $genres;
    }

    private function accroche(?string $texte): ?string
    {
        $texte = null === $texte ? '' : trim(preg_replace('/\s+/u', ' ', $texte));

        return '' === $texte ? null : mb_strimwidth($texte, 0, self::ACCROCHE_MAX, '…');
    }

    private function image(mixed $url): ?string
    {
        return \is_string($url) && 1 === preg_match(self::MOTIF_IMAGE, $url) ? $url : null;
    }

    private function tag(mixed $tag): ?string
    {
        if (!\is_string($tag) || \in_array($tag, self::TAGS_IGNORES, true) || 1 !== preg_match('/^[a-z0-9-]{1,40}\z/', $tag)) {
            return null;
        }

        return mb_ucfirst(str_replace('-', ' ', $tag));
    }
}
