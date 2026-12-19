<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/lib/focus.php';

function expect_same(mixed $actual,mixed $expected,string $name): void {
    if($actual!==$expected){fwrite(STDERR,"FAIL {$name}: expected ".var_export($expected,true).", got ".var_export($actual,true).PHP_EOL);exit(1);}
    echo "PASS {$name}".PHP_EOL;
}
$tz=new DateTimeZone('Africa/Lagos');
$slots=os_day_slots(new DateTimeImmutable('2026-10-27 12:22:00',$tz));
expect_same($slots['remaining'],47,'12:22 has 47 slots remaining');
expect_same($slots['next_boundary_seconds'],480,'12:22 has eight minutes to boundary');
expect_same(os_day_slots(new DateTimeImmutable('2026-10-27 00:00:00',$tz))['remaining'],96,'midnight resets to 96 slots');
expect_same(os_focus_valid_duration(15),true,'15 minutes is valid');
expect_same(os_focus_valid_duration(60),true,'60 minutes is valid');
expect_same(os_focus_valid_duration(17),false,'17 minutes is rejected');
expect_same(os_focus_elapsed_seconds(['status'=>'running','accumulated_seconds'=>0,'running_started_at'=>'2026-10-27 12:00:00'],new DateTimeImmutable('2026-10-27 13:30:00',$tz)),5400,'focus time continues uncapped into overtime');
expect_same(os_focus_elapsed_seconds(['status'=>'paused','accumulated_seconds'=>1800,'running_started_at'=>null],new DateTimeImmutable('2026-10-27 13:30:00',$tz)),1800,'paused focus time remains frozen');
$dayStart=new DateTimeImmutable('2026-10-27 00:00:00',$tz);$dayEnd=$dayStart->modify('+1 day');
expect_same(os_interval_overlap_seconds(new DateTimeImmutable('2026-10-26 23:50:00',$tz),new DateTimeImmutable('2026-10-27 00:10:00',$tz),$dayStart,$dayEnd),600,'cross-midnight interval credits current day correctly');
expect_same(os_interval_overlap_seconds(new DateTimeImmutable('2026-10-27 23:50:00',$tz),new DateTimeImmutable('2026-10-28 00:10:00',$tz),$dayStart,$dayEnd),600,'cross-midnight interval caps at day end');
echo "All focus domain tests passed.".PHP_EOL;
