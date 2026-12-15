<?php

declare(strict_types=1);
namespace Tests\Unit;
use App\Services\Identity\NewPatientRegistrationService;
use PHPUnit\Framework\TestCase;
final class NewPatientConflictTest extends TestCase
{
    public function test_only_known_uniqueness_violations_map_to_conflict(): void
    {
        foreach(self::cases() as [$state,$constraint,$expected]){
            $e=new \PDOException('Synthetic test error');$e->errorInfo=[$state,7,'duplicate key value violates unique constraint "'.$constraint.'"'];
            self::assertSame($expected,NewPatientRegistrationService::isDuplicate($e));
        }
    }
    public static function cases(): array
    {
        return [['23505','patient_profiles_user_id_unique',true],['23505','patient_profiles_synthetic_identity_unique',true],['23505','patient_profiles_pkey',false],['23505','other_constraint',false],['23503','patient_profiles_user_id_unique',false],['23505','patient_profiles_user_id_unique_extra',false]];
    }
}
