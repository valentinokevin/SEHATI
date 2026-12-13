<?php

declare(strict_types=1);
namespace App\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\{Visit, PatientProfile, Kiosk, Appointment, Measurement, EwsAssessment, DoctorReview, Prescription, Referral, SynchronizationRecord};
use App\Policies\{VisitPolicy, PatientProfilePolicy, KioskPolicy, AppointmentPolicy, VisitLinkedPolicy};
class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}
    public function boot(): void
    {
        Gate::policy(Visit::class, VisitPolicy::class);
        Gate::policy(PatientProfile::class, PatientProfilePolicy::class);
        Gate::policy(Kiosk::class, KioskPolicy::class);
        Gate::policy(Appointment::class, AppointmentPolicy::class);
        foreach ([Measurement::class, EwsAssessment::class, DoctorReview::class, Prescription::class, Referral::class, SynchronizationRecord::class] as $model) {
            Gate::policy($model, VisitLinkedPolicy::class);
        }
    }
}
