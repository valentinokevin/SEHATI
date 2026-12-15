<?php

declare(strict_types=1);
namespace Tests\Unit;

use App\Http\Requests\IdentityApiInput;
use App\Services\Identity\IdentityServiceException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\IdentityApiInputCases;

final class IdentityApiInputTest extends TestCase
{
    public static function cases(): array { return IdentityApiInputCases::cases(); }
    #[DataProvider('cases')]
    public function test_identity_payload_contract(string $operation,string $type,string $raw,bool $query,array|int $expected): void
    {
        try {$actual=IdentityApiInput::parse($operation,$type,$raw,$query);}
        catch (IdentityServiceException $e) {$actual=$e->httpStatus;}
        $this->assertSame($expected,$actual);
    }
}
