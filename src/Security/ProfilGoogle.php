<?php

namespace App\Security;

use League\OAuth2\Client\Provider\GoogleUser;

final readonly class ProfilGoogle
{
    public function __construct(
        public string $googleId,
        public string $email,
        public ?string $prenom,
        public ?string $nom,
        public ?string $avatarUrl,
    ) {
    }

    public static function depuis(GoogleUser $googleUser): self
    {
        return new self(
            (string) $googleUser->getId(),
            (string) $googleUser->getEmail(),
            $googleUser->getFirstName(),
            $googleUser->getLastName(),
            str_starts_with((string) $googleUser->getAvatar(), 'https://') ? $googleUser->getAvatar() : null,
        );
    }
}
