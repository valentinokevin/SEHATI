<?php

declare(strict_types=1);

return [
    // PD-09: one initial attempt and two additional retries.
    'initial_attempt' => 0,
    'max_retries' => 2,
    'max_attempts' => 3,
    'timeout_seconds' => 30,
];
