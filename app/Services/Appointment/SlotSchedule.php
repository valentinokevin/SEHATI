<?php

declare(strict_types=1);

namespace App\Services\Appointment;
use DateTimeImmutable;
use DateTimeZone;
class SlotSchedule {
    /** Calendar candidates only, NOT actual availability. DB locks and doctor/kiosk calendars are required. */
    public function candidates(string $date): array {
        $tz=new DateTimeZone('Asia/Jakarta');
        $day=DateTimeImmutable::createFromFormat('!Y-m-d',$date,$tz);
        if (!$day || $day->format('Y-m-d')!==$date) throw new \InvalidArgumentException('Invalid date');
        if ((int)$day->format('N')>5) return [];
        $slots=[]; $start=$day->setTime(13,0);
        for($i=0;$i<6;$i++){ $end=$start->modify('+30 minutes'); $slots[]=['start_at'=>$start->format(DATE_ATOM),'end_at'=>$end->format(DATE_ATOM)]; $start=$end; }
        return $slots;
    }
    public static function overlaps(int $start, int $end, int $otherStart, int $otherEnd): bool
    {
        return $otherStart < $end && $otherEnd > $start;
    }
}
