<?php

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\RememberMe\RememberMeDetails;
use Symfony\Component\Security\Http\RememberMe\RememberMeHandlerInterface;
use Symfony\Component\Security\Http\RememberMe\ResponseListener;

#[AsDecorator('security.authenticator.remember_me_handler.main')]
final readonly class ConnexionPersistante implements RememberMeHandlerInterface
{
    public function __construct(
        #[AutowireDecorated] private RememberMeHandlerInterface $inner,
        private RequestStack $requestStack,
    ) {
    }

    public function createRememberMeCookie(UserInterface $user): void
    {
        $this->inner->createRememberMeCookie($user);
    }

    public function consumeRememberMeCookie(RememberMeDetails $rememberMeDetails): UserInterface
    {
        $user = $this->inner->consumeRememberMeCookie($rememberMeDetails);
        $this->requestStack->getMainRequest()?->attributes->remove(ResponseListener::COOKIE_ATTR_NAME);

        return $user;
    }

    public function clearRememberMeCookie(): void
    {
        $this->inner->clearRememberMeCookie();
    }
}
