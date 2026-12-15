<?php
declare(strict_types=1);
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\IdentityApiInput;
use App\Services\Identity\{GuardianVerificationService,IdentityRateLimit,IdentityServiceException};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class GuardianApiController extends Controller
{
    public function reserve(Request $r){return $this->dispatch($r,'reserve');}
    public function consent(Request $r){return $this->dispatch($r,'consent');}
    public function verify(Request $r){return $this->dispatch($r,'verify');}
    public function complete(Request $r){return $this->dispatch($r,'complete');}
    public function withdraw(Request $r,string $context){return $this->dispatch($r,'withdraw',$context);}
    public function cancel(Request $r,string $context){return $this->dispatch($r,'cancel',$context);}
    public function revoke(Request $r,string $consent){return $this->dispatch($r,'revoke',$consent);}
    private function dispatch(Request $r,string $op,?string $id=null)
    {
        try {
            $u=Auth::guard('web')->user();if(!$u||!$r->hasSession())throw new IdentityServiceException(401);
            $roles=match($op){'reserve','verify','cancel'=>['KADER'],'consent','complete','withdraw'=>['WARGA'],'revoke'=>['WARGA','KADER']};
            if(!in_array($u->role->value,$roles,true))throw new IdentityServiceException(403);
            $bucket=in_array($op,['reserve','verify'],true)?$op:'guardian:'.$op;
            $retry=IdentityRateLimit::charge($bucket.':'.(int)$u->id,$op==='reserve'?5:10);
            if($retry!==null)return $this->reply(['message'=>'Terlalu banyak permintaan.'],429,['Retry-After'=>(string)$retry]);
            $a=IdentityApiInput::parse('guardian.'.$op,(string)$r->header('Content-Type'),$r->getContent(),$r->getQueryString()!==null||(string)$r->server->get('QUERY_STRING','')!=='');
            $svc=new GuardianVerificationService();$data=match($op){
                'reserve'=>$svc->reserve($r,$a['kiosk_id'],$a['subject_ref']),
                'consent'=>$svc->consent($r,$a['context_id'],$a['handoff_token'],$a['accepted'],$a['policy_version']),
                'verify'=>$svc->verify($r,$a['context_id'],$a['fixture_id'],$a['relationship_confirmed'],$a['recorded_decision']),
                'complete'=>$svc->complete($r,$a['context_id'],$a['confirmed']),
                'withdraw','cancel'=>$svc->cleanup($r,strtolower($id),$a['reason'],$op==='withdraw'),
                'revoke'=>$svc->revoke($r,strtolower($id),$a['reason']),
            };
            return $this->reply(['data'=>$data],in_array($op,['reserve','consent','verify','complete'],true)?201:200);
        }catch(IdentityServiceException $e){
            $s=$e->httpStatus;$message=match($s){401=>'Sesi tidak valid.',403=>'Akses ditolak.',404=>'Sumber daya tidak ditemukan.',409=>'Konteks atau status tidak dapat digunakan.',413=>'Permintaan terlalu besar.',415=>'Format tidak didukung.',422=>'Permintaan tidak valid.',default=>'Layanan sementara tidak tersedia.'};
            $body=['message'=>$message];if($s===422)$body['errors']=['request'=>[$message]];return $this->reply($body,$s);
        }catch(\Throwable){return $this->reply(['message'=>'Terjadi kesalahan pada server.'],500);}
    }
    private function reply(array $data,int $status,array $headers=[]){return response()->json($data,$status,$headers+['Cache-Control'=>'no-store, private','Pragma'=>'no-cache']);}
}
