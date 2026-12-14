<?php
declare(strict_types=1);
namespace Database\Seeders;

use App\Enums\Role;
use App\Models\PatientProfile;
use App\Models\User;
use RuntimeException;

/** Reserved non-population identifiers for the academic demo only. */
final class SyntheticLoginIdentity
{
    public const SCENARIOS = [
        'P01'=>'0000000000000001',
        'P02'=>'0000000000000002',
        'P03'=>'0000000000000003',
    ];
    public const MANIFEST_BLOB = '434852261fc0e292ed82999f6bad865a6fc5cf5f';
    public const LOCK = 613120261223;

    public static function scenarioNik(string $key): string
    {
        return self::SCENARIOS[$key] ?? throw new RuntimeException('Unknown synthetic scenario.');
    }
    public static function isFactoryNik(string $nik): bool
    {
        return preg_match('/\A0000009[0-9]{9}\z/', $nik) === 1;
    }
    public static function lock(): void
    {
        $db = SeedSafety::accounts();
        if ($db->transactionLevel() < 1) throw new RuntimeException('Synthetic identity requires a transaction.');
        $lock = $db->selectOne('SELECT pg_try_advisory_xact_lock('.self::LOCK.') AS acquired');
        if (!$lock->acquired) throw new RuntimeException('Another scenario seed is active.');
    }

    /** Only the exact approved catalog row may be created or converted; never adopt an arbitrary profile. */
    public static function ensureProfile(User $user, string $key): PatientProfile
    {
        $db = SeedSafety::accounts();
        self::lock();
        [$source,$manifest] = ScenarioFixtureSeeder::catalog();
        $nik = self::scenarioNik($key);
        $legacy = 'SEHATI-FIXTURE-'.$key;
        $m = $manifest['scenarios'][$key];
        $f = collect($source['fixtures'])->firstWhere('key',$key);
        $account = User::query()->whereKey($user->getKey())->lockForUpdate()->first();
        $name = $key === 'P01' ? 'Demo WARGA' : 'Demo '.$key;
        if (!$account || $account->role !== Role::WARGA || $account->email !== $m['email'] || $account->name !== $name
            || $account->getConnection() !== $db) {
            throw new RuntimeException('Synthetic fixture collision: account linkage.');
        }
        $attrs = ['user_id'=>$account->id,'name'=>$f['name'],'birth_date'=>$f['birth_date']??null,'sex'=>$f['sex'],'synthetic_identity'=>$nik];
        $row = PatientProfile::query()->whereKey($m['patient_id'])->lockForUpdate()->first();
        $other = PatientProfile::query()->where('id','<>',$m['patient_id'])
            ->where(function ($q) use ($account,$nik,$legacy) {
                $q->where('user_id',$account->id)->orWhereIn('synthetic_identity',[$nik,$legacy]);
            })->lockForUpdate()->first();
        if ($other !== null) throw new RuntimeException('Synthetic fixture collision: profile identity or owner.');
        if ($row === null) {
            $row = new PatientProfile();
            $row->forceFill(['id'=>$m['patient_id']]+$attrs)->saveOrFail();
            return $row->refresh();
        }
        if ($row->user_id !== $account->id || $row->name !== $attrs['name'] || $row->birth_date?->toDateString() !== $attrs['birth_date']
            || $row->sex !== $attrs['sex'] || !in_array($row->synthetic_identity,[$legacy,$nik],true)) {
            throw new RuntimeException('Synthetic fixture collision: profile attributes.');
        }
        if ($row->synthetic_identity === $legacy) {
            // No rewrite of identity evidence. Stop for review if this old identifier was used there.
            if ($db->getSchemaBuilder()->hasTable('identity_verifications') && $db->table('identity_verifications')
                ->where('synthetic_identity',$legacy)->exists()) {
                throw new RuntimeException('Synthetic fixture collision: legacy verification evidence.');
            }
            // Preserve UUID, relations, timestamps and every other field; exact-value CAS update.
            $n = $db->table('patient_profiles')->where('id',$row->id)->where('user_id',$account->id)
                ->where('synthetic_identity',$legacy)->update(['synthetic_identity'=>$nik]);
            if ($n !== 1) throw new RuntimeException('Synthetic fixture collision: identity changed concurrently.');
        }
        return $row->refresh();
    }
}
