<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\Measurement\Catalog;
use App\Services\Patient\PatientServiceException as Guard;
use Illuminate\Support\Str;

final class MeasurementInput
{
    private const REQUIRED = ['event_id', 'visit_id', 'device_id', 'parameter', 'unit', 'value', 'quality', 'measured_at'];
    private const ERRORS = ['DEVICE_ERROR', 'POOR_SIGNAL', 'CAPTURE_FAILED', 'INVALID_READING'];

    // This contract is flat. Validate JSON syntax first, then read the original
    // scalar lexemes, never the floating point values produced by json_decode.
    public static function parse(#[\SensitiveParameter] string $raw, int $received): array
    {
        Guard::require(strlen($raw) <= 65536 && json_validate($raw, 4));
        $raw = trim($raw);
        Guard::require(str_starts_with($raw, '{'));
        $fields = [];
        $offset = 1;
        $pattern = '~\G\s*("(?:[^"\\\\]++|\\\\.)*")\s*:\s*("(?:[^"\\\\]++|\\\\.)*"|null|-?[0-9]+(?:\.[0-9]+)?)\s*([,}])~D';
        do {
            Guard::require(preg_match($pattern, $raw, $m, 0, $offset) === 1);
            $offset += strlen($m[0]);
            $key = json_decode($m[1]);
            Guard::require(in_array($key, [...self::REQUIRED, 'kiosk_id', 'acquisition_id', 'retry_attempt_id', 'error_code'], true)
                && !array_key_exists($key, $fields));
            $v = $m[2];
            if ($key === 'value') {
                $fields[$key] = $v === 'null' ? null : self::decimal($v);
            } elseif (in_array($key, ['device_id', 'kiosk_id'], true)) {
                Guard::require((int) $v > 0 && (string) (int) $v === $v);
                $fields[$key] = (int) $v;
            } else {
                Guard::require($v[0] === '"');
                $fields[$key] = json_decode($v);
            }
        } while ($m[3] === ',');
        Guard::require($offset === strlen($raw) && !array_diff(self::REQUIRED, array_keys($fields)));
        foreach (['event_id', 'visit_id', 'acquisition_id', 'retry_attempt_id'] as $key) {
            if (isset($fields[$key])) {
                Guard::require(Str::isUuid($fields[$key]));
                $fields[$key] = strtolower($fields[$key]);
            }
        }
        $p = $fields['parameter'];
        Guard::require(isset(Catalog::PARAMETERS[$p]) && Catalog::PARAMETERS[$p][1] === $fields['unit']);
        Guard::require((bool) Catalog::pair($p) === isset($fields['acquisition_id']));
        if ($fields['quality'] === 'VALID') {
            Guard::require($fields['value'] !== null && !isset($fields['error_code']));
            if ($p === 'spo2') {
                Guard::require((int) str_replace('.', '', $fields['value']) <= 1000000);
            }
        } else {
            Guard::require($fields['quality'] === 'RETRY_REQUIRED' && $fields['value'] === null
                && in_array($fields['error_code'] ?? '', self::ERRORS, true));
        }
        $s = $fields['measured_at'];
        Guard::require(preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-5][0-9]:[0-5][0-9](?:\.0{1,6})?(?:Z|[+-](?:(?:0[0-9]|1[0-3]):[0-5][0-9]|14:00))$/D', $s) === 1
            && !str_starts_with($s, '0000') && substr($s, 11, 2) < 24);
        try {
            $at = new \DateTimeImmutable($s);
        } catch (\DateMalformedStringException) {
            throw new Guard(422);
        }
        Guard::require(!$at::getLastErrors() && $at->getTimestamp() <= $received);
        $fields['measured_at'] = gmdate('Y-m-d\TH:i:s\Z', $at->getTimestamp());

        return $fields;
    }

    public static function decimal(string $raw): string
    {
        Guard::require(preg_match('/^(-?)([0-9]{1,8})(?:\.([0-9]{1,4})0*)?$/D', $raw, $m) === 1);
        $value = $m[2].'.'.str_pad($m[3] ?? '', 4, '0');

        return $value === '0.0000' ? $value : $m[1].$value;
    }
}
