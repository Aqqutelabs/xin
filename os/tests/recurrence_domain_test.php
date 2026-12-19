<?php
declare(strict_types=1);

require_once dirname(__DIR__).'/lib/recurrence.php';

$tz=new DateTimeZone('Africa/Lagos');
$date=static fn(string $value):DateTimeImmutable=>new DateTimeImmutable($value,$tz);
$assert=static function(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);};

$daily=['frequency'=>'daily','starts_on'=>'2026-10-01','ends_on'=>null,'month_end_policy'=>'last_day','pattern_json'=>['interval'=>2]];
$assert(os_recurrence_matches($daily,$date('2026-10-03')),'Every two days should match.');
$assert(!os_recurrence_matches($daily,$date('2026-10-04')),'Off-cycle daily date should not match.');

$weekly=['frequency'=>'weekly','starts_on'=>'2026-10-05','ends_on'=>null,'month_end_policy'=>'last_day','pattern_json'=>['interval'=>2,'weekdays'=>[1,4]]];
$assert(os_recurrence_matches($weekly,$date('2026-10-05')),'First Monday should match.');
$assert(!os_recurrence_matches($weekly,$date('2026-10-12')),'Skipped week should not match.');
$assert(os_recurrence_matches($weekly,$date('2026-10-22')),'Thursday in the second recurrence week should match.');

$monthly=['frequency'=>'monthly','starts_on'=>'2026-01-31','ends_on'=>null,'month_end_policy'=>'last_day','pattern_json'=>['interval'=>1,'month_day'=>31]];
$assert(os_recurrence_matches($monthly,$date('2026-02-28')),'Last-day policy should use February 28.');
$monthly['month_end_policy']='skip';$assert(!os_recurrence_matches($monthly,$date('2026-02-28')),'Skip policy should omit short months.');

$custom=['frequency'=>'custom','starts_on'=>'2026-10-01','ends_on'=>'2026-10-10','month_end_policy'=>'last_day','pattern_json'=>['interval'=>3,'custom_unit'=>'day']];
$assert(os_recurrence_matches($custom,$date('2026-10-07')),'Custom day interval should match.');
$assert(!os_recurrence_matches($custom,$date('2026-10-13')),'End date should be enforced.');
$next=os_recurrence_next_date($daily,'2026-10-03',1);
$assert($next==='2026-10-05','The next date follows the current occurrence and recurrence interval.');
$limited=$daily;$limited['pattern_json']['occurrence_limit']=2;
$assert(os_recurrence_next_date($limited,'2026-10-03',2)===null,'The occurrence limit ends the schedule.');

$weeklyProjection=[
 'frequency'=>'weekly','starts_on'=>'2026-10-05','ends_on'=>null,'month_end_policy'=>'last_day',
 'pattern_json'=>['interval'=>1,'weekdays'=>[1,3,5]]
];
$projected=os_recurrence_project_dates($weeklyProjection,'2026-10-05','2026-10-11');
$assert($projected===['2026-10-05','2026-10-07','2026-10-09'],'Calendar projections include every matching weekly occurrence.');

echo "recurrence domain tests passed\n";
