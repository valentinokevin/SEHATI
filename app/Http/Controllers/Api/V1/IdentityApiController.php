<?php

declare(strict_types=1);
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\IdentityApiInput;
use App\Http\Middleware\IdentitySerializedStartSession;
use App\Services\Identity\{IdentityServices,IdentityServiceException,IdentityPreActivationLifecycle};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\Identity\IdentityRateLimit;
use Illuminate\Support\Str;

/** Identity HTTP boundary; all mutations require durable composition. */
final class IdentityApiController extends Controller
{
    public function reserve(Request $r){return $this->dispatchIdentity($r,'reserve');}
    public function cancel(Request $r,string $context){return $this->dispatchIdentity($r,'cancel',$context);}
    public function consent(Request $r){return $this->dispatchIdentity($r,'consent');}
    public function revoke(Request $r,string $consent){return $this->dispatchIdentity($r,'revoke',$consent);}
    public function verify(Request $r){return $this->dispatchIdentity($r,'verify');}
    private function dispatchIdentity(Request $r,string $op,?string $id=null)
    {
        $svc=null;$input=[];
        try {
            $u=Auth::guard('web')->user();
            if (!$u || !$r->hasSession()) throw new IdentityServiceException(401);
            if (!in_array($u->role->value,in_array($op,['reserve','cancel'],true)?['KADER']:['WARGA','KADER'],true)) throw new IdentityServiceException(403);
            $limits=[];
            if ($op==='verify') $limits[]=['verify:'.(int)$u->id,10];
            if ($op==='reserve') $limits[]=['reserve:'.(int)$u->id,5];
            foreach($limits as [$key,$limit]) {
                $retry=IdentityRateLimit::charge($key,$limit);
                if ($retry!==null) return $this->response(['message'=>'Terlalu banyak permintaan.'],429,['Retry-After'=>(string)$retry]);
            }
            if ($id!==null && !Str::isUuid($id)) throw new IdentityServiceException(404);
            $input=IdentityApiInput::parse($op,(string)$r->header('Content-Type'),$r->getContent(),$r->getQueryString()!==null || (string)$r->server->get('QUERY_STRING','')!=='');
            if ($r->attributes->get(IdentitySerializedStartSession::ATTRIBUTE)!==$r->session()->getId()) throw new IdentityServiceException(401);
            IdentitySerializedStartSession::assertHeld($r->session()->getId());
            $svc=IdentityServices::make(true);
            $result=match($op){
                'reserve'=>$svc->contexts->reserve($r,$input['kiosk_id'],$input['mode'],$input['subject_ref'],$input['participant_user_id']??null),
                'cancel'=>$svc->contexts->cancel($r,$id,$input['reason']),
                'consent'=>$svc->consents->decide($r,$input['context_id'],$input['accepted'],$input['policy_version'],$input['handoff_token']??null,$input['recorded_decision']??null),
                'revoke'=>(new IdentityPreActivationLifecycle($svc->contexts))->withdraw($r,$id,$input['reason'],$input['recorded_withdrawal']??null),
                'verify'=>$svc->verification->verify($r,$input['context_id'],$input['consent_id'],$input['fixture_id']),
            };
            $fields=match($op){
                'reserve'=>['context_id','handoff_token','handoff_expires_at','simulated'],
                'cancel'=>['context_id','closed_at','simulated'],
                'consent'=>['consent_id','accepted','purpose','guardian_receipt','receipt_expires_at','next_action','simulated'],
                'revoke'=>['consent_id','revoked_at','simulated'],
                'verify'=>['verification_id','status','outcome_code','expires_at','masked_profile','next_action','simulated','message'],
            };
            $data=array_intersect_key($result,array_flip($fields));
            $status=in_array($op,['reserve','consent','verify'],true)?201:200;
            if ($op==='verify' && $data['status']==='FAILED') $status=in_array($data['outcome_code'],['TIMEOUT','UNAVAILABLE'],true)?503:422;
            $body=['data'=>$data];
            if ($status===422) $body+=['message'=>'Verifikasi simulasi gagal.','errors'=>['request'=>['Verifikasi simulasi gagal.']]];
            return $this->response($body,$status);
        } catch(IdentityServiceException $e){
            $status=$e->httpStatus;
            $error=['message'=>match($status){401=>'Sesi tidak valid.',403=>'Akses ditolak.',404=>'Sumber daya tidak ditemukan.',409=>'Konteks atau status tidak dapat digunakan.',413=>'Permintaan terlalu besar.',415=>'Format tidak didukung.',422=>'Permintaan tidak valid.',default=>'Layanan sementara tidak tersedia.'}];
            if ($status===422) $error['errors']=['request'=>['Permintaan tidak valid.']];
            if ($status===409 && $op==='reserve' && $svc && isset($input['kiosk_id'])) {
                try {$hint=(new IdentityPreActivationLifecycle($svc->contexts))->recoverableContext($r,$input['kiosk_id']);if ($hint!==null) $error['recoverable_context_id']=$hint;} catch(IdentityServiceException){}
            }
            return $this->response($error,$status);
        } catch(\Throwable){return $this->response(['message'=>'Terjadi kesalahan pada server.'],500);}
    }
    private function response(array $data,int $status,array $headers=[]){return response()->json($data,$status,$headers+['Cache-Control'=>'no-store, private','Pragma'=>'no-cache']);}
}
