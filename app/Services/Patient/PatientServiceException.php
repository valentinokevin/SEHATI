<?php

declare(strict_types=1);

namespace App\Services\Patient;

final class PatientServiceException extends \RuntimeException
{
    public function __construct(public readonly int $status, public readonly bool $reauthRequired = false)
    {
        parent::__construct('Patient operation rejected.');
    }

    public static function require(bool $valid, int $status = 422): void
    {
        if (! $valid) {
            throw new self($status);
        }
    }
}
