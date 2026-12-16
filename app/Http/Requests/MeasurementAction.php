<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\Patient\PatientServiceException as Guard;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class MeasurementAction
{
    public static function parse(Request $request, string $action): array
    {
        $data = StrictHealthJson::parse($request->getContent(), (string) $request->header('Content-Type'), $request->query->count() > 0);
        $keys = match ($action) {
            'open' => ['request_id','device_id','group'],
            'manual' => ['request_id','group','reason','values'],
            'request' => ['request_id','reason'],
            'transition' => ['request_id','action'],
        };
        Guard::require(count($data) === count($keys) && !array_diff($keys, array_keys($data))
            && is_string($data['request_id']) && Str::isUuid($data['request_id']) && strtolower($data['request_id']) === $data['request_id']);
        Guard::require(match ($action) {
            'open' => is_int($data['device_id']) && $data['device_id'] > 0 && is_string($data['group']),
            'manual' => $data['reason'] === 'SENSOR_EXHAUSTED' && is_string($data['group']) && $data['values'] instanceof \stdClass,
            'request' => $data['reason'] === 'REQUEST_KADER',
            'transition' => in_array($data['action'], ['ACKNOWLEDGE','RESOLVE'], true),
        });
        if (isset($data['values'])) {
            $data['values'] = (array) $data['values'];
        }
        return $data;
    }
}
