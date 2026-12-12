<?php

declare(strict_types=1);

// Human clients use the web guard + CSRF, never Sanctum's session fallback.
// Sanctum merges the remaining package defaults; per-token expiry is mandatory in our middleware.
return ['guard' => [], 'expiration' => null];
