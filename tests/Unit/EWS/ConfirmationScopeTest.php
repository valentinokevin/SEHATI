<?php

declare(strict_types=1);

namespace Tests\Unit\EWS;

use App\Services\EWS\VisitEvidence;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConfirmationScopeTest extends TestCase
{
    public static function changes(): iterable
    {
        yield 'changed symptom revision' => ['symptom_revision', 2,
            ['suitable_pulse_profile','suitable_temperature_profile','suitable_oxygen_profile','staff_concern','urgent_observation']];
        yield 'changed oxygen target context' => ['profile.oxygen_target','individual',
            ['suitable_oxygen_profile','staff_concern','urgent_observation']];
        yield 'changed profile context without a new profile ID' => ['profile.pregnant',true,
            ['suitable_pulse_profile','suitable_temperature_profile','suitable_oxygen_profile','staff_concern','urgent_observation']];
        yield 'superseded paired acquisition member' => ['events.PULSE.id','pulse-replacement',
            ['resting','suitable_pulse_profile','suitable_probe','suitable_oxygen_profile','staff_concern','urgent_observation']];
        yield 'unrelated height measurement preserves acquisition scopes' => ['events.HEIGHT.id','height-replacement',
            ['staff_concern','urgent_observation']];
    }

    #[DataProvider('changes')]
    public function test_exact_confirmation_evidence_dependencies(string $path, mixed $value, array $affected): void
    {
        $snapshot = [
            'visit'=>'visit-1','session'=>'screening-1','consent'=>'consent-1',
            'identity'=>['birth_date'=>'1968-01-01','sex'=>'F'],'reference_date'=>'2026-12-14','reference_basis'=>'visit_started',
            'profile'=>['id'=>1,'version'=>1,'pregnant'=>false,'postpartum'=>false,'neonatal'=>false,'oxygen_target'=>'none_confirmed'],
            'plan'=>['version'=>'plan-1'],'symptom_id'=>1,'symptom_revision'=>1,'reported_facts'=>[],
            'events'=>['SPO2'=>['id'=>'ox','acquisition_id'=>'ox-pulse'],'PULSE'=>['id'=>'pulse','acquisition_id'=>'ox-pulse'],
                'TEMPERATURE'=>['id'=>'temp','acquisition_id'=>null],'WEIGHT'=>['id'=>'weight','acquisition_id'=>null],
                'HEIGHT'=>['id'=>'height','acquisition_id'=>null]],
            'quality'=>[],'attempts'=>[],
        ];
        $changed = $snapshot;
        $selected = &$changed;
        foreach (explode('.', $path) as $key) {
            $selected = &$selected[$key];
        }
        $selected = $value;
        unset($selected);
        $values = array_fill_keys(array_keys($snapshot['events']), true);
        foreach (array_keys(VisitEvidence::OBSERVATIONS) as $name) {
            $original = VisitEvidence::scope($snapshot,$values,$name);
            self::assertNotNull($original);
            $same = $original === VisitEvidence::scope($changed,$values,$name);
            self::assertSame(!in_array($name,$affected,true),$same,$name);
        }
    }
}
