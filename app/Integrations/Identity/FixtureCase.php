<?php
declare(strict_types=1);

namespace App\Integrations\Identity;

/** Only descriptors issued by the same registry are accepted by its adapters. */
final readonly class FixtureCase
{
    public function __construct(
        public string $key,
        public string $subjectRef,
        public string $method,
        public ?IdentityData $extracted,
        public ?string $providerBehavior,
    ) {}
}
