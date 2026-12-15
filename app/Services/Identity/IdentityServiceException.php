<?php

declare(strict_types=1);
namespace App\Services\Identity;

/** Safe domain errors only; F2.1.4 maps these to explicit private JSON responses. */
final class IdentityServiceException extends \RuntimeException
{
    public function __construct(public readonly int $httpStatus)
    {
        parent::__construct(match ($httpStatus) {
            401 => 'Authentication required.', 403 => 'Identity context not authorized.',
            409 => 'Identity context or verification is not usable.', 422 => 'Invalid identity request.',
            default => 'Identity processing unavailable.',
        });
    }
}
