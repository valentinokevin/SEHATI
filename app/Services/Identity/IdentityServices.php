<?php

declare(strict_types=1);
namespace App\Services\Identity;

use App\Integrations\Identity\FixtureRegistry;
use App\Integrations\OCR\MockOcrProvider;
use App\Integrations\Dukcapil\MockDukcapilProvider;

/** Explicit composition root; no container bindings/routes modified in F2.1.3. */
final readonly class IdentityServices
{
    private function __construct(public PreVisitContextService $contexts,public IdentityConsentService $consents,public IdentityVerificationService $verification,public IdentityPreActivationLifecycle $lifecycle,public ExistingPatientService $existingPatients,public NewPatientRegistrationService $newPatients) {}
    public static function make(bool $durable = false): self
    {
        if(!$durable && !app()->environment('testing'))throw new IdentityServiceException(503);
        if($durable && (!class_exists(\App\Http\Middleware\IdentitySerializedStartSession::class) || !class_exists(IdentityPersistedSession::class)))throw new IdentityServiceException(503);
        if(config('sehati.identity.mode')!=='fixture_only')throw new IdentityServiceException(503);
        try{$registry=FixtureRegistry::fromDirectory(database_path('fixtures/identity_v1'));}
        catch(\Throwable){throw new IdentityServiceException(503);}
        $contexts=new PreVisitContextService($registry,$durable);$consents=new IdentityConsentService($contexts);
        $verification=new IdentityVerificationService($registry,$contexts,$consents,new MockOcrProvider($registry),new MockDukcapilProvider($registry));
        return new self($contexts,$consents,$verification,new IdentityPreActivationLifecycle($contexts),new ExistingPatientService($registry,$contexts,$verification),new NewPatientRegistrationService($registry,$contexts,$verification));
    }
}
