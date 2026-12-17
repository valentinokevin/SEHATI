<?php

declare(strict_types=1);

namespace Tests\Unit\EWS;

use App\Services\EWS\{ProfileContext, ReferenceAvailability, RuleCatalog, RuleCondition};
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class RuleEvaluationTest extends TestCase
{
    private const AT = '2026-12-17';

    public static function thresholds(): iterable
    {
        // Inclusive/exclusive expectations are specified independently of the fixture.
        $expected = [
            '36-01'=>['SBP:180:gte','DBP:120:gte'],
            '36-02'=>['SBP:130:gte','SBP:180:lt','DBP:80:gte','DBP:120:lt'],
            '36-03'=>['SBP:90:lt','DBP:60:lt'],
            '36-06'=>['SBP:180:gt','DBP:120:gt'],
            '36-07'=>['SBP:130:gte','DBP:80:gte'],
            '36-08'=>['SBP:160:gte','DBP:110:gte'],
            '36-09'=>['SBP:140:gte','SBP:160:lt','DBP:90:gte','DBP:110:lt'],
            '36-10'=>['PULSE:60:lt','PULSE:130:gt'],
            '36-11'=>['PULSE:90:lt','PULSE:180:gte'],
            '36-12'=>['PULSE:80:lt','PULSE:160:gte'],
            '36-13'=>['PULSE:70:lt','PULSE:140:gte'],
            '36-14'=>['PULSE:100:gt','PULSE:130:lte'],
            '36-15'=>['SPO2:92:lt'],
            '36-16'=>['SPO2:92:gte','SPO2:95:lt'],
            '36-17'=>['TEMPERATURE:36:lt'],
            '36-18'=>['TEMPERATURE:39:gt'],
            '36-19'=>['TEMPERATURE:38:gte'],
            '36-20'=>['TEMPERATURE:39:gte'],
            '36-21'=>['TEMPERATURE:38:gte'],
            '36-22'=>['TEMPERATURE:38:gte','TEMPERATURE:39:lte'],
        ];
        foreach ($expected as $id => $entries) {
            foreach ($entries as $i => $entry) {
                yield 'EWS-'.$id.' '.$entry => ['EWS-'.$id, $i, ...explode(':',$entry)];
            }
        }
    }

    private static function numericLeaves(array $node): array
    {
        [$op,$field] = $node;
        if ($op === 'range') {
            return [[$node[4]?'gte':'gt',$field,$node[2]], [$node[5]?'lte':'lt',$field,$node[3]]];
        }
        if (in_array($op,['and','or'],true)) {
            return array_merge(...array_map(self::numericLeaves(...),array_slice($node,1)));
        }
        return [$node];
    }

    #[DataProvider('thresholds')]
    public function test_exact_numeric_boundaries(string $id, int $i, string $field, string $boundary, string $op): void
    {
        $predicate = self::numericLeaves(RuleCatalog::load()->definition($id)['predicate'])[$i];
        self::assertSame([$op,$field,$boundary],$predicate);
        $b = (int) $boundary;
        $expected = match ($op) {
            'lt' => [true,false,false], 'lte' => [true,true,false],
            'gt' => [false,false,true], 'gte' => [false,true,true],
        };
        $profile = new ProfileContext(self::AT);
        foreach ([($b-1).'.9999', $boundary, $boundary.'.0001'] as $j => $value) {
            $why = [];
            self::assertSame($expected[$j],RuleCondition::evaluate($predicate,$profile,[$field=>$value],[],
                ReferenceAvailability::unavailable(),$why));
        }
    }

    public function test_profiles_and_disputed_boundaries(): void
    {
        $cases = [
            ['2008-12-17','adult',true], ['2008-12-18','adult',false],
            ['2013-12-17','adolescent',true], ['2013-12-18','adolescent',false],
            ['2014-12-17','age_12_plus',true], ['2014-12-18','age_12_plus',false],
            ['2021-12-17','age_5_to_11',true], ['2021-12-18','age_5_to_11',false],
            ['2025-12-17','under_1',false], ['2025-12-18','under_1',true],
            ['2026-09-17','under_3_months',false], ['2026-09-18','under_3_months',true],
            ['2026-06-17','age_3_to_6_months',null], ['2026-07-17','age_3_to_6_months',true],
            ['2026-05-17','age_3_to_6_months',false], ['1976-01-01','over_50',null],
            ['1975-12-17','over_50',true], ['1977-01-01','over_50',false],
        ];
        foreach ($cases as [$dob,$key,$answer]) {
            self::assertSame($answer,(new ProfileContext(self::AT,$dob))->select($key)[0]);
        }
        $c = RuleCatalog::load();
        self::assertSame('not_evaluable',$c->evaluate('EWS-36-20', new ProfileContext(self::AT,'2026-06-17'),
            ['TEMPERATURE'=>'39'], ['suitable_temperature_method'=>true])['outcome']);
        self::assertSame('not_evaluable',$c->evaluate('EWS-36-11', new ProfileContext(self::AT,'2026-07-17'),
            ['PULSE'=>'180'], [])['outcome']);
        self::assertSame('not_applicable',$c->evaluate('EWS-36-01',
            new ProfileContext(self::AT,'1985-01-01',pregnant:true),['SBP'=>'180'],[])['outcome']);
        self::assertSame('match',$c->evaluate('EWS-36-08',
            new ProfileContext(self::AT,'1985-01-01',pregnant:true),['SBP'=>'160'],[])['outcome']);
        foreach ([
            [true,null,null,true], [false,true,'2026-01-17',true], [false,true,'2025-12-17',null],
            [false,true,'2025-12-16',false], [false,true,null,null], [false,false,null,false],
        ] as [$pregnant,$postpartum,$delivery,$expected]) {
            $p = new ProfileContext(self::AT,'1985-01-01',pregnant:$pregnant,postpartum:$postpartum,deliveryDate:$delivery);
            self::assertSame($expected,$p->select('maternal')[0]);
            self::assertSame($expected === null ? 'not_evaluable' : ($expected ? 'match' : 'not_applicable'),
                $c->evaluate('EWS-36-21',$p,['TEMPERATURE'=>'38'],
                    ['suitable_temperature_profile'=>true,'suitable_temperature_method'=>true])['outcome']);
        }
        foreach (['none_confirmed'=>'match','individual'=>'not_evaluable','unknown'=>'not_evaluable'] as $oxygen=>$outcome) {
            $p = new ProfileContext(self::AT,'1985-01-01',neonatal:false,oxygenTarget:$oxygen);
            $r = $c->evaluate('EWS-36-15',$p,['SPO2'=>'91'],['suitable_probe'=>true,'suitable_oxygen_profile'=>true]);
            self::assertSame($outcome,$r['outcome']);
        }
    }

    public function test_bmi_exact_comparisons_and_invalid_inputs(): void
    {
        $c = RuleCatalog::load();
        $p = new ProfileContext(self::AT,'2006-12-17',pregnant:false);
        foreach (['73.9999'=>'match','74'=>'no_match','74.0001'=>'no_match',
            '99.9999'=>'no_match','100'=>'match','100.0001'=>'match',
            '99999999.9999'=>'match','0'=>'not_evaluable','NaN'=>'not_evaluable'] as $weight=>$outcome) {
            self::assertSame($outcome,$c->evaluate('EWS-37-07',$p,['WEIGHT'=>(string)$weight,'HEIGHT'=>'200'],
                ['urgent_trigger'=>false])['outcome']);
        }
        self::assertSame('not_evaluable',$c->evaluate('EWS-37-07',$p,['WEIGHT'=>'90','HEIGHT'=>'0'],[])['outcome']);
        self::assertSame('not_applicable',$c->evaluate('EWS-37-07',
            new ProfileContext(self::AT,'2006-12-18',pregnant:false),['WEIGHT'=>'100','HEIGHT'=>'200'],[])['outcome']);
        self::assertSame('not_evaluable',$c->evaluate('EWS-36-15',
            new ProfileContext(self::AT,neonatal:false,oxygenTarget:'none_confirmed'),['SPO2'=>'100.0001'],
            ['suitable_probe'=>true,'suitable_oxygen_profile'=>true])['outcome']);
        self::assertSame('not_evaluable',$c->evaluate('EWS-36-01',$p,['SBP'=>180.0,'DBP'=>'80'],[])['outcome']);
    }

    public function test_references_are_unavailable_by_default_and_require_scoped_evidence(): void
    {
        $c = RuleCatalog::load();
        $p = new ProfileContext(self::AT,'2018-01-01','F');
        $measurements = ['SBP'=>'150','DBP'=>'80','WEIGHT'=>'30','HEIGHT'=>'130'];
        foreach (['EWS-36-04','EWS-36-05','EWS-37-08'] as $id) {
            self::assertSame('not_evaluable',$c->evaluate($id,$p,$measurements,['global_red'=>false])['outcome']);
        }
        $toddler = new ProfileContext(self::AT,'2023-12-17','F');
        self::assertSame('not_evaluable',$c->evaluate('EWS-37-09',$toddler,$measurements,[])['outcome']);
        self::assertSame('not_applicable',$c->evaluate('EWS-37-08',new ProfileContext(self::AT,'1980-01-01'),[],[])['outcome']);
        $synthetic = ['version'=>'synthetic-test-v1','provenance'=>'isolated-unit-test','profile'=>$p,'confirmed'=>true];
        $bp = ['result'=>['SBP'=>'120','DBP'=>'80'],'unit'=>'mmHg'] + $synthetic;
        foreach (['149.9999'=>'no_match','150'=>'no_match','150.0001'=>'match'] as $value=>$state) {
            self::assertSame($state,$c->evaluate('EWS-36-04',$p,['SBP'=>(string)$value]+$measurements,[],
                ReferenceAvailability::synthetic(['pediatric_bp_p95'=>$bp]))['outcome']);
        }
        self::assertSame('not_evaluable',$c->evaluate('EWS-36-04',$p,$measurements,[],
            ReferenceAvailability::synthetic(['pediatric_bp_p95'=>['confirmed'=>false]+$bp]))['outcome']);
        self::assertSame('not_evaluable',$c->evaluate('EWS-36-04',new ProfileContext(self::AT,'2018-01-01','M'),$measurements,[],
            ReferenceAvailability::synthetic(['pediatric_bp_p95'=>$bp]))['outcome']);
        foreach (['-2.0001'=>'match','-2'=>'no_match','-1.9999'=>'no_match','0.9999'=>'no_match','1'=>'no_match','1.0001'=>'match'] as $z=>$state) {
            self::assertSame($state,$c->evaluate('EWS-37-08',$p,$measurements,[],
                ReferenceAvailability::synthetic(['bmi_for_age'=>['result'=>(string)$z,'unit'=>'SD']+$synthetic]))['outcome']);
        }
        self::assertSame('match',$c->evaluate('EWS-36-05',$p,$measurements,['global_red'=>false],
            ReferenceAvailability::synthetic(['pediatric_bp_screening'=>['result'=>true,'unit'=>'mmHg']+$synthetic]))['outcome']);
        self::assertSame('match',$c->evaluate('EWS-37-09',$toddler,$measurements,[],
            ReferenceAvailability::synthetic(['who_growth'=>['profile'=>$toddler,'result'=>true,'unit'=>null]+$synthetic]))['outcome']);
        $this->expectException(InvalidArgumentException::class);
        ReferenceAvailability::synthetic(['bmi_for_age'=>['unit'=>'mmHg','result'=>'0'] + $synthetic]);
    }

    private function adultEvidence(): array
    {
        $p = new ProfileContext(self::AT,'1996-12-17','F',false,false,neonatal:false,oxygenTarget:'none_confirmed');
        $m = ['SBP'=>'118','DBP'=>'76','WEIGHT'=>'55','HEIGHT'=>'158','SPO2'=>'98','PULSE'=>'78','TEMPERATURE'=>'36.5'];
        $facts = array_fill_keys(['global_red','urgent_trigger','age_or_complaint_red','danger_signs','unresponsive',
            'severe_breathing_difficulty','central_cyanosis','active_seizure','heavy_bleeding','acute_chest_pain','acute_abdominal_pain',
            'persistent_severe_headache','vision_changes','unexplained_complaint','worsening','unaddressed_control'],false)
            + array_fill_keys(['suitable_pulse_profile','suitable_oxygen_profile','suitable_probe','suitable_temperature_profile',
                'suitable_temperature_method','resting','suitable_scale','height_provenance_complete'],true);
        return [$p, $m, $facts];
    }

    private function evaluateEvidence(RuleCatalog $c, ProfileContext $p, array $m, array $facts): array
    {
        $results = [];
        foreach (array_keys($c->rules()) as $id) {
            if ($id !== 'EWS-37-11') {
                $results[$id] = $c->evaluate($id,$p,$m,$facts);
            }
        }
        return $results;
    }

    public static function requiredEvidence(): iterable
    {
        yield 'explicitly unsuitable probe' => ['EWS-36-15', 'suitable_probe', false];
        yield 'explicitly unsuitable temperature method' => ['EWS-36-17', 'suitable_temperature_method', false];
        yield 'unknown required temperature method' => ['EWS-36-17', 'suitable_temperature_method', null];
        yield 'explicitly unsuitable pulse profile' => ['EWS-36-10', 'suitable_pulse_profile', false];
        yield 'explicitly unsuitable oxygen profile' => ['EWS-36-15', 'suitable_oxygen_profile', false];
        yield 'explicitly unsuitable temperature profile' => ['EWS-36-17', 'suitable_temperature_profile', false];
    }

    #[DataProvider('requiredEvidence')]
    public function test_required_evidence_blocks_green_despite_caller_completeness(string $id, string $fact, ?bool $value): void
    {
        $catalog = RuleCatalog::load();
        [$profile, $measurements, $facts] = $this->adultEvidence();
        $results = $this->evaluateEvidence($catalog, $profile, $measurements, [$fact => $value] + $facts);
        self::assertTrue($results[$id]['applicable']);
        self::assertFalse($results[$id]['local_match']);
        self::assertSame($value, $results[$id]['required_facts_valid']);
        self::assertSame('not_evaluable', $results[$id]['outcome']);
        self::assertContains(($value === false ? 'evidence_unsuitable:' : 'fact_unknown:').$fact, $results[$id]['reasons']);
        self::assertNull($catalog->green($results, true, false, false, null)['eligible']);
    }

    public function test_special_pathways_are_unavailable_and_prevent_green(): void
    {
        $catalog = RuleCatalog::load();
        [, $measurements, $facts] = $this->adultEvidence();
        foreach ([
            'individual oxygen' => [
                new ProfileContext(self::AT,'1996-12-17','F',false,false,neonatal:false,oxygenTarget:'individual'),
                'EWS-36-15', 'individual_oxygen_assessment_unavailable',
            ],
            'neonatal assessment' => [
                new ProfileContext(self::AT,'2026-12-16','F',false,false,neonatal:true,oxygenTarget:'none_confirmed'),
                'EWS-36-11', 'neonatal_assessment_unavailable',
            ],
        ] as $name => [$profile, $id, $reason]) {
            $results = $this->evaluateEvidence($catalog, $profile, $measurements, $facts);
            self::assertSame('not_evaluable', $results[$id]['outcome'], $name);
            self::assertNull($results[$id]['local_match'], $name);
            self::assertContains($reason, $results[$id]['reasons'], $name);
            self::assertNotSame(true, $catalog->green($results, true, false, false, null)['eligible'], $name);
        }
    }

    public function test_invalid_measurement_preserves_local_match_without_enabling_alert(): void
    {
        $catalog = RuleCatalog::load();
        [$profile, $measurements, $facts] = $this->adultEvidence();
        $result = $catalog->evaluate('EWS-36-16', $profile, ['SPO2'=>'93'] + $measurements,
            ['suitable_probe'=>false, 'global_red'=>true] + $facts);
        self::assertTrue($result['applicable']);
        self::assertTrue($result['local_match']);
        self::assertFalse($result['guard_satisfied']);
        self::assertSame('not_evaluable', $result['outcome']);
        self::assertContains('guard_not_satisfied', $result['reasons']);
        self::assertContains('evidence_unsuitable:suitable_probe', $result['reasons']);

        $wrongProfile = $catalog->evaluate('EWS-36-19', $profile, [], ['suitable_temperature_method'=>false]);
        self::assertSame('not_applicable', $wrongProfile['outcome']);
        self::assertSame([], $wrongProfile['reasons']);
        $danger = $catalog->evaluate('EWS-37-02', $profile, [], ['central_cyanosis'=>true,'suitable_probe'=>false]);
        self::assertTrue($danger['eligible']);
    }

    public function test_age_fifty_with_absent_acute_complaints_retains_unknown_applicability(): void
    {
        $catalog = RuleCatalog::load();
        $profile = new ProfileContext(self::AT,'1976-01-01');
        $result = $catalog->evaluate('EWS-37-05', $profile, [],
            ['acute_chest_pain'=>false, 'acute_abdominal_pain'=>false]);
        self::assertSame('not_evaluable', $result['outcome']);
        self::assertContains('age_boundary_unresolved', $result['reasons']);
    }

    public function test_green_requires_complete_resolved_evidence_and_no_eligible_alert(): void
    {
        $c = RuleCatalog::load();
        [$p, $m, $facts] = $this->adultEvidence();
        $results = $this->evaluateEvidence($c, $p, $m, $facts);
        self::assertSame('not_applicable',$results['EWS-36-04']['outcome']);
        self::assertSame('match',$results['EWS-36-23']['outcome']);
        self::assertFalse($results['EWS-36-23']['eligible']);
        self::assertTrue($c->green($results,true,false,false,null)['eligible']);
        $scaleInvalid = ['EWS-36-23'=>$c->evaluate('EWS-36-23',$p,$m,['suitable_scale'=>false])] + $results;
        self::assertFalse($c->green($scaleInvalid,true,false,false,null)['eligible']);
        self::assertTrue($c->green($scaleInvalid,true,false,false,null,['EWS-36-24'])['eligible']);
        $contextMissing = array_diff_key($results,['EWS-36-24'=>true]);
        self::assertNull($c->green($contextMissing,true,false,false,null)['eligible']);
        self::assertTrue($c->green($contextMissing,true,false,false,null,['EWS-36-23'])['eligible']);
        $contextInvalid = ['EWS-36-24'=>$c->evaluate('EWS-36-24',$p,$m,['height_provenance_complete'=>false])] + $results;
        self::assertFalse($c->green($contextInvalid,true,false,false,null)['eligible']);
        self::assertFalse($c->green($results,false,false,false,null)['eligible']);
        self::assertNull($c->green($results,true,null,false,null)['eligible']);
        self::assertFalse($c->green($results,true,false,true,false)['eligible']);
        self::assertNull($c->green($results,true,false,true,null)['eligible']);
        self::assertNull($c->green(array_diff_key($results,['EWS-37-02'=>true]),true,false,false,null)['eligible']);
        $results['EWS-36-14'] = $c->evaluate('EWS-36-14',$p,['PULSE'=>'105'],['global_red'=>false]);
        self::assertNull($c->green($results,true,false,false,null)['eligible']);
        $results['EWS-37-01'] = $c->evaluate('EWS-37-01',$p,[],['unresponsive'=>true]);
        self::assertFalse($c->green($results,true,false,false,null)['eligible']);
    }
}
