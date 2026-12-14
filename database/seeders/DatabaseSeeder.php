<?php
declare(strict_types=1);
namespace Database\Seeders;
use App\Models\User;
use App\Enums\Role;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Preserve three accounts and the exact P01 login profile; no automatic clinical fixture seeding. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $db = SeedSafety::accounts();
        $password = self::demoPassword();
        $db->transaction(function () use ($password): void {
            SyntheticLoginIdentity::lock();
            foreach (Role::cases() as $role) {
                $user = self::ensureAccount(strtolower($role->value).'@example.test', 'Demo '.$role->value, $role, $password);
                if ($role === Role::WARGA) SyntheticLoginIdentity::ensureProfile($user,'P01');
            }
        });
    }
    public static function demoPassword(): string
    {
        $password = config('sehati.demo_password');
        if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
            throw new RuntimeException('Set a private local demo password of 12–72 bytes.');
        }
        return $password;
    }
    /** Call only after SeedSafety guard, within a transaction. Preserve existing password and account. */
    public static function ensureAccount(string $email, string $name, Role $role, string $password): User
    {
        if (SeedSafety::accounts()->transactionLevel() < 1) throw new RuntimeException('Account seed requires a transaction.');
        if (!str_ends_with($email, '@example.test')) throw new RuntimeException('Non-synthetic account blocked.');
        $user = User::where('email', $email)->first();
        if ($user !== null) {
            if ($user->role !== $role || $user->name !== $name) throw new RuntimeException('Synthetic account collision: '.$email);
            return $user;
        }
        $user = new User();
        $user->forceFill(['email'=>$email,'name'=>$name,'role'=>$role,'password'=>$password])->saveOrFail();
        return $user;
    }
}
