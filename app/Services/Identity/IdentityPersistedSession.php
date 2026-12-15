<?php

declare(strict_types=1);
namespace App\Services\Identity;

use App\Models\User;
use App\Services\Auth\SessionSecurity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Candidate durable session check, to be wired inside every HTTP identity mutation transaction.
 * A missing/deleted session row fails closed even when the in-memory auth marker is still present.
 * This alone does not prove that Laravel's concurrent session write-back cannot resurrect a row. */
final class IdentityPersistedSession
{
    public function assertCurrent(Request $r, User $u): void
    {
        if (!$r->hasSession() || !SessionSecurity::active($r, $u)) throw new IdentityServiceException(401);
        if (config('session.driver') !== 'database' || config('session.encrypt') !== true || config('session.table') !== 'sessions'
            || !in_array(config('session.connection'), [null, config('database.default')], true)
            || DB::transactionLevel() < 1) throw new IdentityServiceException(503);
        $id = $r->session()->getId();
        if (!is_string($id) || !preg_match('/^[A-Za-z0-9]{40}$/D', $id)) throw new IdentityServiceException(401);
        $row = DB::table('sessions')->where('id', $id)->lockForUpdate()->first(['user_id','last_activity']);
        if (!$row || $row->user_id === null || (int)$row->user_id !== (int)$u->id
            || !IdentityRules::validWindow(now()->timestamp, (int)$row->last_activity, SessionSecurity::IDLE_SECONDS)) throw new IdentityServiceException(401);
    }
}
