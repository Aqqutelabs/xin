<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/migrations.php';
require_once dirname(__DIR__) . '/includes/background-jobs.php';
require_once dirname(__DIR__) . '/services/ProviderAdapter.php';

$failures=[];
$expect=static function(bool $condition,string $message) use (&$failures):void { if(!$condition)$failures[]=$message; };
$pdo=get_db_connection();
if(!$pdo){fwrite(STDOUT,"SKIP database-backed job checks (database unavailable).\n");exit(0);}
xinng_run_migrations($pdo,dirname(__DIR__).'/migrations');

$suffix=bin2hex(random_bytes(6));
$dedupe='test-job-'.$suffix;
XinngJobRegistry::register('test_success',static fn(array $payload):array=>['value'=>(int)($payload['value']??0)+1]);
$jobId=xinng_enqueue_job($pdo,'test_success',['value'=>4],['deduplication_key'=>$dedupe]);
$expect($jobId===xinng_enqueue_job($pdo,'test_success',['value'=>9],['deduplication_key'=>$dedupe]),'Duplicate enqueue did not return the original job.');
$job=xinng_claim_job($pdo,'test-worker',['default']);
$expect(is_array($job)&&($job['id']??0)===$jobId,'Queued job was not claimed.');
if($job)xinng_run_job($pdo,$job);
$stmt=$pdo->prepare('SELECT status,result,attempts FROM background_jobs WHERE id=?');$stmt->execute([$jobId]);$stored=$stmt->fetch();
$expect(($stored['status']??'')==='completed','Job did not complete.');
$expect((json_decode((string)($stored['result']??''),true)['value']??null)===5,'Job result was not persisted.');
$expect((int)($stored['attempts']??0)===1,'Job attempt count is incorrect.');

XinngJobRegistry::register('test_failure',static function():void{throw new RuntimeException('Expected test failure.');});
$failedJobId=xinng_enqueue_job($pdo,'test_failure',[],['deduplication_key'=>'test-failure-'.$suffix,'max_attempts'=>2]);
$failedJob=xinng_claim_job($pdo,'test-worker',['default']);
if($failedJob)xinng_run_job($pdo,$failedJob);
$pdo->prepare('UPDATE background_jobs SET available_at=NOW() WHERE id=?')->execute([$failedJobId]);
$failedJob=xinng_claim_job($pdo,'test-worker',['default']);
try{if($failedJob)xinng_run_job($pdo,$failedJob);}catch(RuntimeException $e){}
$stmt=$pdo->prepare('SELECT status,attempts FROM background_jobs WHERE id=?');$stmt->execute([$failedJobId]);$failedStored=$stmt->fetch();
$expect(($failedStored['status']??'')==='dead'&&(int)($failedStored['attempts']??0)===2,'Exhausted job did not enter the dead state.');

$staleJobId=xinng_enqueue_job($pdo,'test_success',[],['deduplication_key'=>'test-stale-'.$suffix]);
$pdo->prepare("UPDATE background_jobs SET status='running',attempts=1,locked_at=DATE_SUB(NOW(),INTERVAL 30 MINUTE),locked_by='gone' WHERE id=?")->execute([$staleJobId]);
xinng_release_stale_jobs($pdo,15);
$stmt=$pdo->prepare('SELECT status,locked_by FROM background_jobs WHERE id=?');$stmt->execute([$staleJobId]);$stale=$stmt->fetch();
$expect(($stale['status']??'')==='queued'&&$stale['locked_by']===null,'Stale job lock was not recovered.');

$scheduleName='test-schedule-'.$suffix;
$weeklyState=$pdo->query("SELECT enabled FROM scheduled_jobs WHERE name='weekly-analytics'")->fetchColumn();
$pdo->exec("UPDATE scheduled_jobs SET enabled=0 WHERE name='weekly-analytics'");
$stmt=$pdo->prepare("INSERT INTO scheduled_jobs (name,queue_name,job_type,payload,interval_seconds,max_attempts,enabled,next_run_at,created_at,updated_at) VALUES (?,'default','test_success','{\"value\":1}',3600,2,1,NOW(),NOW(),NOW())");$stmt->execute([$scheduleName]);
$expect(xinng_dispatch_due_schedules($pdo)>=1,'Due schedule was not dispatched.');
$stmt=$pdo->prepare("SELECT COUNT(*) FROM background_jobs WHERE deduplication_key LIKE ?");$stmt->execute(['schedule:'.$scheduleName.':%']);
$expect((int)$stmt->fetchColumn()===1,'Schedule did not create exactly one deduplicated job.');

$adapter=new class implements XinngProviderAdapter {
    public int $calls=0;
    public function name():string{return 'test_provider';}
    public function configured():bool{return true;}
    public function execute(string $operation,array $payload,string $idempotencyKey):array{$this->calls++;return ['id'=>'external-test','ok'=>true];}
};
$registry=new XinngProviderRegistry();$registry->register($adapter);
$providerKey='test-provider-'.$suffix;
$first=xinng_execute_provider($pdo,$registry,'test_provider','send',['hello'=>'world'],$providerKey);
$second=xinng_execute_provider($pdo,$registry,'test_provider','send',['hello'=>'again'],$providerKey);
$expect(($first['ok']??false)&&($second['ok']??false),'Provider result was not returned.');
$expect($adapter->calls===1,'Provider idempotency did not prevent a duplicate operation.');

$pdo->prepare("DELETE FROM background_jobs WHERE id IN (?,?,?) OR deduplication_key LIKE ?")->execute([$jobId,$failedJobId,$staleJobId,'schedule:'.$scheduleName.':%']);
$pdo->prepare('DELETE FROM scheduled_jobs WHERE name=?')->execute([$scheduleName]);
$pdo->prepare("UPDATE scheduled_jobs SET enabled=? WHERE name='weekly-analytics'")->execute([(int)$weeklyState]);
$pdo->prepare('DELETE FROM provider_operations WHERE provider_name=? AND idempotency_key=?')->execute(['test_provider',$providerKey]);
if($failures){foreach($failures as $failure)fwrite(STDERR,"FAIL: {$failure}\n");exit(1);}fwrite(STDOUT,"Background job, schedule and provider checks passed.\n");

