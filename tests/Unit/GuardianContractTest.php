<?php
declare(strict_types=1);
namespace Tests\Unit;

use App\Enums\Role;
use App\Http\Requests\IdentityApiInput;
use App\Integrations\Identity\FixtureRegistry;
use App\Services\Auth\SyntheticNik;
use App\Services\Identity\IdentityServiceException;
use PHPUnit\Framework\TestCase;

final class GuardianContractTest extends TestCase
{
    public function test_guardian_catalog_does_not_expand_login_eligibility(): void
    {
        $r=FixtureRegistry::fromDirectory(dirname(__DIR__,2).'/database/fixtures/identity_v1');
        $c=$r->authorization->subject('C01');
        $this->assertSame('P01',$c['guardian_subject_ref']);$this->assertSame('0000000000000201',$c['child_identity']['synthetic_identity']);
        $this->assertTrue($r->authorization->allows('C01','GUARDIAN','warga@example.test',Role::WARGA,'MOTHER'));
        $this->assertFalse($r->authorization->allows('C01','GUARDIAN','guardian-f2@example.test',Role::WARGA,'MOTHER'));
        $this->assertFalse(SyntheticNik::isEligible('0000000000000201',false));$this->assertFalse(SyntheticNik::isEligible('0000000000000201',true));
        $this->assertNull($r->referenceFor('0000000000000201'));
    }
    public function test_new_and_historical_parser_contracts_remain_separate(): void
    {
        $id='cad13cbe-b14b-5546-8ffe-ef2af2e3aa61';
        $a=IdentityApiInput::parse('guardian.complete','application/json',json_encode(['context_id'=>$id,'confirmed'=>true],JSON_THROW_ON_ERROR));
        $this->assertSame(['context_id'=>$id,'confirmed'=>true],$a);
        $cases=[['guardian.complete','{"context_id":"'.$id.'","confirmed":true,"confirmed":false}',422],
            ['guardian.complete','{"context_id":"'.$id.'","confirmed":"true"}',422],
            ['guardian.reserve','{"kiosk_id":1,"subject_ref":"C01","participant_user_id":1}',422],
            ['reserve','{"kiosk_id":1,"mode":"GUARDIAN","subject_ref":"C01","participant_user_id":1}',422],
            ['consent','{"context_id":"'.$id.'","accepted":true,"policy_version":"guardian-demo-v1"}',422],
            ['guardian.withdraw','{"reason":"RELATIONSHIP_INVALID"}',422]];
        foreach($cases as [$op,$raw,$status]){try{IdentityApiInput::parse($op,'application/json',$raw);$this->fail('Invalid request accepted: '.$op);}catch(IdentityServiceException $e){$this->assertSame($status,$e->httpStatus);}}
    }
}
