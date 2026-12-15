<?php

declare(strict_types=1);
namespace App\Http\Middleware;

use App\Models\{Device, Visit};
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Validator};
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** Envelope and scope only. No clinical or sync data is persisted by this checkpoint. */
final class AuthorizeTechnicalRequest
{
    public const PARAMETERS = [
        'systolic'=>['BLOOD_PRESSURE','mmHg'], 'diastolic'=>['BLOOD_PRESSURE','mmHg'],
        'spo2'=>['PULSE_OXIMETER','%'], 'pulse'=>['PULSE_OXIMETER','bpm'],
        'temperature'=>['THERMOMETER','°C'], 'weight'=>['SCALE','kg'], 'height'=>['HEIGHT','cm'],
    ];
    private function invalid(array $errors): Response
    {
        return response()->json(['message'=>'Data permintaan tidak valid.','errors'=>$errors], 422);
    }
    private function forbidden(): Response
    {
        return response()->json(['message'=>'Resource tidak diizinkan.'], 403);
    }
    private function timestampValid(mixed $value): bool
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/D', $value)) return false;
        try {
            $date = new \DateTimeImmutable($value);
            $errors = \DateTimeImmutable::getLastErrors();
            return ($errors===false || ($errors['warning_count']===0 && $errors['error_count']===0)) && $date <= now();
        } catch (\Exception) { return false; }
    }
    public function handle(Request $request, Closure $next, string $kind): Response
    {
        $device = $request->attributes->get('sehati.technical_device');
        if (!$device instanceof Device || !in_array($kind, ['measurement','sync'], true)) return $this->forbidden();
        if (!$request->isJson() || strlen($request->getContent())>65536) return $this->invalid(['body'=>['JSON object maksimal 64 KiB diperlukan.']]);
        try { $raw = json_decode($request->getContent(), false, 64, JSON_THROW_ON_ERROR); }
        catch (\JsonException) { return $this->invalid(['body'=>['JSON tidak valid.']]); }
        if (!$raw instanceof \stdClass) return $this->invalid(['body'=>['JSON object diperlukan.']]);
        $body = $request->json()->all(); // Never accept required identifiers from query string.
        $rules = ['event_id'=>['required','uuid'], 'visit_id'=>['required','uuid'], 'kiosk_id'=>['sometimes','required','integer','min:1'],
            'device_id'=>[$kind==='measurement'?'required':'sometimes','required','integer','min:1']];
        $rules += $kind==='measurement' ? [
            'parameter'=>['required', Rule::in(array_keys(self::PARAMETERS))],
            'value'=>['present','nullable','numeric','required_if:quality,VALID'],
            'unit'=>['required','string','max:16'], 'quality'=>['required',Rule::in(['VALID','RETRY_REQUIRED','UNAVAILABLE'])],
            'measured_at'=>['required','string','max:40'],
        ] : ['version'=>['required','string','max:32'], 'payload'=>['required','array'], 'original_at'=>['required','string','max:40']];
        $validator = Validator::make($body, $rules);
        if ($validator->fails()) return $this->invalid($validator->errors()->toArray());
        $data = $validator->validated();
        $time = $kind==='measurement'?'measured_at':'original_at';
        if (!$this->timestampValid($data[$time])) return $this->invalid([$time=>['Timestamp ISO 8601 dengan offset, bukan masa depan, diperlukan.']]);
        if ((isset($data['device_id']) && (string)$data['device_id'] !== (string)$device->getKey())
            || (isset($data['kiosk_id']) && (string)$data['kiosk_id'] !== (string)$device->kiosk_id)) return $this->forbidden();
        $visit = Visit::query()->whereKey($data['visit_id'])->where('kiosk_id', $device->kiosk_id)->first();
        if (!$visit) return $this->forbidden();
        if ($kind==='measurement') {
            [$type,$unit] = self::PARAMETERS[$data['parameter']];
            if ($device->device_type->value !== $type && $device->device_type->value !== 'GATEWAY') return $this->forbidden();
            if ($data['unit'] !== $unit) return $this->invalid(['unit'=>['Satuan tidak sesuai parameter.']]);
            if ($data['quality']==='UNAVAILABLE' && $data['value']!==null) return $this->invalid(['value'=>['Nilai UNAVAILABLE harus null.']]);
            if ($data['value']!==null && (!is_finite((float)$data['value']) || abs((float)$data['value'])>=100000000)) return $this->invalid(['value'=>['Nilai di luar representasi numeric(12,4).']]);
            // Bind an explicit offset: Query Builder's DateTime binding can omit it,
            // causing PostgreSQL to interpret the cutoff in its session TimeZone.
            $cutoff = now()->toIso8601String();
            $active = Visit::query()->whereKey($visit->getKey())->where('kiosk_id',$device->kiosk_id)
                ->where('status','IN_PROGRESS')->whereNotNull('started_at')->where('started_at','<=',$cutoff)->exists()
                && DB::table('kiosk_sessions')->where('kiosk_id',$device->kiosk_id)->where('visit_id',$visit->getKey())
                    ->where('patient_profile_id',$visit->patient_profile_id)->where('kind','SCREENING')->whereNull('closed_at')
                    ->where('opened_at','<=',$cutoff)->exists();
            if (!$active) return $this->forbidden();
        } else {
            if ($device->device_type->value !== 'GATEWAY') return $this->forbidden();
            if (!isset($raw->payload) || !$raw->payload instanceof \stdClass) return $this->invalid(['payload'=>['Payload harus JSON object.']]);
            // Delayed sync can refer to a historical visit from this kiosk; the inner payload is UNTRUSTED.
            // F7 must authorize every nested event/reference and verify canonical hash before any persistence.
        }
        $request->attributes->set('sehati.technical_visit', $visit);
        $request->attributes->set('sehati.technical_envelope', $data);
        return $next($request);
    }
}
