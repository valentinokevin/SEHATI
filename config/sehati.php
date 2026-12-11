<?php

declare(strict_types=1);

return [
    'timezone' => 'Asia/Jakarta', 'screening' => ['start'=>'08:00','end'=>'12:00','target_minutes'=>20,'buffer_minutes'=>5],
    'consultation' => ['start'=>'13:00','end'=>'16:00','duration_minutes'=>30,'days'=>[1,2,3,4,5],'cancel_before_minutes'=>30,'no_show_after_minutes'=>10],
    'identity' => ['ttl_minutes'=>15, 'mode'=>'fixture_only'],
    'measurement' => ['max_retries'=>2,'timeout_seconds'=>30],
    'rule_version'=>'1.0-demo', 'clinical_validation'=>false,
    'video_mode'=>'simulated', 'rme_mode'=>'mock', 'offline_mode'=>'online_only_until_f7',
    'demo_password'=>env('SEHATI_DEMO_PASSWORD'),
];
