<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\Consent;
use Illuminate\Support\Str;

final class ConsentFactory extends FixtureFactory
{
    protected $model = Consent::class;
    public function definition(): array { return ['purpose'=>'SCREENING', 'consenter_capacity'=>'SELF', 'policy_version'=>'fixture-test-1', 'accepted'=>true, 'decided_at'=>'2026-10-08T01:00:00+00:00']; }

}
