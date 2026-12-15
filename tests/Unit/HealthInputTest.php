<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\HealthProfileInput;
use App\Http\Requests\StrictHealthJson;
use App\Http\Requests\SymptomInput;
use App\Services\Patient\PatientServiceException;
use Illuminate\Support\Carbon;
use Tests\TestCase;

final class HealthInputTest extends TestCase
{
    private function rejects(callable $operation, int $status = 422): void
    {
        try {
            $operation();
            self::fail('Invalid input accepted');
        } catch (PatientServiceException $e) {
            self::assertSame($status, $e->status);
            self::assertSame('Patient operation rejected.', $e->getMessage());
        }
    }

    public function test_raw_json_and_duplicate_member_boundaries(): void
    {
        foreach (['', '{}', '[]', 'null', 'true', '{"x":', "{\"x\":\"\xff\"}", '{"a":1,"a":2}',
            '{"a":1,"\u0061":2}', '{"b":{"a":1,"\u0061":2}}', '{"a":[{"c":1,"c":2}]}',
            '{"a":{"b":{"c":[]}}}', '{"a":{"b":1, "b" :null}}'] as $bad) {
            $this->rejects(fn () => StrictHealthJson::parse($bad, 'application/json', false));
        }
        $raw = '{"a":{"b":"{ \": "},"c":{"b":[]}}';
        self::assertSame([], StrictHealthJson::parse(str_pad($raw, 16384), 'application/json; charset=UTF-8', false)['c']->b);
        $this->rejects(fn () => StrictHealthJson::parse(str_pad($raw, 16385), 'application/json', false), 413);
        foreach (['text/plain', 'application/json;charset=utf-16', 'application/x-www-form-urlencoded'] as $media) {
            $this->rejects(fn () => StrictHealthJson::parse($raw, $media, false), 415);
        }
        $this->rejects(fn () => StrictHealthJson::parse($raw, 'application/json', true));
    }

    public function test_collections_and_maternal_flags_preserve_explicit_answers(): void
    {
        $changes = ['allergies' => [], 'conditions' => ['hypertension'], 'is_pregnant' => false, 'is_postpartum' => null];
        $parse = fn ($values) => HealthProfileInput::parse(json_encode(['expected_version' => 0, 'changes' => $values], JSON_THROW_ON_ERROR));
        self::assertSame([0, $changes], $parse($changes));
        foreach (HealthProfileInput::LISTS as $field) {
            $list = [str_repeat('é', 120), ...array_map('strval', range(1, 19))];
            self::assertSame($list, $parse([$field => $list])[1][$field]);
            self::assertNull($parse([$field => null])[1][$field]);
            foreach ([[...$list, '21'], [str_repeat('é', 121)], ['x', 'x'], [''], ["\u{00a0}"], ["a\nb"], ["a\0b"],
                [false], [null], [2], [['x']], [(object) []], (object) [], 'abc'] as $bad) {
                $this->rejects(fn () => $parse([$field => $bad]));
            }
        }
        foreach (HealthProfileInput::FLAGS as $key) {
            foreach ([0, 1, 'false', 'true', '', []] as $bad) {
                $this->rejects(fn () => $parse([$key => $bad]));
            }
        }
        foreach (['patient_id', 'user_id', 'actor_role', 'recorded_by_user_id', 'version', 'recorded_at', 'sex', 'name',
            'birth_date', 'nik', 'synthetic_identity', 'guardian_user_id', 'consent_id', 'oxygen_target_min', 'oxygen_target_max', 'context_notes'] as $bad) {
            $this->rejects(fn () => $parse([$bad => null]));
        }
        foreach (['-1', '"0"', 'false', '1.0', 'null'] as $v) {
            $this->rejects(fn () => HealthProfileInput::parse('{"changes":{"allergies":[]},"expected_version":'.$v.'}'));
        }
        $this->rejects(fn () => HealthProfileInput::parse('{"changes":{},"expected_version":0}'));
    }

    public function test_symptom_vocabulary_is_nullable_and_non_inferential(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14T01:30:00Z'));
        $parse = fn ($raw) => SymptomInput::parse($raw, 'application/json', false);
        $answers = $parse('{"danger_signs":{"reported_danger_signs":false},"symptoms":{},"onset_at":null}');
        self::assertSame(['reported_danger_signs' => false], (array) $answers['danger_signs']);
        self::assertSame([], (array) $answers['symptoms']);
        self::assertNull($answers['onset_at']);
        self::assertSame(['cold_sweat' => null], (array) $parse('{"symptoms":{"cold_sweat":null}}')['symptoms']);
        foreach (['patient_profile_id', 'patient_id', 'visit_id', 'kiosk_session_id', 'consent_id', 'recorded_by_user_id',
            'observed_at', 'created_at', 'revision', 'actor_role', 'accepted', 'kader_observations', 'ews_level', 'diagnosis',
            'treatment', 'evaluation_status', 'other'] as $field) {
            $this->rejects(fn () => $parse(json_encode([$field => null])));
        }
        foreach (['2026-12-14T01:30:01Z', '2026-12-14T01:30:00.001Z', '2026-02-30T00:00:00Z',
            '2026-01-01T00:00:00', '2026-01-01T00:00:00+15:00', 'yesterday', false] as $value) {
            $this->rejects(fn () => $parse(json_encode(['onset_at' => $value])));
        }
        foreach (['chief_complaint' => 500, 'duration_text' => 120] as $key => $size) {
            $text = str_repeat('é', $size);
            self::assertSame([$key => $text], $parse(json_encode([$key => $text])));
            $this->rejects(fn () => $parse(json_encode([$key => $text.'x'])));
        }
        foreach (['{"symptoms":[]}', '{"symptoms":{"unknown":false}}', '{"symptoms":{"cold_sweat":1}}',
            '{"danger_signs":{"heavy_bleeding":"false"}}', '{"severity":"mild"}', '{"condition_change":true}',
            '{"duration_text":""}', '{"chief_complaint":" "}', '{"danger_signs":{"unknown":null}}'] as $raw) {
            $this->rejects(fn () => $parse($raw));
        }
    }
}
