<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use League\OAuth2\Client\Provider\GoogleUser;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;

/**
 * Finds or creates the local user for a Google login.
 *
 * Existing users are matched by the Google account ID, or by an email address that Google vouches for.
 */
class SocialUserResolver
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function fromGoogle(GoogleUser $googleUser): User
    {
        $googleId = $googleUser->getId();

        if (!\is_scalar($googleId)) {
            throw new CustomUserMessageAuthenticationException('Google did not return a user ID.');
        }

        $googleId = (string) $googleId;

        $user = $this->userRepository->findOneBy(['googleId' => $googleId]);

        if (null !== $user) {
            return $user;
        }

        $email = (string) $googleUser->getEmail();

        if ('' === $email) {
            throw new CustomUserMessageAuthenticationException('Google did not provide an email address.');
        }

        // Only link to an existing account when Google vouches for the email address.
        // @see https://developers.google.com/identity/gsi/web/guides/verify-google-id-token
        $user = $googleUser->isEmailTrustworthy()
            ? $this->userRepository->findOneBy(['identifier' => $email])
            : null;

        $user ??= new User()->setIdentifier($this->userRepository->getAvailableIdentifier($email));

        return $this->save($user->setGoogleId($googleId));
    }

    private function save(User $user): User
    {
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
