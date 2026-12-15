<?php

declare(strict_types=1);
// Test-only independent HTTP kernel; never registered in application routes.
if (PHP_SAPI!=='cli' || getenv('APP_ENV')!=='testing') exit(1);
try {
    $input=json_decode(stream_get_contents(STDIN,32768),true,16,JSON_THROW_ON_ERROR);
    $mode=$input['mode']??null;$cookie=$input['cookie']??null;$at=$input['at']??null;
    $modes=['guest','login_warga','login_kader','probe','hold','logout','reauth','lose_lock','reserve','consent','verify','rate'];
    if (!in_array($mode,$modes,true)||($cookie!==null&&(!is_string($cookie)||strlen($cookie)>8192))||!is_int($at)) exit(1);
    $root=dirname(__DIR__,2);require $root.'/vendor/autoload.php';$app=require $root.'/bootstrap/app.php';
    $kernel=$app->make(\Illuminate\Contracts\Http\Kernel::class);$kernel->bootstrap();
    \Database\Seeders\SeedSafety::testing();
    \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::createFromTimestampUTC($at));
    if ($mode==='rate') {
        $scope=$input['scope']??null;
        if(!is_string($scope)||!preg_match('/^r3-test:[a-f0-9]{32}$/D',$scope))exit(1);
        config(['cache.default'=>'database','cache.stores.database.connection'=>'pgsql','cache.stores.database.table'=>'cache']);
        try{$retry=\App\Services\Identity\IdentityRateLimit::charge($scope,2);$out=['status'=>$retry===null?200:429,'retry'=>$retry];}
        catch(\App\Services\Identity\IdentityServiceException $e){$out=['status'=>$e->httpStatus,'retry'=>null];}
        echo json_encode($out,JSON_THROW_ON_ERROR);exit(0);
    }
    config(['session.driver'=>'database','session.connection'=>null,'session.table'=>'sessions','session.lottery'=>[0,100]]);
    $app['session']->forgetDrivers();$app->forgetInstance('session.store');
    \Illuminate\Support\Facades\Auth::forgetGuards();$app->forgetInstance('auth.driver');
    $dir=$input['dir']??null;
    if($mode==='hold'&&(!is_string($dir)||!is_dir($dir)||is_link($dir)||realpath(dirname($dir))!==realpath(sys_get_temp_dir())||!preg_match('/^sehati-http-[0-9a-f]{32}$/D',basename($dir))))exit(1);
    \Illuminate\Support\Facades\Route::middleware(['web'])->get('/__sehati_r3_guest',fn()=>response()->json(['guest'=>true]));
    \Illuminate\Support\Facades\Route::middleware(['web','auth'])->get('/__sehati_r3_probe',function(\Illuminate\Http\Request $r)use($mode,$dir,$input){
        $check=function()use($r){
            $id=$r->attributes->get(\App\Http\Middleware\IdentitySerializedStartSession::ATTRIBUTE);
            if(!is_string($id)||$id!==$r->session()->getId())throw new \RuntimeException('No serialized request.');
            \App\Http\Middleware\IdentitySerializedStartSession::assertHeld($id);
            \Illuminate\Support\Facades\DB::transaction(fn()=>(new \App\Services\Identity\IdentityPersistedSession())->assertCurrent($r,\Illuminate\Support\Facades\Auth::guard('web')->user()));
        };
        $check();
        if($mode==='lose_lock'){
            \Illuminate\Support\Facades\DB::purge(\App\Http\Middleware\IdentitySerializedStartSession::CONNECTION);
            $r->session()->put('sehati.test.unpersisted',true);
            return response()->json(['held'=>false]); // Save guard must override with 503.
        }
        if($mode==='hold'){
            if(file_put_contents($dir.'/entered','1',LOCK_EX)!==1)throw new \RuntimeException('Worker signal failed.');
            $deadline=hrtime(true)+15_000_000_000;
            while(true){clearstatcache(true,$dir.'/release');if(is_file($dir.'/release'))break;if(hrtime(true)>$deadline)throw new \RuntimeException('Worker release deadline.');usleep(20000);}
            $check();
        }
        try{
            $result=match($mode){
                'reserve'=>\App\Services\Identity\IdentityServices::make(true)->contexts->reserve($r,(int)$input['kiosk'],'WARGA_SELF','P01',(int)$input['participant']),
                'consent'=>\App\Services\Identity\IdentityServices::make(true)->consents->decide($r,$input['context'],true,'identity-demo-v1',$input['handoff']),
                'verify'=>\App\Services\Identity\IdentityServices::make(true)->verification->verify($r,$input['context'],$input['consent'],'P01_OK'),
                default=>['held'=>true],
            };
            return response()->json($result);
        }catch(\App\Services\Identity\IdentityServiceException $e){return response()->json(['rejected'=>true],$e->httpStatus);}
    });
    // Fixed real F1.4 endpoints for authentication, rotation and logout.
    $password='SyntheticF213TestPassword123';
    [$method,$path,$body]=match($mode){
        'guest'=>['GET','/__sehati_r3_guest',[]],
        'login_warga'=>['POST','/warga/login',['nik'=>'0000000000000001','password'=>$password]],
        'login_kader'=>['POST','/login',['email'=>'kader@example.test','password'=>$password]],
        'logout'=>['POST','/logout',[]],
        'reauth'=>['POST','/warga/history/verify',['password'=>$password]],
        default=>['GET','/__sehati_r3_probe',[]],
    };
    $request=\Illuminate\Http\Request::create($path,$method,$body,$cookie===null?[]:[config('session.cookie')=>$cookie],[],['HTTP_ACCEPT'=>'application/json','REMOTE_ADDR'=>'127.0.0.1']);
    $response=$kernel->handle($request);$kernel->terminate($request,$response);
    $newCookie=null;
    foreach($response->headers->getCookies() as $c)if($c->getName()===config('session.cookie'))$newCookie=$c->getValue();
    $id=$request->hasSession()?$request->session()->getId():null;
    $u=\Illuminate\Support\Facades\Auth::guard('web')->user();
    $active=$u instanceof \App\Models\User && $request->hasSession() && \App\Services\Auth\SessionSecurity::active($request,$u);
    $history=$active&&\App\Services\Auth\SessionSecurity::historyConfirmed($request,$u);
    $data=in_array($mode,['reserve','consent','verify'],true)&&$response->getStatusCode()===200?json_decode($response->getContent(),true,16,JSON_THROW_ON_ERROR):null;
    echo json_encode(['status'=>$response->getStatusCode(),'cookie'=>$newCookie,'id'=>$id,'active'=>$active,'history'=>$history,'data'=>$data],JSON_THROW_ON_ERROR);
}catch(\Throwable){fwrite(STDERR,"HTTP WORKER FAILED\n");exit(1);}
