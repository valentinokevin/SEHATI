<?php

declare(strict_types=1);

namespace App\Services\Synchronization;

use App\Services\Screening\Binding;
use Illuminate\Http\Request;

final class QueueScope
{
    /** A cleanup locator only. Possession cannot authorize a read, write or decryption. */
    public static function locator(Request $request): ?string
    {
        $marker = $request->session()->get(Binding::MARKER);
        $actor = $request->user('web');
        $session = $request->session()->getId();
        if (!$actor || !is_array($marker) || ($marker['user'] ?? null) !== $actor->id
            || ($marker['session'] ?? null) !== hash('sha256', $session)
            || !isset($marker['context'], $marker['interaction'])) {
            return null;
        }

        return hash_hmac('sha256', 'sync-cleanup|'.$actor->id.'|'.$session.'|'.$marker['context'].'|'.$marker['interaction'],
            config('app.key'));
    }
}
