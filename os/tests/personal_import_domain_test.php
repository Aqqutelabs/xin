<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/lib/personal_import.php';

function expect(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);echo "PASS {$message}\n";}

expect(count(os_personal_import_skills())===11,'defines exactly 11 tracked skills');
expect(count(os_personal_import_goals())===8,'defines seven requested goals plus the 50 Million dependency');
expect(os_personal_level('Basic')==='developing','maps Basic to the established FLOX developing baseline');
expect(os_personal_level('Intermediate')==='practicing','maps Intermediate to the established FLOX practicing baseline');
expect(os_personal_level('advances')==='advanced','normalizes the supplied Advanced typo');
expect(os_personal_norm('CFA – Finance')===os_personal_norm('CFA - Finance'),'normalizes dash variants');
$match=os_personal_find_match([['id'=>1,'title'=>'50 million by Dec 31st']],os_personal_import_goals()['50-million']['aliases']);
expect($match['kind']==='matched'&&(int)$match['record']['id']===1,'matches the existing 50 million goal safely');
$ambiguous=os_personal_find_match([['id'=>1,'name'=>'React Native'],['id'=>2,'name'=>'React Native Development']],['React Native','React Native Development']);
expect($ambiguous['kind']==='ambiguous','refuses ambiguous alias merges');
$categories=array_count_values(array_column(os_personal_import_skills(),'category'));
expect(($categories['Creative']??0)===3&&($categories['Technical']??0)===6&&($categories['Business']??0)===2,'preserves category totals');
$levels=array_count_values(array_column(os_personal_import_skills(),'current'));
expect(($levels['Basic']??0)===8&&($levels['Intermediate']??0)===3,'preserves supplied current-level totals');
echo "Personal import domain tests passed.\n";
