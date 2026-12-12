<?php
declare(strict_types=1);
namespace Database\Factories;
use Database\Seeders\SeedSafety;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/** Explicit test-only factories. No implicit creation of parent records. */
abstract class FixtureFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterMaking(static function (Model $model): void {
            $db = SeedSafety::testing();
            if ($model->getConnection() !== $db) throw new \RuntimeException('Factory connection mismatch.');
        });
    }
}
