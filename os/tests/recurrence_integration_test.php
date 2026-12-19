<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/lib/bootstrap.php';

$pdo=os_db();$userId=(int)$pdo->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
if(!$userId)throw new RuntimeException('Recurrence integration test needs an existing user.');
$assert=static function(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);echo "PASS: {$message}\n";};

$pdo->beginTransaction();
try{
    $pdo->prepare("INSERT INTO os_projects(user_id,name,project_type,status,created_at,updated_at) VALUES(?,?,'fixed','active',NOW(),NOW())")->execute([$userId,'Recurrence test '.os_uuid()]);$projectId=(int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO os_tasks(user_id,project_id,title,status,priority,do_bucket,created_at,updated_at) VALUES(?,?,'Repeat integration task','next',2,'today',NOW(),NOW())")->execute([$userId,$projectId]);$templateId=(int)$pdo->lastInsertId();
    $ruleId=os_recurrence_save($pdo,$userId,$templateId,['frequency'=>'daily','interval'=>2,'starts_on'=>os_lagos_today(),'time_of_day'=>'08:30','occurrence_limit'=>3]);
    $created=os_generate_recurrences($pdo,$userId,10);$assert($created===1,'Only the current occurrence is generated.');
    $createdAgain=os_generate_recurrences($pdo,$userId,10);$assert($createdAgain===0,'An open occurrence blocks the next scheduled task.');
    $q=$pdo->prepare("SELECT id,occurrence_date FROM os_tasks WHERE user_id=? AND recurrence_rule_id=? AND source_type='recurrence' AND status NOT IN ('done','cancelled') ORDER BY occurrence_date LIMIT 1");$q->execute([$userId,$ruleId]);$current=$q->fetch();
    $assert((bool)$current&&os_recurrence_next_date(['frequency'=>'daily','starts_on'=>os_lagos_today(),'ends_on'=>null,'month_end_policy'=>'last_day','pattern_json'=>['interval'=>2]],(string)$current['occurrence_date'],1)!==null,'The current occurrence has a next scheduled date.');
    $pdo->prepare("UPDATE os_tasks SET status='done',completed_at=NOW() WHERE id=? AND user_id=?")->execute([(int)$current['id'],$userId]);
    $assert(os_generate_recurrences($pdo,$userId,10)===1,'Completing an occurrence advances the recurring series.');
    $q->execute([$userId,$ruleId]);$second=$q->fetch();$pdo->prepare("UPDATE os_tasks SET status='cancelled',completed_at=NOW() WHERE id=? AND user_id=?")->execute([(int)$second['id'],$userId]);
    $assert(os_generate_recurrences($pdo,$userId,10)===1,'Skipping an occurrence advances the recurring series.');
    $q->execute([$userId,$ruleId]);$third=$q->fetch();$pdo->prepare("UPDATE os_tasks SET status='done',completed_at=NOW() WHERE id=? AND user_id=?")->execute([(int)$third['id'],$userId]);
    $assert(os_generate_recurrences($pdo,$userId,10)===0,'The occurrence limit ends the series after three completed or skipped occurrences.');
    $q=$pdo->prepare("SELECT COUNT(*) FROM os_tasks WHERE user_id=? AND recurrence_rule_id=? AND source_type='recurrence'");$q->execute([$userId,$ruleId]);$assert((int)$q->fetchColumn()===3,'Exactly three dated occurrences exist.');
    $q=$pdo->prepare("SELECT COUNT(*) FROM os_tasks WHERE id=? AND source_type='recurrence_template'");$q->execute([$templateId]);$assert((int)$q->fetchColumn()===1,'The source task is retained as a hidden series template.');
    $pdo->rollBack();
}catch(Throwable $error){if($pdo->inTransaction())$pdo->rollBack();throw $error;}

echo "recurrence integration tests passed\n";
