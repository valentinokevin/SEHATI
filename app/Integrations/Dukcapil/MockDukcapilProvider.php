<?php
declare(strict_types=1);
namespace App\Integrations\Dukcapil;
use App\Enums\VerificationOutcome;
use App\Integrations\Identity\{IdentityData,FixtureCase,FixtureRegistry,ProviderResult};
use InvalidArgumentException;
final readonly class MockDukcapilProvider implements DukcapilProvider
{
    public function __construct(private FixtureRegistry $registry) {}
    public function verify(IdentityData $identity, FixtureCase $case): ProviderResult
    {
        $this->registry->requireTrusted($case);
        if ($case->method !== 'MOCK_OCR' || $case->extracted === null || $case->providerBehavior === null
            || !$identity->matches($case->extracted)) throw new InvalidArgumentException('Invalid provider input or fixture context.');
        if ($case->providerBehavior === 'TIMEOUT') return ProviderResult::failure(VerificationOutcome::TIMEOUT);
        if ($case->providerBehavior === 'UNAVAILABLE') return ProviderResult::failure(VerificationOutcome::UNAVAILABLE);
        $reference = $this->registry->referenceFor($identity->syntheticIdentity);
        if ($reference === null) return ProviderResult::failure(VerificationOutcome::NOT_FOUND);
        return $reference->matches($identity) ? ProviderResult::success($reference) : ProviderResult::failure(VerificationOutcome::MISMATCH);
    }
}
