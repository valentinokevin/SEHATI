<?php

declare(strict_types=1);

namespace Tests\Unit\EWS;

use App\Integrations\Identity\{FixtureRegistry, IdentityData};
use App\Services\Auth\SyntheticNik;
use Tests\TestCase;

final class BrowserFixtureIsolationTest extends TestCase
{
    public function test_browser_only_identity_is_absent_from_normal_canonical_enrollment(): void
    {
        $fixture = json_decode(file_get_contents(base_path('tests/Browser/fixtures/p02-adult.json')), true, 8, JSON_THROW_ON_ERROR);
        $identity = $fixture['identity']['synthetic_identity'];
        $registry = FixtureRegistry::fromDirectory(database_path('fixtures/identity_v1'));
        self::assertNull($registry->referenceFor(SyntheticNik::SCENARIOS['P02'])->birthDate);
        self::assertNull($registry->referenceFor($identity));
        self::assertArrayNotHasKey($fixture['subject_ref'], SyntheticNik::SCENARIOS);
        self::assertFalse(SyntheticNik::isEligible($identity,false));
        $this->expectException(\InvalidArgumentException::class);
        IdentityData::fromArray($fixture['identity']);
    }
}
