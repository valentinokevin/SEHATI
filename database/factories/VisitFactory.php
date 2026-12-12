<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\Visit;
use Illuminate\Support\Str;

final class VisitFactory extends FixtureFactory
{
    protected $model = Visit::class;
    public function definition(): array { return ['status'=>'PENDING']; }

}
