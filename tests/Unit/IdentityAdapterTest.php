<?php
declare(strict_types=1);
namespace Tests\Unit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\IdentityAdapterChecks;
final class IdentityAdapterTest extends TestCase
{
    public static function scenarios(): iterable
    {
        foreach (array_keys(IdentityAdapterChecks::cases(dirname(__DIR__,2).'/database/fixtures/identity_v1')) as $key) yield $key=>[$key];
    }
    #[DataProvider('scenarios')]
    public function test_identity_adapter_contract(string $key): void
    {
        $checks=IdentityAdapterChecks::cases(dirname(__DIR__,2).'/database/fixtures/identity_v1');
        $checks[$key](static fn($expected,$actual)=>self::assertSame($expected,$actual));
    }
}
