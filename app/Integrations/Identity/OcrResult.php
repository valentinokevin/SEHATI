<?php
declare(strict_types=1);

namespace App\Integrations\Identity;

use App\Enums\VerificationOutcome;

final readonly class OcrResult
{
    private function __construct(public VerificationOutcome $outcome, public ?IdentityData $identity) {}
    public static function success(IdentityData $identity): self { return new self(VerificationOutcome::SUCCESS, $identity); }
    public static function failure(): self { return new self(VerificationOutcome::OCR_FAILED, null); }
}
