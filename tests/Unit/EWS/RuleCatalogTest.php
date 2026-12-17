<?php

declare(strict_types=1);

namespace Tests\Unit\EWS;

use App\Services\EWS\{ProfileContext, ReferenceAvailability, RuleCatalog, RuleCondition};
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class RuleCatalogTest extends TestCase
{
    private const REFERENCE_DATE = '2026-12-17';

    private function files(): array
    {
        return array_map(static fn ($name) => file_get_contents(database_path('fixtures/'.$name)),
            ['ews_rules.json','ews_predicates_v1.json','ews_release_manifest.json']);
    }

    public static function ids(): iterable
    {
        $classes = [
            36 => 'D D D R R D D D D D H D D H H H H H H H H H C C',
            37 => 'D D D D D H H R R H D',
        ];
        $profiles = ['D' => 'direct', 'R' => 'reference', 'H' => 'human_confirmation', 'C' => 'context'];
        foreach ($classes as $table => $tokens) {
            foreach (explode(' ', $tokens) as $i => $class) {
                $id = sprintf('EWS-%d-%02d', $table, $i + 1);
                yield $id => [$id, $profiles[$class]];
            }
        }
    }

    #[DataProvider('ids')]
    public function test_every_rule_matches_master_provenance(string $id, string $class): void
    {
        $catalog = RuleCatalog::load();
        $source = $catalog->rules()[$id];
        $line = collect(file(base_path('SEHATI_MASTER.md')))->sole(static fn ($line) => str_starts_with($line, "| $id |"));
        $cells = array_map(trim(...), explode('|', trim(trim($line), '|')));
        $cells[11] = $cells[11] === 'Belum tervalidasi klinis' ? false : $cells[11];
        self::assertSame($cells, array_values($source));
        self::assertSame($class, $catalog->definition($id)['classification']);
        self::assertFalse($source['clinical_validation']);

        if ($id !== 'EWS-37-11') {
            $missing = $catalog->evaluate($id, new ProfileContext(self::REFERENCE_DATE), [], []);
            self::assertSame('not_evaluable', $missing['outcome']);
            self::assertNotEmpty($missing['reasons']);
        }
    }

    public static function invalid(): iterable
    {
        yield 'duplicate decoded source property' => ['duplicate_property'];
        yield 'duplicate rule ID' => ['duplicate_id'];
        yield 'unexpected rule' => ['unexpected'];
        yield 'missing rule' => ['missing'];
        yield 'operator' => ['operator'];
        yield 'alias' => ['alias'];
        yield 'field' => ['field'];
        yield 'unit alias' => ['unit'];
        yield 'literal type' => ['literal'];
        yield 'unsupported required evidence fact' => ['required_fact'];
        yield 'noncanonical decimal' => ['decimal'];
        yield 'contradictory range' => ['range'];
        yield 'operator arity' => ['arity'];
        yield 'unsafe severity' => ['level'];
        yield 'clinical claim' => ['clinical'];
        yield 'unsupported reference version' => ['reference'];
        yield 'valid change under pinned release' => ['pin'];
    }

    #[DataProvider('invalid')]
    public function test_invalid_catalog_is_rejected(string $case): void
    {
        [$source,$typed,$manifest] = $this->files();
        $a = json_decode($source);
        $b = json_decode($typed);
        $m = json_decode($manifest);
        $row = $b->rules->{'EWS-36-01'};
        match ($case) {
            'duplicate_id' => $a->rules[1]->id = 'EWS-36-01',
            'unexpected' => $a->rules[1]->id = 'EWS-36-99',
            'missing' => array_pop($a->rules),
            'operator' => $row->predicate[1][0] = 'ge',
            'alias' => $row->predicate[1][1] = 'systolic',
            'field' => $row->guard = ['fact','spoofed_flag'],
            'unit' => $b->references->pediatric_bp_p95->unit = 'kPa',
            'literal' => $row->predicate[1][2] = 180,
            'required_fact' => $row->required_facts = ['spoofed_flag'],
            'decimal' => $row->predicate[1][2] = '180.0',
            'range' => $row->predicate = ['range','SBP','180','130',true,false],
            'arity' => $row->predicate = ['not',true,false],
            'level' => $a->rules[0]->level = 'Hijau',
            'clinical' => $a->rules[0]->clinical_validation = true,
            'reference' => $b->references->pediatric_bp_p95->version = 'unapproved',
            'pin' => $row->predicate[1][2] = '181',
            'duplicate_property' => null,
        };
        $source = json_encode($a, JSON_THROW_ON_ERROR);
        $typed = json_encode($b, JSON_THROW_ON_ERROR);
        if ($case === 'duplicate_property') {
            $source = str_replace('"executable":false', '"executable":false,"ex\u0065cutable":false', $source);
        } elseif ($case !== 'pin') {
            $m->sha256 = RuleCatalog::digestFor($m->release, $source, $typed);
            $manifest = json_encode($m, JSON_THROW_ON_ERROR);
        }
        $this->expectException(InvalidArgumentException::class);
        RuleCatalog::fromJson($source, $typed, $manifest);
    }

    public function test_canonical_digest_ignores_object_order_but_not_operand_order(): void
    {
        [$source,$typed,$manifest] = $this->files();
        $a = json_decode($source);
        $d = json_decode($typed);
        $b = (object) array_reverse((array) $a, true);
        self::assertSame(RuleCatalog::fromJson($source,$typed,$manifest)->digest,
            RuleCatalog::fromJson(json_encode($b),$typed,$manifest)->digest);
        $r = $d->rules->{'EWS-36-01'};
        [$r->predicate[1],$r->predicate[2]] = [$r->predicate[2],$r->predicate[1]];
        self::assertNotSame(RuleCatalog::load()->digest, RuleCatalog::digestFor(RuleCatalog::load()->release,$source,json_encode($d)));
    }

    public function test_boolean_logic_and_confirmed_danger_signs_are_independent(): void
    {
        self::assertTrue(RuleCondition::any([true,null]));
        self::assertNull(RuleCondition::any([false,null]));
        self::assertFalse(RuleCondition::all([false,null]));
        self::assertNull(RuleCondition::all([true,null]));
        $profile = new ProfileContext(self::REFERENCE_DATE);
        $why = [];
        self::assertNull(RuleCondition::evaluate(['not',['fact','danger_signs']],$profile,[],[],ReferenceAvailability::unavailable(),$why));
        $c = RuleCatalog::load();
        foreach (['01'=>'unresponsive','02'=>'central_cyanosis','03'=>'active_seizure','04'=>'heavy_bleeding'] as $suffix => $fact) {
            self::assertSame('match',$c->evaluate('EWS-37-'.$suffix,$profile,[],[$fact=>true])['outcome']);
        }
        self::assertSame('not_evaluable',$c->evaluate('EWS-37-02',$profile,[],['shortness_of_breath'=>true,'severity'=>'SEVERE'])['outcome']);
        self::assertSame('not_evaluable',$c->evaluate('EWS-37-05',new ProfileContext(self::REFERENCE_DATE,'1965-01-01'),[],
            ['acute_radiating_chest_pain'=>true])['outcome']);
    }

    public function test_rules_keep_local_matches_and_distinct_guards(): void
    {
        $c = RuleCatalog::load();
        $p = new ProfileContext(self::REFERENCE_DATE,'1980-01-01',pregnant:false);
        $facts = ['global_red'=>true,'danger_signs'=>false,'age_or_complaint_red'=>true,'urgent_trigger'=>false,
            'suitable_temperature_profile'=>true,'suitable_temperature_method'=>true];
        $r = $c->evaluate('EWS-36-02',$p,['SBP'=>'135','DBP'=>'75'],$facts);
        self::assertTrue($r['local_match']);
        self::assertFalse($r['eligible']);
        self::assertSame('no_match',$r['outcome']);
        self::assertTrue($c->evaluate('EWS-36-03',$p,['SBP'=>'85','DBP'=>'65'],$facts)['eligible']);
        self::assertFalse($c->evaluate('EWS-36-22',$p,['TEMPERATURE'=>'38'],$facts)['eligible']);
        self::assertTrue($c->evaluate('EWS-37-07',$p,['WEIGHT'=>'100','HEIGHT'=>'200'],$facts)['eligible']);
        foreach ([['suitable_temperature_method'=>null], ['suitable_temperature_method'=>false]] as $override) {
            self::assertSame('not_evaluable',
                $c->evaluate('EWS-36-17',$p,['TEMPERATURE'=>'35'],$override + $facts)['outcome']);
        }
    }
}
