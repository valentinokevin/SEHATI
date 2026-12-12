<?php

declare(strict_types=1);
namespace App\Http\Middleware;
use App\Models\{User, Visit, Appointment, Kiosk, DoctorReview};
use App\Enums\Role;
use App\Services\Auth\ResourceScope;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Resolve only the explicit route parameter; never trust a role or actor ID in the body. */
final class AuthorizeResource
{
    public function handle(Request $request, Closure $next, string $resource, string $ability): Response
    {
        $user = $request->user('web');
        abort_unless($user instanceof User, 401);
        if ($resource === 'start') {
            $data = $request->validate(['patient_id'=>['required','uuid'], 'kiosk_id'=>['required','integer','min:1']]);
            $scope = app(ResourceScope::class);
            $allowed = match ($user->role) {
                Role::WARGA => $scope->patients($user)->whereKey($data['patient_id'])->exists()
                    && Kiosk::query()->whereKey($data['kiosk_id'])->exists(),
                Role::KADER => $scope->activePatientAtKiosk($user, $data['patient_id'], (int) $data['kiosk_id']),
                default => false,
            };
            abort_unless($allowed, 403);
            return $next($request);
        }
        $id = $resource === 'booking' ? $request->input('visit_id') : $request->route($resource);
        if ($resource === 'booking') {
            // Validate the minimum agreed input, without implementing booking.
            $request->validate(['visit_id'=>['required','uuid'], 'slot_id'=>['required','integer','min:1']]);
            $resource = 'visit';
        }
        $class = match ($resource) { 'visit'=>Visit::class, 'appointment'=>Appointment::class, 'kiosk'=>Kiosk::class, default=>null };
        abort_unless($class !== null, 403);
        if ($resource === 'kiosk') {
            abort_unless(is_string($id) && preg_match('/^[1-9][0-9]{0,18}$/D', $id) &&
                (strlen($id)<19 || strcmp($id, '9223372036854775807')<=0), 404);
        } else {
            abort_unless(is_string($id) && Str::isUuid($id), 404);
        }
        $model = $class::query()->find($id);
        // Same response for absent and forbidden well-formed IDs to avoid existence disclosure.
        abort_unless($model && Gate::forUser($user)->allows($ability, $model), 403);
        if ($ability === 'prescribe') {
            $data = $request->validate(['review_id'=>['required','uuid']]);
            abort_unless(DoctorReview::query()->whereKey($data['review_id'])
                ->where('visit_id', $model->getKey())->where('doctor_user_id', $user->getKey())->exists(), 403);
        }
        $request->attributes->set('sehati.authorized_resource', $model);
        return $next($request);
    }
}
