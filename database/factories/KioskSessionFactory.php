<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\KioskSession;
use Illuminate\Support\Str;

final class KioskSessionFactory extends FixtureFactory
{
    protected $model = KioskSession::class;
    public function definition(): array { return ['kind'=>'SCREENING', 'opened_at'=>'2026-10-08T01:00:00+00:00']; }

}
