<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\Patient\PatientServiceException as Guard;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class ScreeningInput
{
    public static function parse(Request $r, string $op): array
    {
        if ($r->isMethod('GET') || $r->isMethod('HEAD')) {
            return [];
        }
        $d = StrictHealthJson::parse($r->getContent(), (string) $r->header('Content-Type'), $r->query->count() > 0);
        $required = match ($op) {
            'activate','close','codes' => ['confirmed'],
            'handover','withdraw' => ['reason'],
            'cancel' => ['context_id', 'reason'],
            'bind' => ['context_id', 'confirmed'],
            'resolve' => ['context_id', 'consent_id', 'verification_id'],
            'confirm' => ['context_id', 'consent_id', 'verification_id', 'patient_id', 'confirmed'],
            'accept' => ['context_id', 'decision_ref', 'policy_version', 'accepted'],
            'decline' => ['decision_ref', 'policy_version', 'accepted'],
            'start' => ['context_id', 'expected_version'],
            'symptoms' => ['context_id', 'expected_revision', 'answers'],
        };
        $optional = match ($op) {
            'bind' => ['binding_code'],'accept' => ['answers'],'start' => ['changes'],default => []
        };
        Guard::require(! array_diff($required, array_keys($d)) && ! array_diff(array_keys($d), $required, $optional));
        foreach ($d as $field => $value) {
            Guard::require(match ($field) {
                'context_id','consent_id','verification_id','patient_id','decision_ref' => is_string($value) && Str::isUuid($value) && strtolower($value) === $value,
                'binding_code' => is_string($value) && preg_match('/^[a-f0-9]{32}$/D', $value) === 1,
                'confirmed' => $value === true,
                'accepted' => $value === ($op === 'accept'),
                'policy_version' => is_string($value),
                'changes','answers' => $value instanceof \stdClass,
                'reason' => in_array($value, match ($op) {
                    'handover' => ['SESSION_LOST', 'SERVICE_INTERRUPTED', 'ABANDONED'],
                    'withdraw' => ['WITHDRAWN', 'ABANDONED'],
                    'cancel' => ['SELF_CANCELLED', 'SERVICE_INTERRUPTED'],
                }, true),
                'expected_version','expected_revision' => is_int($value) && $value >= 0 && $value <= 2147483647,
                default => false,
            });
        }
        if (isset($d['answers'])) {
            $d['answers'] = SymptomInput::parse(json_encode($d['answers'], JSON_THROW_ON_ERROR), 'application/json', false);
        }
        if (isset($d['changes'])) {
            HealthProfileInput::parse(json_encode(array_diff_key($d, ['context_id' => true]), JSON_THROW_ON_ERROR));
        }

        return $d;
    }
}
