<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AuthController;
use App\Http\Middleware\AuthorizeResource;
Route::redirect('/', '/warga/home');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class,'show'])->name('login');
    Route::get('/dokter/login', [AuthController::class,'doctor'])->name('dokter.login');
    Route::post('/login', [AuthController::class,'login'])->middleware('throttle:human-login')->name('login.store');
    Route::get('/warga/login', [AuthController::class,'warga'])->name('warga.login');
    Route::post('/warga/login', [AuthController::class,'loginWarga'])->middleware('throttle:human-login')->name('warga.login.store');
});
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [AuthController::class,'dashboard'])->name('dashboard');
    Route::post('/logout', [AuthController::class,'logout'])->name('logout');
});
Route::get('/warga/home', [App\Http\Controllers\Web\HomeController::class,'show'])->name('warga.home');
Route::get('/warga/identity/choose', [App\Http\Controllers\Web\IdentityController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.identity.choose');
Route::get('/warga/identity/identify', [App\Http\Controllers\Web\IdentityController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.identity.identify');
Route::get('/warga/identity/register', [App\Http\Controllers\Web\IdentityController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.identity.register');
Route::get('/warga/profile/confirm', [App\Http\Controllers\Web\PatientController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.profile.confirm');
Route::get('/warga/screening/symptoms', [App\Http\Controllers\Web\ScreeningController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.screening.symptoms');
Route::get('/warga/screening/consent', [App\Http\Controllers\Web\ScreeningController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.screening.consent');
Route::get('/warga/screening/plan', [App\Http\Controllers\Web\ScreeningController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.screening.plan');
Route::get('/warga/screening/measurement', [App\Http\Controllers\Web\MeasurementController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.screening.measurement');
Route::get('/warga/screening/validate', [App\Http\Controllers\Web\MeasurementController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.screening.validate');
Route::get('/warga/screening/error', [App\Http\Controllers\Web\MeasurementController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.screening.error');
Route::get('/warga/ews/processing', [App\Http\Controllers\Web\EwsController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.ews.processing');
Route::get('/warga/ews/result', [App\Http\Controllers\Web\EwsController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.ews.result');
Route::get('/warga/emergency/help', [App\Http\Controllers\Web\EmergencyController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.emergency.help');
Route::get('/warga/sync/status', [App\Http\Controllers\Web\SyncController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.sync.status');
Route::get('/warga/review/status', [App\Http\Controllers\Web\ReviewController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.review.status');
Route::get('/warga/telemedicine/choose', [App\Http\Controllers\Web\AppointmentController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.telemedicine.choose');
Route::get('/warga/appointment/slots', [App\Http\Controllers\Web\AppointmentController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.appointment.slots');
Route::get('/warga/telemedicine/session', [App\Http\Controllers\Web\ConsultationController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.telemedicine.session');
Route::get('/warga/review/instructions', [App\Http\Controllers\Web\ReviewController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.review.instructions');
Route::get('/warga/screening/finish', [App\Http\Controllers\Web\ScreeningController::class,'show'])->middleware(['auth','role:WARGA'])->name('warga.screening.finish');
Route::get('/warga/history/verify', [App\Http\Controllers\Web\HistoryController::class,'verify'])->middleware(['auth','role:WARGA'])->name('warga.history.verify');
Route::post('/warga/history/verify', [App\Http\Controllers\Web\HistoryController::class,'confirm'])->middleware(['auth','role:WARGA','throttle:5,1'])->name('warga.history.confirm');
Route::get('/warga/history/index', [App\Http\Controllers\Web\HistoryController::class,'show'])->middleware(['auth','role:WARGA','history.reauth'])->name('warga.history.index');
Route::get('/warga/history/show', [App\Http\Controllers\Web\HistoryController::class,'show'])->middleware(['auth','role:WARGA','history.reauth'])->name('warga.history.show');
Route::get('/warga/profile/edit', [App\Http\Controllers\Web\PatientController::class,'show'])->middleware(['auth','role:WARGA','history.reauth'])->name('warga.profile.edit');
Route::get('/kader/kiosk/activate', [App\Http\Controllers\Web\KioskController::class,'show'])->middleware(['auth','role:KADER'])->name('kader.kiosk.activate');
Route::get('/kader/assistance/show', [App\Http\Controllers\Web\AssistanceController::class,'show'])->middleware(['auth','role:KADER'])->name('kader.assistance.show');
Route::get('/kader/kiosk/close', [App\Http\Controllers\Web\KioskController::class,'show'])->middleware(['auth','role:KADER'])->name('kader.kiosk.close');
Route::get('/kader/measurement/manual', [App\Http\Controllers\Web\MeasurementController::class,'show'])->middleware(['auth','role:KADER'])->name('kader.measurement.manual');
Route::get('/dokter/dashboard', [App\Http\Controllers\Web\DashboardController::class,'show'])->middleware(['auth','role:DOKTER'])->name('dokter.dashboard');
Route::get('/dokter/queue/index', [App\Http\Controllers\Web\ReviewController::class,'show'])->middleware(['auth','role:DOKTER'])->name('dokter.queue.index');
Route::get('/dokter/queue/show', [App\Http\Controllers\Web\ReviewController::class,'show'])->middleware(['auth','role:DOKTER'])->name('dokter.queue.show');
Route::get('/dokter/review/edit', [App\Http\Controllers\Web\ReviewController::class,'show'])->middleware(['auth','role:DOKTER'])->name('dokter.review.edit');
Route::get('/dokter/prescription/edit', [App\Http\Controllers\Web\PrescriptionController::class,'show'])->middleware(['auth','role:DOKTER'])->name('dokter.prescription.edit');
Route::get('/dokter/appointment/index', [App\Http\Controllers\Web\AppointmentController::class,'show'])->middleware(['auth','role:DOKTER'])->name('dokter.appointment.index');
Route::get('/dokter/telemedicine/session', [App\Http\Controllers\Web\ConsultationController::class,'show'])->middleware(['auth','role:DOKTER'])->name('dokter.telemedicine.session');
Route::get('/dokter/referral/edit', [App\Http\Controllers\Web\ReferralController::class,'show'])->middleware(['auth','role:DOKTER'])->name('dokter.referral.edit');
Route::get('/dokter/history/index', [App\Http\Controllers\Web\HistoryController::class,'show'])->middleware(['auth','role:DOKTER'])->name('dokter.history.index');
Route::get('/dokter/history/show', [App\Http\Controllers\Web\HistoryController::class,'show'])->middleware(['auth','role:DOKTER'])->name('dokter.history.show');
Route::get('/dokter/profile/edit', [App\Http\Controllers\Web\DoctorProfileController::class,'show'])->middleware(['auth','role:DOKTER'])->name('dokter.profile.edit');

// JSON endpoints for same-origin Blade/Fetch. Session + CSRF from web middleware.
// Restricted enrollment guest routes: explicit guest-only durable controller checks, not a new guard.
Route::post('api/v1/enrollment/pairing/start', [App\Http\Controllers\Api\V1\EnrollmentApiController::class,'start'])->name('api.v1.enrollment.pairing.start');
Route::post('api/v1/enrollment/pairing/redeem', [App\Http\Controllers\Api\V1\EnrollmentApiController::class,'redeem'])->name('api.v1.enrollment.pairing.redeem');
Route::post('api/v1/enrollment/consent', [App\Http\Controllers\Api\V1\EnrollmentApiController::class,'consent'])->name('api.v1.enrollment.consent');
Route::post('api/v1/enrollment/verify', [App\Http\Controllers\Api\V1\EnrollmentApiController::class,'verify'])->name('api.v1.enrollment.verify');
Route::post('api/v1/enrollment/complete', [App\Http\Controllers\Api\V1\EnrollmentApiController::class,'complete'])->name('api.v1.enrollment.complete');
Route::post('api/v1/enrollment/cancel', [App\Http\Controllers\Api\V1\EnrollmentApiController::class,'cancel'])->name('api.v1.enrollment.cancel');

Route::prefix('api/v1')->middleware('auth')->group(function () {
    Route::get('patients/{patient}/health-profile', [App\Http\Controllers\Api\V1\HealthProfileApiController::class, 'show'])
        ->whereUuid('patient')->middleware(['role:WARGA', 'history.reauth'])->name('api.v1.patients.health-profile.show');
    Route::post('screening/symptoms/validate', [App\Http\Controllers\Api\V1\HealthProfileApiController::class, 'symptoms'])
        ->middleware('role:WARGA')->name('api.v1.screening.symptoms.validate');
    Route::post('identity/guardian/contexts', [App\Http\Controllers\Api\V1\GuardianApiController::class,'reserve'])->middleware('role:KADER')->name('api.v1.identity.guardian.contexts.store');
    Route::post('identity/guardian/consents', [App\Http\Controllers\Api\V1\GuardianApiController::class,'consent'])->middleware('role:WARGA')->name('api.v1.identity.guardian.consents.store');
    Route::post('identity/guardian/verifications', [App\Http\Controllers\Api\V1\GuardianApiController::class,'verify'])->middleware('role:KADER')->name('api.v1.identity.guardian.verifications.store');
    Route::post('identity/guardian/grants', [App\Http\Controllers\Api\V1\GuardianApiController::class,'complete'])->middleware('role:WARGA')->name('api.v1.identity.guardian.grants.store');
    Route::post('identity/guardian/contexts/{context}/withdraw', [App\Http\Controllers\Api\V1\GuardianApiController::class,'withdraw'])->middleware('role:WARGA')->whereUuid('context')->name('api.v1.identity.guardian.contexts.withdraw');
    Route::post('identity/guardian/contexts/{context}/cancel', [App\Http\Controllers\Api\V1\GuardianApiController::class,'cancel'])->middleware('role:KADER')->whereUuid('context')->name('api.v1.identity.guardian.contexts.cancel');
    Route::post('identity/guardian/consents/{consent}/revoke', [App\Http\Controllers\Api\V1\GuardianApiController::class,'revoke'])->middleware('role:WARGA,KADER')->whereUuid('consent')->name('api.v1.identity.guardian.consents.revoke');
    Route::post('enrollment/pairing/authorize', [App\Http\Controllers\Api\V1\EnrollmentApiController::class,'authorizePair'])->middleware('role:KADER')->name('api.v1.enrollment.pairing.authorize');
    Route::post('enrollment/reservation/cancel', [App\Http\Controllers\Api\V1\EnrollmentApiController::class,'cancelReservation'])->middleware('role:KADER')->name('api.v1.enrollment.reservation.cancel');

    Route::post('identity/contexts', [App\Http\Controllers\Api\V1\IdentityApiController::class,'reserve'])->middleware('role:KADER')->name('api.v1.identity.contexts.store');
    Route::post('identity/contexts/{context}/cancel', [App\Http\Controllers\Api\V1\IdentityApiController::class,'cancel'])->middleware('role:KADER')->whereUuid('context')->name('api.v1.identity.contexts.cancel');
    Route::post('identity/consents', [App\Http\Controllers\Api\V1\IdentityApiController::class,'consent'])->middleware('role:WARGA,KADER')->name('api.v1.identity.consents.store');
    Route::post('identity/consents/{consent}/revoke', [App\Http\Controllers\Api\V1\IdentityApiController::class,'revoke'])->middleware('role:WARGA,KADER')->whereUuid('consent')->name('api.v1.identity.consents.revoke');
    Route::post('identity/verifications', [App\Http\Controllers\Api\V1\IdentityApiController::class,'verify'])->middleware('role:WARGA,KADER')->name('api.v1.identity.verifications.store');
    Route::get('kiosks/{kiosk}/operations', App\Http\Controllers\Api\V1\ScreeningController::class)
        ->where('kiosk', '[1-9][0-9]{0,17}')->middleware('role:KADER')->name('api.v1.f31.operations');
    Route::post('kiosks/{kiosk}/activate', App\Http\Controllers\Api\V1\ScreeningController::class)
        ->where('kiosk', '[1-9][0-9]{0,17}')->middleware('role:KADER')->name('api.v1.f31.activate');
    Route::post('kiosks/{kiosk}/close', App\Http\Controllers\Api\V1\ScreeningController::class)
        ->where('kiosk', '[1-9][0-9]{0,17}')->middleware('role:KADER')->name('api.v1.f31.close');
    Route::post('kiosk-sessions/{context}/handover', App\Http\Controllers\Api\V1\ScreeningController::class)
        ->whereUuid('context')->middleware('role:KADER')->name('api.v1.f31.handover');
    Route::post('kiosk-sessions/{context}/binding-codes', App\Http\Controllers\Api\V1\ScreeningController::class)
        ->whereUuid('context')->middleware('role:KADER')->name('api.v1.f31.codes');
    Route::post('identity/patients/resolve', App\Http\Controllers\Api\V1\ScreeningController::class)
        ->middleware('role:WARGA')->name('api.v1.f31.resolve');
    Route::post('identity/patients/confirm', App\Http\Controllers\Api\V1\ScreeningController::class)
        ->middleware('role:WARGA')->name('api.v1.f31.confirm');
    Route::post('screening/contexts', App\Http\Controllers\Api\V1\ScreeningController::class)
        ->middleware('role:WARGA')->name('api.v1.f31.bind');
    Route::get('screening/context', App\Http\Controllers\Api\V1\ScreeningController::class)
        ->middleware('role:WARGA')->name('api.v1.f31.context');
    Route::post('screening/contexts/{context}/decline', App\Http\Controllers\Api\V1\ScreeningController::class)
        ->whereUuid('context')->middleware('role:WARGA')->name('api.v1.f31.decline');
    Route::post('screening/contexts/{context}/withdraw', App\Http\Controllers\Api\V1\ScreeningController::class)
        ->whereUuid('context')->middleware('role:WARGA')->name('api.v1.f31.withdraw');
    Route::post('visits', App\Http\Controllers\Api\V1\ScreeningController::class)
        ->middleware('role:WARGA')->name('api.v1.f31.accept');
    Route::post('visits/{visit}/start', App\Http\Controllers\Api\V1\ScreeningController::class)
        ->whereUuid('visit')->middleware(['role:WARGA', 'history.reauth'])->name('api.v1.f31.start');
    Route::post('visits/{visit}/cancel', App\Http\Controllers\Api\V1\ScreeningController::class)
        ->whereUuid('visit')->middleware('role:WARGA')->name('api.v1.f31.cancel');
    Route::post('visits/{visit}/symptoms', App\Http\Controllers\Api\V1\ScreeningController::class)
        ->whereUuid('visit')->middleware('role:WARGA')->name('api.v1.f31.symptoms');
    Route::post('patients', App\Http\Controllers\Api\V1\PendingController::class)->middleware('role:WARGA,KADER');
    Route::post('visits/{visit}/measurement-attempts', [App\Http\Controllers\Api\V1\MeasurementController::class, 'workflow'])
        ->defaults('measurement_action', 'open')->middleware(['role:WARGA,KADER', AuthorizeResource::class.':visit,view']);
    Route::post('kiosks/{kiosk}/assistance', [App\Http\Controllers\Api\V1\MeasurementController::class, 'workflow'])
        ->defaults('measurement_action', 'transition')->middleware(['role:KADER', AuthorizeResource::class.':kiosk,assistance']);
    Route::get('visits/{visit}/measurements', [App\Http\Controllers\Api\V1\MeasurementController::class, 'measurements'])->middleware('role:WARGA,KADER,DOKTER')->middleware(AuthorizeResource::class.':visit,view');
    Route::get('visits/{visit}/validation', [App\Http\Controllers\Api\V1\MeasurementController::class, 'validation'])->middleware('role:WARGA,KADER')->middleware(AuthorizeResource::class.':visit,view');
    Route::post('visits/{visit}/manual-measurements', [App\Http\Controllers\Api\V1\MeasurementController::class, 'workflow'])->defaults('measurement_action', 'manual')->middleware('role:KADER')->middleware(AuthorizeResource::class.':visit,manualMeasurement');
    Route::get('visits/{visit}/ews', [App\Http\Controllers\Api\V1\EwsController::class, 'show'])->middleware('role:WARGA,KADER,DOKTER')->middleware(AuthorizeResource::class.':visit,view');
    Route::post('visits/{visit}/ews/confirmations', [App\Http\Controllers\Api\V1\EwsController::class, 'confirm'])->middleware(['role:KADER', AuthorizeResource::class.':visit,view']);
    Route::post('visits/{visit}/assistance', [App\Http\Controllers\Api\V1\MeasurementController::class, 'workflow'])->defaults('measurement_action', 'request')->middleware('role:WARGA,KADER')->middleware(AuthorizeResource::class.':visit,assistance');
    Route::get('visits/{visit}/review', [App\Http\Controllers\Api\V1\DoctorWorkflowController::class, 'show'])->middleware('role:WARGA,KADER,DOKTER')->middleware(AuthorizeResource::class.':visit,readReview');
    Route::get('kiosks/{kiosk}/assistance', [App\Http\Controllers\Api\V1\MeasurementController::class, 'workflow'])->defaults('measurement_action', 'list')->middleware('role:KADER')->middleware(AuthorizeResource::class.':kiosk,assistance');
    Route::get('slots', [App\Http\Controllers\Api\V1\AvailabilityController::class, 'slots'])->middleware('role:WARGA,KADER');
    Route::post('appointments', [App\Http\Controllers\Api\V1\AppointmentController::class, 'book'])->middleware('role:WARGA,KADER')->middleware(AuthorizeResource::class.':booking,book');
    Route::get('appointments/{appointment}/session', [App\Http\Controllers\Api\V1\AppointmentController::class, 'show'])->middleware('role:WARGA,DOKTER')->middleware(AuthorizeResource::class.':appointment,session');
    Route::post('appointments/{appointment}/session', [App\Http\Controllers\Api\V1\AppointmentController::class, 'transition'])->middleware('role:WARGA,KADER,DOKTER')->name('api.v1.appointments.transition');
    Route::get('doctor/queue', [App\Http\Controllers\Api\V1\DoctorWorkflowController::class, 'queue'])->middleware('role:DOKTER');
    Route::get('doctor/appointments', [App\Http\Controllers\Api\V1\AvailabilityController::class, 'doctor'])->middleware('role:DOKTER');
    Route::post('doctor/visits/{visit}/reviews', [App\Http\Controllers\Api\V1\DoctorWorkflowController::class, 'write'])->defaults('doctor_operation', 'review')->middleware('role:DOKTER')->middleware(AuthorizeResource::class.':visit,review');
    Route::post('doctor/visits/{visit}/prescriptions', [App\Http\Controllers\Api\V1\DoctorWorkflowController::class, 'write'])->defaults('doctor_operation', 'prescription')->middleware('role:DOKTER')->middleware(AuthorizeResource::class.':visit,prescribe');
    Route::post('doctor/visits/{visit}/referrals', [App\Http\Controllers\Api\V1\DoctorWorkflowController::class, 'write'])->defaults('doctor_operation', 'referral')->middleware('role:DOKTER')->middleware(AuthorizeResource::class.':visit,refer');
    Route::post('visits/{visit}/sync', [App\Http\Controllers\Web\SyncController::class, 'mock'])->middleware(['role:DOKTER', AuthorizeResource::class.':visit,review'])->name('api.v1.visits.sync.mock');
    Route::get('visits/{visit}/sync', [App\Http\Controllers\Web\SyncController::class, 'status'])->middleware('role:WARGA,KADER,DOKTER')->middleware(AuthorizeResource::class.':visit,view');
});
