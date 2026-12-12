<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\Measurement;
use Illuminate\Support\Str;

final class MeasurementFactory extends FixtureFactory
{
    protected $model = Measurement::class;
    public function definition(): array { return ['parameter'=>'spo2','unit'=>'%','value'=>'96.0000','source'=>'MANUAL','quality'=>'VALID','method'=>'fixture-test','measured_at'=>'2026-10-08T01:05:00+00:00','payload_hash'=>hash('sha256',(string) Str::uuid())]; }
    public function unavailable(): static { return $this->state(['value'=>null,'quality'=>'UNAVAILABLE','error_reason'=>'Synthetic test missing measurement']); }
}
