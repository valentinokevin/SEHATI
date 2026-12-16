<?php

declare(strict_types=1);
namespace App\Services\Identity;

use Illuminate\Cache\{DatabaseStore,RateLimiter};
use Illuminate\Support\Facades\{Cache,DB};

/** One 60-second counter per scope, shared across processes on PostgreSQL.
 * Serialize the multi-step Laravel counter/timer operation, not business transactions. */
final class IdentityRateLimit
{
    public const PREFIX='sehati:identity:final:v1:';
    public static function charge(string $scope,int $limit): ?int
    {
        return self::chargeKey(self::PREFIX.$scope, $limit);
    }

    public static function chargeKey(string $key, int $limit): ?int
    {
        try {
            $driver=config('cache.default');
            if ($driver==='array' && app()->environment('testing')) {
                return self::hit(new RateLimiter(Cache::store('array')),$key,$limit);
            }
            if ($driver!=='database' || DB::transactionLevel()!==0) throw new \RuntimeException('Shared cache required outside business transactions.');
            $store=Cache::store('database'); $db=DB::connection();
            if (!$store->getStore() instanceof DatabaseStore || $db->getDriverName()!=='pgsql'
                || $store->getStore()->getConnection()!==$db) throw new \RuntimeException('Shared PostgreSQL cache required.');
            return $db->transaction(function()use($db,$store,$key,$limit){
                $lock=$db->selectOne('SELECT pg_try_advisory_xact_lock(hashtext(?),hashtext(?)) AS held',['sehati.identity.rate.v1',$key]);
                if ($lock->held!==true) throw new \RuntimeException('Rate limit counter busy.');
                return self::hit(new RateLimiter($store),$key,$limit);
            });
        } catch (\Throwable) { throw new IdentityServiceException(503); }
    }
    private static function hit(RateLimiter $limiter,string $key,int $limit): ?int
    {
        // Do not continue incrementing a blocked counter indefinitely.
        if ($limiter->tooManyAttempts($key,$limit)) return max(1,$limiter->availableIn($key));
        $hits=$limiter->hit($key,60);
        if ($hits<1) throw new \RuntimeException('Counter unavailable.');
        return $hits>$limit?max(1,$limiter->availableIn($key)):null;
    }
}
