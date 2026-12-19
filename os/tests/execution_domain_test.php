<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/lib/domain.php';

function expect(bool $ok,string $message):void{if(!$ok){fwrite(STDERR,"FAIL {$message}\n");exit(1);}echo "PASS {$message}\n";}

$quantitative=os_goal_progress(['target_value'=>'10000000'],[
 ['status'=>'achieved','value'=>'1000000'],['status'=>'achieved','value'=>'2000000'],['status'=>'pending','value'=>'5000000'],
]);
expect($quantitative['value']===3000000.0,'only achieved milestone values count');
expect($quantitative['percent']===30.0,'quantitative goal progress is verified value over target');

$qualitative=os_goal_progress(['target_value'=>null],[['status'=>'achieved'],['status'=>'pending'],['status'=>'cancelled']]);
expect($qualitative['method']==='milestone_completion','qualitative goals are labelled milestone completion');
expect($qualitative['achieved']===1&&$qualitative['total']===3,'milestone completion retains the full historical set');
echo "All execution domain tests passed.\n";
