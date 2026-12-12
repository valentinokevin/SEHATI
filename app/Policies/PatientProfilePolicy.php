<?php

declare(strict_types=1);
namespace App\Policies;
use App\Models\{User, PatientProfile, Visit};
use App\Services\Auth\ResourceScope;
final class PatientProfilePolicy
{
    public function __construct(private ResourceScope $scope) {}
    public function view(User $user, PatientProfile $patient): bool
    { return $patient->exists && $this->scope->patients($user)->whereKey($patient->getKey())->exists(); }
    public function viewForVisit(User $user, PatientProfile $patient, Visit $visit): bool
    { return $patient->exists && $visit->exists && $this->scope->visits($user)->whereKey($visit->getKey())->where('patient_profile_id', $patient->getKey())->exists(); }
}
