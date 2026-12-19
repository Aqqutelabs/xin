<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/lib/finance.php';
$failures=[];$assert=function(bool $condition,string $message)use(&$failures):void{if(!$condition)$failures[]=$message;};
$assert(os_money_minor('25000')===2500000,'Whole amounts convert to minor units.');
$assert(os_money_minor('12.5')===1250,'One decimal is padded safely.');
$assert(os_money_minor('0.01')===1,'Smallest supported amount is one minor unit.');
$assert(os_signed_money_minor('-12.34')===-1234,'Signed opening balances convert to minor units.');
$assert(os_signed_money_minor('0')===0,'Zero opening balances are accepted.');
try{os_money_minor('1.001');$failures[]='More than two decimals must be rejected.';}catch(InvalidArgumentException){}
try{os_money_minor('-5');$failures[]='Negative postings must use typed operations.';}catch(InvalidArgumentException){}
try{os_signed_money_minor((string)PHP_INT_MAX);$failures[]='Out-of-range opening balances must be rejected.';}catch(InvalidArgumentException){}
try{os_finance_currency('US','NGN');$failures[]='Invalid currency codes must be rejected.';}catch(InvalidArgumentException){}
$assert(os_finance_currency('usd','NGN')==='USD','Currency codes normalize to uppercase.');
$assert(os_finance_date('2024-02-29',true)==='2024-02-29','Valid leap-day dates are accepted.');
try{os_finance_date('2025-02-29',true);$failures[]='Invalid calendar dates must be rejected.';}catch(InvalidArgumentException){}
$assert(os_finance_datetime('2024-02-29T23:59')->format('Y-m-d H:i')==='2024-02-29 23:59','Valid local date-times are accepted.');
try{os_finance_datetime('2025-02-29T23:59');$failures[]='Invalid local date-times must be rejected.';}catch(InvalidArgumentException){}
$timezone=new DateTimeZone('Africa/Lagos');
$assert(os_finance_checkin_target(new DateTimeImmutable('2026-10-29 20:59:00',$timezone))===null,'The daily check-in is not due before 9 PM.');
$assert(os_finance_checkin_target(new DateTimeImmutable('2026-10-29 21:00:00',$timezone))==='2026-10-29','The daily check-in becomes due at 9 PM local time.');
$assert(os_finance_checkin_target(new DateTimeImmutable('2026-10-30 05:59:00',$timezone))==='2026-10-29','The early-morning check-in reviews yesterday.');
$assert(os_finance_checkin_target(new DateTimeImmutable('2026-10-30 06:00:00',$timezone))===null,'The overnight reminder window ends at 6 AM.');
$assert(os_risk_adjusted_minor(100000,75)===75000,'Risk adjustment is accurate.');
$assert(os_risk_adjusted_minor(100000,150)===100000,'Probability is capped at 100%.');
$assert(os_risk_adjusted_minor(-100,50)===0,'Outstanding forecasts cannot be negative.');
$assert(os_risk_adjusted_minor(PHP_INT_MAX,50)===intdiv(PHP_INT_MAX,2)+1,'Large forecast calculations remain integer-safe.');
if($failures){foreach($failures as $failure)fwrite(STDERR,"FAIL: {$failure}\n");exit(1);}echo "PASS: finance money and forecast domain rules\n";
