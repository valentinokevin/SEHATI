<?php

declare(strict_types=1);
namespace App\Policies;
use App\Enums\Role;
use App\Models\{User, Measurement, EwsAssessment, DoctorReview, Prescription, Referral, SynchronizationRecord};
use App\Services\Auth\ResourceScope;
use Illuminate\Database\Eloquent\Model;
final class VisitLinkedPolicy
{
    public function __construct(private ResourceScope $scope) {}
    public function view(User $user, Model $record): bool
    {
        if (!$record->exists || !in_array($record::class, [Measurement::class, EwsAssessment::class,
            DoctorReview::class, Prescription::class, Referral::class, SynchronizationRecord::class], true)) return false;
        // Read the persisted FK, not a potentially modified in-memory attribute.
        $row = $record->newQuery()->whereKey($record->getKey())->first();
        if (!$row || !$this->scope->visitAllowed($user, $row->visit_id)) return false;
        if ($row instanceof DoctorReview || $row instanceof Prescription || $row instanceof Referral) {
            if ($user->role === Role::KADER) return false;
            // Draft clinical content must not be exposed to a citizen.
            if ($user->role === Role::WARGA && $row instanceof DoctorReview) return $row->status->value === 'COMPLETED';
            if ($user->role === Role::WARGA && $row instanceof Prescription) return $row->status->value === 'ISSUED';
            if ($user->role === Role::WARGA && $row instanceof Referral) return $row->status->value !== 'CANCELLED';
        }
        return true;
    }
}
