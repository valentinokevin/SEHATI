<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\Device;
use Illuminate\Support\Str;

final class DeviceFactory extends FixtureFactory
{
    protected $model = Device::class;
    public function definition(): array { return ['code'=>'FACTORY-D-'.Str::uuid(), 'device_type'=>'PULSE_OXIMETER', 'status'=>'DISCONNECTED', 'is_authorized'=>false, 'simulated'=>true]; }

}
