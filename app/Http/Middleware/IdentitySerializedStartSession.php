<?php

declare(strict_types=1);
namespace App\Http\Middleware;

use Closure;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\DB;

/** Serialize database-backed web sessions through read, action and write-back. */
final class IdentitySerializedStartSession extends StartSession
{
    public const ATTRIBUTE = 'sehati.identity.session.serialized';
    private const LOCK_ATTRIBUTE = 'sehati.identity.session.locked';
    public const CONNECTION = 'sehati_session_lock';
    public const LOCK_NAMESPACE = 'sehati.web.session.v1';

    public function handle($request, Closure $next)
    {
        $request->attributes->remove(self::ATTRIBUTE);
        $request->attributes->remove(self::LOCK_ATTRIBUTE);
        if (config('session.driver') !== 'database') {
            // The accepted unit/feature suite uses the array driver explicitly.
            return app()->environment('testing') && config('session.driver') === 'array'
                ? parent::handle($request, $next) : $this->blocked(503);
        }
        $default = config('database.default');
        $connection = config('database.connections.'.$default);
        if (!is_array($connection) || ($connection['driver'] ?? null) !== 'pgsql'
            || config('session.encrypt') !== true || config('session.table') !== 'sessions'
            || !in_array(config('session.connection'), [null, $default], true)) return $this->blocked(503);
        $name = config('session.cookie');
        $id = $request->cookies->get($name);
        if (!is_string($id) || !preg_match('/^[A-Za-z0-9]{40}$/D', $id)) {
            $request->cookies->remove($name);
            return parent::handle($request, $next);
        }
        // A separate transaction pins the advisory lock to one PG backend even with transaction pooling.
        // Business transactions are on the original connection; never wrap provider calls in them.
        $lock = null;
        try {
            config(['database.connections.'.self::CONNECTION => $connection]);
            DB::purge(self::CONNECTION);
            $lock = DB::connection(self::CONNECTION);
            $lock->beginTransaction();
            $held = $lock->selectOne('SELECT pg_try_advisory_xact_lock(hashtext(?),hashtext(?)) AS held', [self::LOCK_NAMESPACE, $id]);
            if ($held->held !== true) { $lock->rollBack(); DB::purge(self::CONNECTION); return $this->blocked(409); }
            $request->attributes->set(self::LOCK_ATTRIBUTE, $id);
            // A replayed deleted/expired identifier must not be reinserted by StartSession.
            $row = DB::table('sessions')->where('id', $id)->first(['last_activity']);
            $t = now()->timestamp;
            if (!$row || (int)$row->last_activity > $t || $t - (int)$row->last_activity >= 900) {
                $request->cookies->remove($name);
            } else {
                $request->attributes->set(self::ATTRIBUTE, $id);
            }
        } catch (\Throwable) {
            if ($lock) { try { if ($lock->transactionLevel() > 0) $lock->rollBack(); } catch (\Throwable) {} }
            DB::purge(self::CONNECTION);
            $request->attributes->remove(self::LOCK_ATTRIBUTE);
            return $this->blocked(503);
        }
        // Keep lock through parent middleware's session read, action AND save.
        try { return parent::handle($request, $next); }
        catch (\App\Services\Identity\IdentityServiceException $e) {
            if ($e->httpStatus !== 503) throw $e;
            return $this->blocked(503);
        }
        finally {
            $request->attributes->remove(self::ATTRIBUTE);
            $request->attributes->remove(self::LOCK_ATTRIBUTE);
            try { if ($lock->transactionLevel() > 0) $lock->rollBack(); }
            catch (\Throwable) { /* A lost connection cannot retain this lock. */ }
            finally { DB::purge(self::CONNECTION); }
        }
    }
    // Laravel calls this after the action and before returning the response.
    protected function saveSession($request)
    {
        $locked=$request->attributes->get(self::LOCK_ATTRIBUTE);
        if (is_string($locked)) {
            self::assertHeld($locked);
            // Normal rotation destroys the old row and assigns a fresh ID.
            // With no rotation, do not recreate a row deleted by an external writer.
            if ($request->attributes->get(self::ATTRIBUTE)===$locked && $request->session()->getId()===$locked
                && !DB::table('sessions')->where('id',$locked)->exists()) {
                throw new \App\Services\Identity\IdentityServiceException(503);
            }
        }
        parent::saveSession($request);
    }
    public static function assertHeld(string $id): void
    {
        // A lock connection killed by the database is not a valid request boundary.
        try {
            $lock=DB::connection(self::CONNECTION);
            if ($lock->transactionLevel()<1) throw new \RuntimeException('Session lock lost.');
            $row=$lock->selectOne("SELECT EXISTS(SELECT 1 FROM pg_locks WHERE locktype='advisory' AND pid=pg_backend_pid() AND granted AND objsubid=2 AND classid::bigint=(hashtext(?)::bigint & 4294967295) AND objid::bigint=(hashtext(?)::bigint & 4294967295)) AS held",[self::LOCK_NAMESPACE,$id]);
            if ($row->held!==true) throw new \RuntimeException('Session lock lost.');
        } catch (\Throwable) { throw new \App\Services\Identity\IdentityServiceException(503); }
    }
    private function blocked(int $status)
    {
        return response()->json(['message'=>$status===409?'Sesi sedang memproses permintaan lain. Coba kembali.':'Layanan sementara tidak tersedia.'], $status,
            ['Cache-Control'=>'no-store, private','Pragma'=>'no-cache']);
    }
}
