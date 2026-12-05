<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Service;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Csrf\{
    CsrfToken,
    CsrfTokenManagerInterface
};

final readonly class CsrfTokenChecker
{
    public const string TOKEN_ID = 'danilovl_scheduler_ui';

    public const string HEADER = 'X-CSRF-Token';

    public function __construct(private ?CsrfTokenManagerInterface $csrfTokenManager = null) {}

    public function isEnabled(): bool
    {
        return $this->csrfTokenManager !== null;
    }

    public function getToken(): ?string
    {
        return $this->csrfTokenManager?->getToken(self::TOKEN_ID)->getValue();
    }

    public function isValid(Request $request): bool
    {
        if ($this->csrfTokenManager === null) {
            return false;
        }

        $value = $request->headers->get(self::HEADER);
        if ($value === null || $value === '') {
            return false;
        }

        $token = new CsrfToken(self::TOKEN_ID, $value);

        return $this->csrfTokenManager->isTokenValid($token);
    }
}
