<?php

declare(strict_types=1);
namespace App\Http\Middleware;

use App\Services\Identity\IdentityRateLimit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Global, before web authentication and CSRF. No trust in arbitrary forwarding headers. */
final class IdentityIpThrottle
{
    public function handle(Request $request,Closure $next): Response
    {
        if (ScreeningThrottle::targets($request) || !$request->isMethod('POST') || !$request->is('api/v1/identity/*','api/v1/enrollment/*')) return $next($request);
        $namespace=$request->is('api/v1/enrollment/*')?'enrollment:ip:':'ip:';
        $ip=$request->ip();
        $packed=is_string($ip)?inet_pton($ip):false;
        if ($packed===false) return $this->failure(503);
        if (strlen($packed)===16 && substr($packed,0,12)===str_repeat("\0",10)."\xff\xff") $packed=substr($packed,12);
        try { $retry=IdentityRateLimit::charge($namespace.hash('sha256',$packed),60); }
        catch (\Throwable) { return $this->failure(503); }
        if ($retry!==null) return $this->failure(429,$retry);
        return $next($request);
    }
    private function failure(int $status,?int $retry=null): Response
    {
        $headers=['Cache-Control'=>'no-store, private','Pragma'=>'no-cache'];
        if ($retry!==null) $headers['Retry-After']=(string)$retry;
        return response()->json(['message'=>$status===429?'Terlalu banyak permintaan.':'Layanan sementara tidak tersedia.'],$status,$headers);
    }
}
