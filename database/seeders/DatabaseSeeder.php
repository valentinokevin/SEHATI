<?php

declare(strict_types=1);

namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\User;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        if (!app()->environment('local','testing')) { throw new \RuntimeException('Seeder demo lokal dilarang pada deployment.'); }
        $password = config('sehati.demo_password');
        if (!is_string($password) || strlen($password)<12) { throw new \RuntimeException('Isi SEHATI_DEMO_PASSWORD minimal 12 karakter pada .env lokal.'); }
        foreach (['WARGA','KADER','DOKTER'] as $role) {
            $user=User::firstOrNew(['email'=>strtolower($role).'@example.test']);
            if (!$user->exists) { $user->forceFill(['name'=>'Demo '.$role,'role'=>$role,'password'=>$password])->save(); }
        }
    }
}
