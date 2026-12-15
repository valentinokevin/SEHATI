<?php

declare(strict_types=1);
namespace App\Services\Identity;

/** Allowlisted projection, only called after scoped canonical matching. */
final class ExistingPatientProjection
{
    public static function mask(string $id,string $name,?string $birthDate,?string $sex): array
    {
        $parts=preg_split('/\s+/u',trim($name),-1,PREG_SPLIT_NO_EMPTY);
        if($parts===false||$parts===[])throw new \InvalidArgumentException('Invalid projection name.');
        $initials=[];
        foreach($parts as $part){if(preg_match('/^\X/u',$part,$match)!==1)throw new \InvalidArgumentException('Invalid projection name.');$initials[]=$match[0].'.';}
        return ['patient_id'=>$id,'name_initials'=>implode(' ',$initials),'birth_year'=>$birthDate===null?null:(int)substr($birthDate,0,4),'sex'=>$sex];
    }
}
