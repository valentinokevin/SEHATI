<?php
declare(strict_types=1);
namespace App\Integrations\Dukcapil;
use App\Integrations\Identity\{IdentityData,FixtureCase,ProviderResult};
interface DukcapilProvider { public function verify(IdentityData $identity, FixtureCase $case): ProviderResult; }
