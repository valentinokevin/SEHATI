<?php
declare(strict_types=1);
namespace Tests\Support;

use App\Enums\{Role,VerificationOutcome as Outcome};
use App\Integrations\Identity\{CatalogFormat,FixtureCase,FixtureRegistry,IdentityData,ProviderResult};
use App\Integrations\OCR\MockOcrProvider;
use App\Integrations\Dukcapil\MockDukcapilProvider;
use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;

/** Shared pure-PHP checks run unchanged in PHPUnit and the external standalone runner. */
final class IdentityAdapterChecks
{
    public static function cases(string $directory): array
    {
        $load = static fn()=>FixtureRegistry::fromDirectory($directory, new DateTimeImmutable('2026-12-12T12:00:00+07:00'));
        $rows = static fn(string $f)=>CatalogFormat::rows($directory,$f.'.json');
        $base = static fn()=>[$rows('ocr_cases'),$rows('dukcapil_reference'),$rows('provider_behavior'),$rows('authorization')];
        $make = static fn(array $a)=>new FixtureRegistry(...$a);
        $reject = static function(callable $assert, callable $fn): void {
            try { $fn(); } catch (InvalidArgumentException $e) { $assert(true,true); return; }
            $assert(true,false);
        };
        $tests=[];
        foreach (['P01_OK'=>['Siti Aminah','1968-05-12','F'], 'P02_OK'=>['Warga Demo Hijau',null,'F'], 'P03_OK'=>['Sugeno',null,'M'], 'A01_OK'=>['Demo Adult A01','1990-01-15','F']] as $key=>$expected) {
            $tests['IV01_IV05_'.$key]=static function(callable $a) use($load,$key,$expected): void {
                $r=$load(); $c=$r->resolve($key); $ocr=new MockOcrProvider($r); $provider=new MockDukcapilProvider($r);
                $x=$ocr->extract($c); $y=$ocr->extract($c);
                $a(Outcome::SUCCESS,$x->outcome); $a($x->identity,$y->identity);
                $a($expected,[$x->identity->name,$x->identity->birthDate,$x->identity->sex]);
                $p=$provider->verify($x->identity,$c); $a(Outcome::SUCCESS,$p->outcome);
                $a(true,$p->identity->matches($x->identity)); $a(false,$p->identity===$x->identity);
                $a($p->identity,$provider->verify($x->identity,$c)->identity);
            };
        }
        foreach (['P01_NOT_FOUND'=>Outcome::NOT_FOUND,'P01_MISMATCH'=>Outcome::MISMATCH,'P01_TIMEOUT'=>Outcome::TIMEOUT,'P01_UNAVAILABLE'=>Outcome::UNAVAILABLE] as $key=>$expected) {
            $tests['provider_'.$key]=static function(callable $a) use($load,$key,$expected): void {
                $r=$load();$c=$r->resolve($key);$x=(new MockOcrProvider($r))->extract($c);
                $a(Outcome::SUCCESS,$x->outcome);$p=new MockDukcapilProvider($r);
                for($i=0;$i<2;$i++){ $y=$p->verify($x->identity,$c);$a($expected,$y->outcome);$a(null,$y->identity); }
                if($expected===Outcome::NOT_FOUND)$a(null,$r->referenceFor($x->identity->syntheticIdentity));
                if($expected===Outcome::MISMATCH){$ref=$r->referenceFor($x->identity->syntheticIdentity);$a($ref->syntheticIdentity,$x->identity->syntheticIdentity);$a(false,$ref->matches($x->identity));}
            };
        }
        $tests['IV04_failed_OCR_stops_test_pipeline']=static function(callable $a)use($load,$reject):void{
            $r=$load();$c=$r->resolve('P01_NO_TEXT');$x=(new MockOcrProvider($r))->extract($c);$calls=0;
            // Test-only caller spy; real orchestration is F2.1.3.
            $providerSpy=static function()use(&$calls){++$calls;};
            if($x->outcome===Outcome::SUCCESS)$providerSpy();
            $a(Outcome::OCR_FAILED,$x->outcome);$a(null,$x->identity);$a(0,$calls);$a(null,$c->providerBehavior);
            $reject($a,fn()=>(new MockDukcapilProvider($r))->verify($r->resolve('P01_OK')->extracted,$c));
        };
        foreach ([null,1,[],true,'','p01_ok','P01_OK ','../P01_OK','1234567890123456','UNKNOWN_CASE',str_repeat('A',65)] as $i=>$bad) {
            $tests['IV02_IV03_bad_key_'.$i]=static function(callable $a)use($load,$reject,$bad):void{$r=$load();$reject($a,fn()=>$r->resolve($bad));};
        }
        $tests['untrusted_case_and_cross_subject_input']=static function(callable $a)use($load,$reject):void{
            $r=$load();$c=$r->resolve('P01_OK');$other=$load();$ocr=new MockOcrProvider($r);$p=new MockDukcapilProvider($r);
            $reject($a,fn()=>$ocr->extract($other->resolve('P01_OK')));
            $reject($a,fn()=>$ocr->extract(new FixtureCase($c->key,$c->subjectRef,$c->method,$c->extracted,$c->providerBehavior)));
            $reject($a,fn()=>$p->verify($r->resolve('P02_OK')->extracted,$c));
            $reject($a,fn()=>$p->verify($c->extracted,$other->resolve('P01_OK')));
        };
        $tests['guardian_descriptor_not_OCR_or_provider']=static function(callable $a)use($load,$reject):void{
            $r=$load();$c=$r->resolve('C01_GUARDIAN');$a('GUARDIAN',$c->method);$a(null,$c->extracted);$a(null,$c->providerBehavior);
            $reject($a,fn()=>(new MockOcrProvider($r))->extract($c));
            $reject($a,fn()=>(new MockDukcapilProvider($r))->verify($r->resolve('P01_OK')->extracted,$c));
        };
        $tests['synthetic_eligibility_matrix_not_authentication']=static function(callable $a)use($load):void{
            $r=$load()->authorization;
            $a(true,$r->allows('P01','WARGA_SELF','warga@example.test',Role::WARGA));
            $a(false,$r->allows('P02','WARGA_SELF','warga@example.test',Role::WARGA));
            $a(true,$r->allows('P02','WARGA_SELF','warga-p02@example.test',Role::WARGA));
            $a(false,$r->allows('P01','WARGA_SELF','warga@example.test',Role::DOKTER));
            $a(true,$r->allows('A01','KADER_RECORDED_SUBJECT','kader@example.test',Role::KADER));
            $a(false,$r->allows('P01','KADER_RECORDED_SUBJECT','kader@example.test',Role::KADER));
            $a(true,$r->allows('C01','GUARDIAN','guardian-f2@example.test',Role::WARGA,'MOTHER'));
            $a(false,$r->allows('C01','GUARDIAN','guardian-f2@example.test',Role::WARGA,'FATHER'));
            $a(false,$r->allows('C01','GUARDIAN','warga@example.test',Role::WARGA,'MOTHER'));
            $a(false,$r->allows('C01','GUARDIAN','guardian-f2@example.test',Role::KADER,'MOTHER'));
            $a(false,$r->allows('UNKNOWN','WARGA_SELF','warga@example.test',Role::WARGA));
            $a('0000000000000201',$r->subject('C01')['synthetic_identity']);
            $a('2019-05-01',$r->subject('C01')['guardian_identity']['birth_date']);
            $a(null,$r->subject('P01')['guardian_identity']);
        };
        $tests['typed_result_invariant']=static function(callable $a)use($reject):void{
            $reject($a,fn()=>ProviderResult::failure(Outcome::SUCCESS));
            $reject($a,fn()=>ProviderResult::failure(Outcome::OCR_FAILED));
            $a(null,ProviderResult::failure(Outcome::TIMEOUT)->identity);
        };
        $canonical=['synthetic_identity'=>'0000000000000001','name'=>'Siti Aminah','birth_date'=>'1968-05-12','sex'=>'F'];
        foreach ([['synthetic_identity'=>'1234567890123456'],['name'=>"Name\nInjected"],['name'=>' '],['name'=>str_repeat('A',256)],['birth_date'=>'2026-02-30'],['birth_date'=>'2099-01-01'],['birth_date'=>'0000-01-01'],['sex'=>'X'],['sex'=>false],['birth_date'=>123],['role'=>'WARGA'],['name'=>"\xFF"]] as $i=>$change){
            $tests['identity_format_reject_'.$i]=static function(callable $a)use($reject,$canonical,$change):void{$reject($a,fn()=>IdentityData::fromArray(array_replace($canonical,$change),new DateTimeImmutable('2026-12-12T12:00:00+07:00')));};
        }
        $tests['identity_normalization_and_null_equivalence']=static function(callable $a)use($canonical):void{
            $data=IdentityData::fromArray($canonical);$a(true,$data->matches(IdentityData::fromArray(array_replace($canonical,['name'=>' Siti Aminah ']))));
            $a(false,$data->matches(IdentityData::fromArray(array_replace($canonical,['birth_date'=>null]))));
            $a(false,$data->matches(IdentityData::fromArray(array_replace($canonical,['sex'=>null]))));
            $a(false,$data->matches(IdentityData::fromArray(array_replace($canonical,['name'=>'siti aminah']))));
            $a(null,IdentityData::fromArray(array_replace($canonical,['birth_date'=>null]))->birthDate);
        };
        $mutations=[
            'duplicate_case'=>static function(&$d){$d[0][]=$d[0][0];},
            'duplicate_reference'=>static function(&$d){$d[1][]=$d[1][0];},
            'duplicate_behavior'=>static function(&$d){$d[2][]=$d[2][0];},
            'duplicate_subject'=>static function(&$d){$d[3][]=$d[3][0];},
            'unknown_case_field'=>static function(&$d){$d[0][0]['status']='VERIFIED';},
            'missing_ref'=>static function(&$d){array_shift($d[1]);},
            'unknown_subject'=>static function(&$d){$d[0][0]['subject_ref']='UNKNOWN';},
            'cross_subject_identity'=>static function(&$d){$d[0][0]['extracted']=$d[0][1]['extracted'];},
            'invalid_provider_behavior'=>static function(&$d){$d[2][0]['behavior']='SUCCESS';},
            'missing_behavior'=>static function(&$d){array_shift($d[2]);},
            'orphan_behavior'=>static function(&$d){$d[2][]=['case_key'=>'ORPHAN','behavior'=>'LOOKUP'];},
            'real_email'=>static function(&$d){$d[3][0]['account_alias']='not-fixture@example.invalid';},
            'duplicate_identity'=>static function(&$d){$d[3][1]['synthetic_identity']=$d[3][0]['synthetic_identity'];},
            'invalid_relation'=>static function(&$d){$d[3][4]['relationship']='FATHER';},
            'child_id_mismatch'=>static function(&$d){$d[3][4]['guardian_identity']['synthetic_identity']='0000000000000001';},
            'child_missing'=>static function(&$d){$d[3][4]['guardian_identity']=null;},
            'guardian_OCR'=>static function(&$d){$d[0][9]['method']='MOCK_OCR';},
            'real_looking_identity'=>static function(&$d){$d[0][0]['extracted']['synthetic_identity']='1234567890123456';},
            'ocr_failed_provider'=>static function(&$d){$d[2][]=['case_key'=>'P01_NO_TEXT','behavior'=>'LOOKUP'];},
            'unknown_reference_field'=>static function(&$d){$d[1][0]['role']='WARGA';},
            'unknown_authorization_field'=>static function(&$d){$d[3][0]['approved']=true;},
        ];
        foreach($mutations as $key=>$mutate){$tests['IV03_catalog_'.$key]=static function(callable $a)use($base,$make,$mutate,$reject):void{$d=$base();$mutate($d);$reject($a,fn()=>$make($d));};}
        foreach (['bad_json','bad_version','duplicate_member','missing_file','wrong_mode','unknown_metadata'] as $kind) {
            $tests['IV03_file_'.$kind]=static function(callable $a)use($directory,$kind):void{
                $temp=sys_get_temp_dir().'/sehati-identity-'.bin2hex(random_bytes(12));
                if(!mkdir($temp,0700))throw new RuntimeException('Temporary fixture directory unavailable.');
                $file=$temp.'/ocr_cases.json';
                try {
                    $raw=file_get_contents($directory.'/ocr_cases.json');
                    if($raw===false)throw new RuntimeException('Fixture source unavailable.');
                    if($kind!=='missing_file'){
                        $raw=match($kind){
                            'bad_json'=>'{',
                            'bad_version'=>str_replace('F2-R1-v2','F2.1.2-v2',$raw),
                            'duplicate_member'=>str_replace('"simulated": true,','"simulated": false, "simulated": true,',$raw),
                            'wrong_mode'=>str_replace('fixture_only','live',$raw),
                            'unknown_metadata'=>str_replace('"simulated": true,','"extra": true, "simulated": true,',$raw),
                            default=>throw new RuntimeException('Unknown parser test.'),
                        };
                        if(file_put_contents($file,$raw)===false)throw new RuntimeException('Temporary fixture write failed.');
                    }
                    $caught=false;
                    try{CatalogFormat::rows($temp,'ocr_cases.json');}catch(InvalidArgumentException|RuntimeException|\JsonException $e){$caught=true;}
                    $a(true,$caught);
                }finally{if(is_file($file))unlink($file);rmdir($temp);}
            };
        }
        // Demonstrate the result depends on the independent reference, not a hard-coded case outcome.
        $tests['IV07_reference_change_alters_result']=static function(callable $a)use($base,$make):void{
            $d=$base();$d[1][0]['identity']['name']='Demo Reference Changed';$r=$make($d);$c=$r->resolve('P01_OK');
            $a(Outcome::MISMATCH,(new MockDukcapilProvider($r))->verify((new MockOcrProvider($r))->extract($c)->identity,$c)->outcome);
        };
        // R1 recovery: preserve the accepted login boundary independently of fixture eligibility.
        $tests['R1_login_catalog_boundary']=static function(callable $a)use($load,$reject):void{
            $registry=$load();
            $expected=['P01'=>'0000000000000001','P02'=>'0000000000000002','P03'=>'0000000000000003'];
            $a($expected,\App\Services\Auth\SyntheticNik::SCENARIOS);
            $a($expected,\Database\Seeders\SyntheticLoginIdentity::SCENARIOS);
            foreach($expected as $subject=>$id){
                $a($id,$registry->authorization->subject($subject)['synthetic_identity']);
                $a(true,\App\Services\Auth\SyntheticNik::isEligible($id,false));
                $a(true,\App\Services\Auth\SyntheticNik::isEligible($id,true));
            }
            foreach(['0000000000000101','0000000000000201','0000000000000099','0000000000000004','1234567890123456','SEHATI-FIXTURE-P01','0000000000000001 '] as $bad){
                $a(false,\App\Services\Auth\SyntheticNik::isEligible($bad,false));
                $a(false,\App\Services\Auth\SyntheticNik::isEligible($bad,true));
            }
            $factory='0000009000000001';
            $a(true,\App\Services\Auth\SyntheticNik::isEligible($factory,true));
            $a(false,\App\Services\Auth\SyntheticNik::isEligible($factory,false));
            $reject($a,fn()=>IdentityData::fromArray(['synthetic_identity'=>$factory,'name'=>'Demo','birth_date'=>null,'sex'=>null]));
            $a('0000000000000099',$registry->resolve('P01_NOT_FOUND')->extracted->syntheticIdentity);
            $a(null,$registry->referenceFor('0000000000000099'));
            $a(null,$registry->referenceFor('0000000000000201'));
        };
        $tests['R1_manifest_and_reference_compatibility']=static function(callable $a)use($load,$directory):void{
            $registry=$load();
            $root=dirname($directory);
            $raw=file_get_contents($root.'/scenario_seed_manifest.json');
            if($raw===false)throw new RuntimeException('Approved manifest missing.');
            $a(\Database\Seeders\SyntheticLoginIdentity::MANIFEST_BLOB,sha1('blob '.strlen($raw)."\0".$raw));
            $manifest=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
            $source=json_decode(file_get_contents($root.'/scenarios.json'),true,512,JSON_THROW_ON_ERROR);
            $a(['P01','P02','P03'],array_keys($manifest['scenarios']));
            $a(['P01','P02','P03'],array_column($source['fixtures'],'key'));
            $ids=[];
            foreach($source['fixtures'] as $f){
                $key=$f['key']; $m=$manifest['scenarios'][$key];
                $row=$registry->authorization->subject($key);
                $ref=$registry->referenceFor($row['synthetic_identity']);
                $a($m['email'],$row['account_alias']);
                $a([$f['name'],$f['birth_date']??null,$f['sex']],[$ref->name,$ref->birthDate,$ref->sex]);
                $a(true,is_string($m['patient_id']) && $m['patient_id']!=='');
                $ids[]=$m['patient_id'];
            }
            $a(3,count(array_unique($ids)));
        };
        $r1mutations=[
            'P01_wrong_valid_alias'=>static function(&$r){$r[0]['account_alias']='other@example.test';},
            'P02_P03_alias_swap'=>static function(&$r){$r[1]['account_alias']=$r[2]['account_alias'];},
            'P01_kader_mode'=>static function(&$r){$r[0]['mode']='KADER_RECORDED_SUBJECT';$r[0]['account_alias']='kader@example.test';},
            'A01_self_mode'=>static function(&$r){$r[3]['mode']='WARGA_SELF';$r[3]['account_alias']='warga@example.test';},
            'C01_wrong_valid_guardian_alias'=>static function(&$r){$r[4]['account_alias']='other-guardian@example.test';},
            'C01_self_mode'=>static function(&$r){$r[4]['mode']='WARGA_SELF';$r[4]['account_alias']='warga@example.test';$r[4]['relationship']=null;$r[4]['guardian_identity']=null;},
            'missing_subject'=>static function(&$r){array_pop($r);},
        ];
        foreach($r1mutations as $key=>$mutate){
            $tests['R1_authorization_'.$key]=static function(callable $a)use($rows,$mutate,$reject):void{
                $r=$rows('authorization');$mutate($r);
                $reject($a,fn()=>new \App\Integrations\Identity\AuthorizationRegistry($r));
            };
        }
        return $tests;
    }
}
