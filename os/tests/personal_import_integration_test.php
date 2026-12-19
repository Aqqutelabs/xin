<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/lib/bootstrap.php';
require_once dirname(__DIR__).'/lib/personal_import.php';

$pdo=os_db();os_personal_import_ensure_schema($pdo);$userId=0;
function piAssert(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);echo "PASS {$message}\n";}

try{
    $email='flox-import-test-'.bin2hex(random_bytes(5)).'@example.invalid';
    $q=$pdo->prepare('INSERT INTO users(name,email,password_hash,created_at,updated_at) VALUES (?,?,?,NOW(),NOW())');$q->execute(['Flox Import Test',$email,password_hash(bin2hex(random_bytes(16)),PASSWORD_DEFAULT)]);$userId=(int)$pdo->lastInsertId();os_seed_user($pdo,$userId);
    $q=$pdo->prepare("INSERT INTO os_goals(user_id,title,outcome,horizon,status,target_value,unit,created_at,updated_at) VALUES (?,'50 million by Dec 31st','Legacy outcome','year','active',123,'NGN',NOW(),NOW())");$q->execute([$userId]);$legacyGoal=(int)$pdo->lastInsertId();
    $legacySkill=os_skill_save($pdo,$userId,['name'=>'React Native','category'=>'Technical','starting_level'=>'developing','target_level'=>'advanced','goal_ids'=>[$legacyGoal]]);
    $pdo->prepare("INSERT INTO os_skill_evidence(user_id,skill_id,evidence_type,title,practice_minutes,verified,practiced_at) VALUES (?,?,'practice_log','Existing history',45,1,NOW())")->execute([$userId,$legacySkill]);
    $projectId=(int)$pdo->query("SELECT id FROM os_projects WHERE user_id={$userId} AND name='Aqqute'")->fetchColumn();
    $pdo->prepare("INSERT INTO os_tasks(user_id,project_id,title,status,created_at,updated_at) VALUES (?,?,'Existing linked work','done',NOW(),NOW())")->execute([$userId,$projectId]);$taskId=(int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO os_task_skills(task_id,skill_id,difficulty_level,xp_allocation_percent) VALUES (?,?,'practicing',100)")->execute([$taskId,$legacySkill]);

    $plan=os_personal_import_plan($pdo,$userId);piAssert($plan['goals']['50-million']['action']==='update','matches an existing 50 million goal');piAssert((int)$plan['skills']['react-native']['record']['id']===$legacySkill,'matches the React Native alias without duplication');
    $result=os_personal_import_apply($pdo,$userId,$plan);$verify=os_personal_import_verify($pdo,$userId);piAssert($verify['pass'],'imports the complete requested set');
    $q=$pdo->prepare('SELECT title,target_value,unit FROM os_goals WHERE id=?');$q->execute([$legacyGoal]);$preserved=$q->fetch();piAssert($preserved['title']==='50 million by Dec 31st'&&(float)$preserved['target_value']===123.0&&$preserved['unit']==='NGN','preserves existing 50 million title, target, and currency');
    $q=$pdo->prepare('SELECT COUNT(*) FROM os_skill_evidence WHERE skill_id=?');$q->execute([$legacySkill]);piAssert((int)$q->fetchColumn()===1,'preserves existing skill evidence');
    $q=$pdo->prepare('SELECT COUNT(*) FROM os_task_skills WHERE task_id=? AND skill_id=?');$q->execute([$taskId,$legacySkill]);piAssert((int)$q->fetchColumn()===1,'preserves existing task-skill links');
    $before=['skills'=>(int)$pdo->query("SELECT COUNT(*) FROM os_skills WHERE user_id={$userId}")->fetchColumn(),'goals'=>(int)$pdo->query("SELECT COUNT(*) FROM os_goals WHERE user_id={$userId}")->fetchColumn()];
    os_personal_import_apply($pdo,$userId,os_personal_import_plan($pdo,$userId));$after=['skills'=>(int)$pdo->query("SELECT COUNT(*) FROM os_skills WHERE user_id={$userId}")->fetchColumn(),'goals'=>(int)$pdo->query("SELECT COUNT(*) FROM os_goals WHERE user_id={$userId}")->fetchColumn()];piAssert($before===$after,'re-running the import creates no duplicate skills or goals');
    $bad=os_personal_import_plan($pdo,$userId);unset($bad['goals']['50-million']);$countBefore=(int)$pdo->query("SELECT COUNT(*) FROM os_audit_events WHERE user_id={$userId}")->fetchColumn();try{os_personal_import_apply($pdo,$userId,$bad);throw new RuntimeException('Expected rollback failure was not raised.');}catch(RuntimeException $e){if($e->getMessage()==='Expected rollback failure was not raised.')throw $e;}$countAfter=(int)$pdo->query("SELECT COUNT(*) FROM os_audit_events WHERE user_id={$userId}")->fetchColumn();piAssert($countBefore===$countAfter,'rolls back all writes when reconciliation fails');
    echo "Personal import integration tests passed.\n";
}finally{if($userId>0){$pdo->prepare('DELETE FROM users WHERE id=?')->execute([$userId]);}}
