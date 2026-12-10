<?php

namespace App\Security;

use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\Security\Authenticator\OAuth2Authenticator;
use League\OAuth2\Client\Provider\GoogleUser;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

final class GoogleAuthenticator extends OAuth2Authenticator
{
    use TargetPathTrait;

    public const string SESSION_PROFIL = 'inscription_google';

    public function __construct(
        private readonly ClientRegistry $clientRegistry,
        private readonly ConnexionGoogle $connexionGoogle,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function supports(Request $request): ?bool
    {
        return 'app_google_retour' === $request->attributes->get('_route');
    }

    public function authenticate(Request $request): Passport
    {
        $client = $this->clientRegistry->getClient('google');
        $jeton = $this->fetchAccessToken($client);

        return new SelfValidatingPassport(new UserBadge($jeton->getToken(), function () use ($client, $jeton) {
            $googleUser = $client->fetchUserFromToken($jeton);
            \assert($googleUser instanceof GoogleUser);

            return $this->connexionGoogle->utilisateurPour($googleUser);
        }), [new RememberMeBadge()]);
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $cible = $this->getTargetPath($request->getSession(), $firewallName) ?? $this->urlGenerator->generate('app_actus');

        return new RedirectResponse($cible);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        if ($exception instanceof InscriptionGoogleRequise) {
            $request->getSession()->set(self::SESSION_PROFIL, $exception->profil);

            return new RedirectResponse($this->urlGenerator->generate('app_inscription_google'));
        }

        $message = $exception instanceof CustomUserMessageAuthenticationException
            ? $exception->getMessageKey()
            : 'La connexion avec Google n\'a pas abouti. Réessaie.';
        $request->getSession()->getFlashBag()->add('erreur', $message);

        return new RedirectResponse($this->urlGenerator->generate('app_login'));
    }
}
