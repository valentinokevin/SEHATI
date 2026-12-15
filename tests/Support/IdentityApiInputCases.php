<?php

declare(strict_types=1);
namespace Tests\Support;

final class IdentityApiInputCases
{
    public static function cases(): array
    {
        $id='10000000-0000-4000-8000-000000000001';
        $reserve=['kiosk_id'=>1,'mode'=>'WARGA_SELF','subject_ref'=>'P01','participant_user_id'=>2];
        $accountless=['kiosk_id'=>1,'mode'=>'KADER_RECORDED_SUBJECT','subject_ref'=>'A01'];
        $consent=['context_id'=>$id,'accepted'=>false,'policy_version'=>'identity-demo-v1','handoff_token'=>'YWJjZA=='];
        $verify=['context_id'=>$id,'consent_id'=>$id,'fixture_id'=>'P01_OK'];
        $json=fn(array $a)=>json_encode($a,JSON_THROW_ON_ERROR);
        $ok=fn(string $op,array $a)=>[$op,'application/json',$json($a),false,$a];
        $bad=fn(string $op,string $s,int $status=422,string $type='application/json',bool $query=false)=>[$op,$type,$s,$query,$status];
        return [
            'reserve_self'=>$ok('reserve',$reserve),
            'reserve_accountless'=>$ok('reserve',$accountless),
            'cancel'=>$ok('cancel',['reason'=>'SESSION_LOST']),
            'consent_explicit_false'=>$ok('consent',$consent),
            'consent_recorded'=>$ok('consent',['context_id'=>$id,'accepted'=>true,'policy_version'=>'identity-demo-v1','recorded_decision'=>true]),
            'revoke_self'=>$ok('revoke',['reason'=>'WITHDRAWN']),
            'revoke_recorded'=>$ok('revoke',['reason'=>'WITHDRAWN','recorded_withdrawal'=>true]),
            'verification'=>$ok('verify',$verify),
            'content_type_charset'=>['cancel','application/json; charset="UTF-8"',' { "reason" : "ABANDONED" } ',false,['reason'=>'ABANDONED']],
            'oversized'=>$bad('cancel',str_repeat(' ',16385),413),
            'form_not_json'=>$bad('cancel','reason=ABANDONED',415,'application/x-www-form-urlencoded'),
            'bad_charset'=>$bad('cancel','{"reason":"ABANDONED"}',415,'application/json; charset="UTF-8'),
            'query_rejected'=>$bad('cancel','{"reason":"ABANDONED"}',422,'application/json',true),
            'bad_json'=>$bad('cancel','{"reason":'),
            'array_root'=>$bad('cancel','[]'),
            'nested_object'=>$bad('cancel','{"reason":{"value":"ABANDONED"}}'),
            'duplicate_key'=>$bad('cancel','{"reason":"DECLINED","reason":"ABANDONED"}'),
            'duplicate_escaped_key'=>$bad('cancel','{"reason":"DECLINED","rea\\u0073on":"ABANDONED"}'),
            'unknown_actor_field'=>$bad('reserve',$json($reserve+['actor_user_id'=>1])),
            'string_integer'=>$bad('reserve',$json(array_replace($reserve,['kiosk_id'=>'1']))),
            'float_integer'=>$bad('reserve',str_replace('"kiosk_id":1','"kiosk_id":1.0',$json($reserve))),
            'missing_participant'=>$bad('reserve',$json(array_diff_key($reserve,['participant_user_id'=>true]))),
            'accountless_participant'=>$bad('reserve',$json($accountless+['participant_user_id'=>2])),
            'bool_string'=>$bad('consent',$json(array_replace($consent,['accepted'=>'false']))),
            'bool_integer'=>$bad('consent',$json(array_replace($consent,['accepted'=>0]))),
            'guardian_receipt_not_active'=>$bad('verify',$json($verify+['guardian_receipt'=>'abc'])),
            'uuid_invalid'=>$bad('verify',$json(array_replace($verify,['context_id'=>'not-a-uuid']))),
            'fixture_path'=>$bad('verify',$json(array_replace($verify,['fixture_id'=>'../P01']))),
            'arbitrary_reason'=>$bad('cancel','{"reason":"free text"}'),
            'handoff_exact_limit'=>$ok('consent',array_replace($consent,['handoff_token'=>str_repeat('A',8192)])),
            'handoff_too_long'=>$bad('consent',$json(array_replace($consent,['handoff_token'=>str_repeat('A',8193)]))),
            'null_optional'=>$bad('consent',$json(array_replace($consent,['handoff_token'=>null]))),
            'guardian_mode_deferred'=>$bad('reserve',$json(array_replace($reserve,['mode'=>'GUARDIAN','subject_ref'=>'C01']))),
            'guardian_policy_deferred'=>$bad('consent',$json(array_replace($consent,['policy_version'=>'guardian-demo-v1']))),
            'guardian_relationship_deferred'=>$bad('consent',$json($consent+['relationship'=>'MOTHER'])),
            'real_identity_input'=>$bad('verify',$json($verify+['nik'=>'1234567890123456'])),
        ];
    }
}
