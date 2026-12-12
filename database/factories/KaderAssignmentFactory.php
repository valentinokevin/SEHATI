<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\KaderAssignment;
use Illuminate\Support\Str;

final class KaderAssignmentFactory extends FixtureFactory
{
    protected $model = KaderAssignment::class;
    public function definition(): array { return ['is_active'=>true]; }

}
