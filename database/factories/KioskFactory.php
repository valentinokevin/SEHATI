<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\Kiosk;
use Illuminate\Support\Str;

final class KioskFactory extends FixtureFactory
{
    protected $model = Kiosk::class;
    public function definition(): array { return ['code'=>'FACTORY-K-'.Str::uuid(), 'name'=>'Synthetic kiosk', 'location'=>'Synthetic location', 'status'=>'INACTIVE', 'connectivity'=>'UNKNOWN']; }

}
