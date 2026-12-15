<?php

declare(strict_types=1);
namespace Tests\Unit;

use App\Services\Identity\IdentityRules as R;
use PHPUnit\Framework\TestCase;

final class IdentityRulesTest extends TestCase
{
    public function test_exact_absolute_time_boundaries(): void
    {
        $t=R::epoch('2026-12-14T08:00:00+07:00');
        $this->assertSame($t,R::epoch('2026-12-14T01:00:00Z'));
        $this->assertSame('2026-12-14T01:00:00Z',R::stamp($t));
        $this->assertFalse(R::validWindow($t-1,$t,300));
        $this->assertTrue(R::validWindow($t+299,$t,300));
        $this->assertFalse(R::validWindow($t+300,$t,300));
        $this->assertTrue(R::validWindow($t+899,$t,900));
        $this->assertFalse(R::validWindow($t+900,$t,900));
        $this->assertTrue(R::screeningHours($t));
        $this->assertFalse(R::screeningHours($t-1));
        $this->assertTrue(R::screeningHours($t+14399));
        $this->assertFalse(R::screeningHours($t+14400));
        $this->assertFalse(R::screeningHours(R::epoch('2026-12-13T08:00:00+07:00')));
        $this->assertSame('2026-12-14',R::serviceDate(R::epoch('2026-12-13T18:00:00Z')));
    }
    public function test_expiry_preserves_history(): void
    {
        $this->assertNull(R::elapsedState('PENDING',false,899,900));
        $this->assertSame(['status'=>'FAILED','outcome_code'=>'TIMEOUT'],R::elapsedState('PENDING',false,900,900));
        $this->assertSame(['status'=>'EXPIRED'],R::elapsedState('VERIFIED',false,900,900));
        $this->assertNull(R::elapsedState('VERIFIED',true,900,900));
        $this->assertNull(R::elapsedState('FAILED',false,900,900));
        $this->assertNull(R::elapsedState('EXPIRED',false,900,900));
        $this->assertSame('SELF',R::capacity('WARGA_SELF'));
        $this->assertSame('RECORDED_SUBJECT',R::capacity('KADER_RECORDED_SUBJECT'));
        $this->assertSame('GUARDIAN',R::capacity('GUARDIAN'));
        $this->assertSame('GUARDIAN',R::purpose('GUARDIAN'));
        $this->assertSame('IDENTITY',R::purpose('WARGA_SELF'));
        $this->assertSame('identity-demo-v1',R::policy('KADER_RECORDED_SUBJECT'));
    }
}
