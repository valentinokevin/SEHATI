<?php
declare(strict_types=1);

namespace App\Integrations\Identity;

use App\Enums\VerificationOutcome;
use InvalidArgumentException;

final readonly class ProviderResult
{
    private function __construct(public VerificationOutcome $outcome, public ?IdentityData $identity) {}
    public static function success(IdentityData $identity): self { return new self(VerificationOutcome::SUCCESS, $identity); }
    public static function failure(VerificationOutcome $outcome): self
    {
        if (!in_array($outcome, [VerificationOutcome::NOT_FOUND, VerificationOutcome::MISMATCH, VerificationOutcome::TIMEOUT, VerificationOutcome::UNAVAILABLE], true)) {
            throw new InvalidArgumentException('Invalid provider failure outcome.');
        }
        return new self($outcome, null);
    }
}
