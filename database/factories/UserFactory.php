<?php

declare(strict_types=1);

namespace Database\Factories;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
class UserFactory extends Factory {
    public function definition(): array { return ['name'=>'Synthetic '.Str::random(8),'email'=>Str::uuid().'@example.test','password'=>Str::random(32),'role'=>'WARGA']; }
}
