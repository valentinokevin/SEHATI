<?php

declare(strict_types=1);
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Middleware\IdentitySerializedStartSession;
use App\Http\Requests\IdentityApiInput;
use App\Services\Identity\{IdentityRateLimit,IdentityServiceException,IdentityTransactions,RestrictedEnrollment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** No guest elevation: every operation still requires the ordinary CSRF-protected web session. */
final class EnrollmentApiController extends Controller
{
    public function start(Request $r){return $this->dispatch($r,'start');}
    public function authorizePair(Request $r){return $this->dispatch($r,'authorize');}
    public function redeem(Request $r){return $this->dispatch($r,'redeem');}
    public function consent(Request $r){return $this->dispatch($r,'consent');}
    public function verify(Request $r){return $this->dispatch($r,'verify');}
    public function complete(Request $r){return $this->dispatch($r,'complete');}
    public function cancel(Request $r){return $this->dispatch($r,'cancel');}
    public function cancelReservation(Request $r){return $this->dispatch($r,'reservation.cancel');}
    private function dispatch(Request $r,string $op)
    {
        try{
            $staff=in_array($op,['authorize','reservation.cancel'],true);$u=Auth::guard('web')->user();
            if($staff&&(!$u||$u->role->value!=='KADER'))throw new IdentityServiceException($u?403:401);
            if(!$staff&&$u!==null)throw new IdentityServiceException(403);
            $input=IdentityApiInput::parse('enrollment.'.$op,(string)$r->header('Content-Type'),$r->getContent(),$r->getQueryString()!==null||(string)$r->server->get('QUERY_STRING','')!=='');
            if(!$r->hasSession()||$r->attributes->get(IdentitySerializedStartSession::ATTRIBUTE)!==$r->session()->getId())throw new IdentityServiceException(401);
            IdentitySerializedStartSession::assertHeld($r->session()->getId());
            IdentityTransactions::outside();
            // Use shared counters before the transaction. The database receipt enforces the separate 3-attempt pairing cap.
            $limits=[['enrollment:session:'.hash('sha256',$r->session()->getId()),30]];
            if($staff)$limits[]=['enrollment:actor:'.(int)$u->id,10];
            $id=$input['pairing_id']??$input['context_id']??null;
            if($id!==null)$limits[]=['enrollment:context:'.hash('sha256',$id),30];
            foreach($limits as [$key,$limit]){
                $retry=IdentityRateLimit::charge($key,$limit);
                if($retry!==null)return $this->reply(['message'=>'Terlalu banyak permintaan.'],429,['Retry-After'=>(string)$retry]);
            }
            $svc=new RestrictedEnrollment();
            $data=match($op){
                'start'=>$svc->start($r),
                'authorize'=>$svc->authorize($r,$id,$input['kiosk_id'],$input['subject_ref']),
                'redeem'=>$svc->redeem($r,$id,$input['pairing_code']),
                'consent'=>$svc->consent($r,$id,$input['accepted']),
                'verify'=>$svc->verify($r,$id,$input['fixture_id']),
                'complete'=>$svc->complete($r,$id,$input['password'],$input['password_confirmation']),
                'cancel'=>$svc->cancel($r,$id),
                'reservation.cancel'=>$svc->cancelReservation($r,$id),
            };
            return $this->reply(['data'=>$data],in_array($op,['start','authorize','complete'],true)?201:200);
        }catch(IdentityServiceException $e){
            $s=$e->httpStatus;$message=match($s){401=>'Sesi tidak valid.',403=>'Akses ditolak.',409=>'Konteks atau status tidak dapat digunakan.',413=>'Permintaan terlalu besar.',415=>'Format tidak didukung.',422=>'Permintaan tidak valid.',default=>'Layanan sementara tidak tersedia.'};
            return $this->reply(['message'=>$message],$s);
        }catch(\Throwable){return $this->reply(['message'=>'Terjadi kesalahan pada server.'],500);}
    }
    private function reply(array $data,int $status,array $headers=[]){return response()->json($data,$status,$headers+['Cache-Control'=>'no-store, private','Pragma'=>'no-cache']);}
}
