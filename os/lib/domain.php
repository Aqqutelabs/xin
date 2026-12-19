<?php
declare(strict_types=1);

function os_emit_domain_event(PDO $pdo,int $userId,string $type,string $aggregateType,int $aggregateId,array $payload=[],?string $key=null): int {
    $key=$key?:$type.':'.$aggregateType.':'.$aggregateId.':'.os_uuid();
    $q=$pdo->prepare('INSERT IGNORE INTO os_domain_events (user_id,event_type,aggregate_type,aggregate_id,idempotency_key,payload_json,occurred_at) VALUES (?,?,?,?,?,?,NOW())');
    $q->execute([$userId,$type,$aggregateType,$aggregateId,$key,json_encode($payload,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)]);
    return (int)($pdo->lastInsertId()?:0);
}

function os_award_task_xp(PDO $pdo,int $userId,int $taskId,int $completionEventId): void {
    $q=$pdo->prepare('SELECT title,effort_category FROM os_tasks WHERE id=? AND user_id=?');$q->execute([$taskId,$userId]);
    $task=$q->fetch();if(!$task)return;
    $effort=(string)($task['effort_category']?:'medium');$base=['small'=>5,'medium'=>10,'complex'=>20][$effort]??10;
    $q=$pdo->prepare('SELECT ts.skill_id,ts.xp_allocation_percent,ts.difficulty_level,s.policy_version FROM os_task_skills ts JOIN os_skills s ON s.id=ts.skill_id AND s.user_id=? WHERE ts.task_id=? ORDER BY ts.skill_id');$q->execute([$userId,$taskId]);$links=$q->fetchAll();
    if(!$links)return;
    $totalPct=array_sum(array_map(static fn(array $l):int=>(int)$l['xp_allocation_percent'],$links));
    $allocated=0;$last=count($links)-1;
    foreach($links as $i=>$link){
        $xp=($totalPct===100&&$i===$last)?max(0,$base-$allocated):(int)round($base*((int)$link['xp_allocation_percent']/100));
        $allocated+=$xp;
        if($xp<=0)continue;
        $key='task-completion:'.$completionEventId.':skill:'.$link['skill_id'];
        $pdo->prepare("INSERT IGNORE INTO os_skill_xp_events (user_id,skill_id,task_id,completion_event_id,event_type,source_kind,xp,minutes,difficulty_level,policy_version,idempotency_key,note,occurred_at,created_at) VALUES (?,?,?,?,'award','task_completion',?,0,?,?,?,?,NOW(),NOW())")->execute([$userId,$link['skill_id'],$taskId,$completionEventId,$xp,$link['difficulty_level'],(int)($link['policy_version']??1),$key,mb_substr('Completed task: '.(string)$task['title'],0,500)]);
    }
}

function os_reverse_task_xp(PDO $pdo,int $userId,int $taskId,int $completionEventId): void {
    $q=$pdo->prepare("SELECT * FROM os_skill_xp_events WHERE user_id=? AND task_id=? AND completion_event_id=? AND event_type='award'");$q->execute([$userId,$taskId,$completionEventId]);
    foreach($q->fetchAll() as $row){$pdo->prepare("INSERT IGNORE INTO os_skill_xp_events (user_id,skill_id,task_id,completion_event_id,event_type,source_kind,xp,minutes,difficulty_level,policy_version,reversal_of_id,idempotency_key,note,occurred_at,created_at) VALUES (?,?,?,?,'reversal','task_completion',?,0,?,?,?,?,?,NOW(),NOW())")->execute([$userId,$row['skill_id'],$taskId,$completionEventId,-abs((int)$row['xp']),$row['difficulty_level'],(int)($row['policy_version']??1),(int)$row['id'],'task-reopen:'.$completionEventId.':skill:'.$row['skill_id'],'Task reopened']);}
}

function os_goal_progress(array $goal,array $milestones): array {
    $achieved=array_values(array_filter($milestones,fn($m)=>$m['status']==='achieved'));
    if($goal['target_value']!==null&&is_numeric($goal['target_value'])){$value=array_sum(array_map(fn($m)=>(float)($m['value']??0),$achieved));$target=(float)$goal['target_value'];return ['method'=>'verified_value','value'=>$value,'target'=>$target,'percent'=>$target>0?min(100,round($value/$target*100,1)):null,'label'=>'Verified milestone value'];}
    return ['method'=>'milestone_completion','achieved'=>count($achieved),'total'=>count($milestones),'percent'=>count($milestones)?round(count($achieved)/count($milestones)*100,1):null,'label'=>'Milestone completion'];
}

