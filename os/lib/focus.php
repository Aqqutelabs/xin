<?php
declare(strict_types=1);

function os_focus_now(): DateTimeImmutable { return new DateTimeImmutable('now', new DateTimeZone('Africa/Lagos')); }
function os_day_slots(DateTimeInterface $now): array {
    $minutes=((int)$now->format('G')*60)+(int)$now->format('i');
    $remaining=96-intdiv($minutes,15);
    $seconds=((int)$now->format('i')%15)*60+(int)$now->format('s');
    return ['remaining'=>$remaining,'next_boundary_seconds'=>900-$seconds];
}
function os_focus_valid_duration(int $minutes): bool { return $minutes>=15&&$minutes<=480&&$minutes%15===0; }
function os_interval_overlap_seconds(DateTimeInterface $intervalStart,DateTimeInterface $intervalEnd,DateTimeInterface $dayStart,DateTimeInterface $dayEnd): int { return max(0,min($intervalEnd->getTimestamp(),$dayEnd->getTimestamp())-max($intervalStart->getTimestamp(),$dayStart->getTimestamp())); }
function os_focus_elapsed_seconds(array $session,DateTimeInterface $now): int { $acc=(int)($session['accumulated_seconds']??0);if(in_array($session['status']??'', ['running','active'],true)&&!empty($session['running_started_at'])){$start=new DateTimeImmutable((string)$session['running_started_at'],new DateTimeZone('Africa/Lagos'));$acc+=max(0,$now->getTimestamp()-$start->getTimestamp());}return $acc; }
function os_focus_lock_state(PDO $pdo,int $userId): array {
    $pdo->prepare('INSERT IGNORE INTO os_focus_state (user_id) VALUES (?)')->execute([$userId]);
    $q=$pdo->prepare('SELECT * FROM os_focus_state WHERE user_id=? FOR UPDATE');$q->execute([$userId]);return $q->fetch();
}
function os_focus_settle(PDO $pdo,array $session,DateTimeImmutable $now): array {
    $previous=(int)$session['accumulated_seconds'];$acc=os_focus_elapsed_seconds($session,$now);
    if(in_array($session['status'],['running','active'],true)&&$session['running_started_at']){
        $start=new DateTimeImmutable($session['running_started_at'],new DateTimeZone('Africa/Lagos'));
        $seconds=$acc-$previous;
        $end=$start->modify('+'.$seconds.' seconds');
        $q=$pdo->prepare('UPDATE os_focus_intervals SET ended_at=?,duration_seconds=? WHERE session_id=? AND ended_at IS NULL');$q->execute([$end->format('Y-m-d H:i:s'),$seconds,$session['id']]);
    }
    return ['accumulated_seconds'=>$acc,'expired'=>$acc>=(int)$session['planned_duration_minutes']*60];
}
function os_focus_reconcile(PDO $pdo,int $userId): void {
    $pdo->beginTransaction();$state=os_focus_lock_state($pdo,$userId);
    if($state['current_session_id']){$q=$pdo->prepare('SELECT id FROM os_focus_sessions WHERE id=? AND user_id=? FOR UPDATE');$q->execute([$state['current_session_id'],$userId]);if(!$q->fetchColumn())$pdo->prepare('UPDATE os_focus_state SET current_session_id=NULL WHERE user_id=?')->execute([$userId]);}$pdo->commit();
}
function os_focus_snapshot(PDO $pdo,int $userId): array {
    os_focus_reconcile($pdo,$userId);$pdo->prepare('INSERT IGNORE INTO os_focus_state (user_id) VALUES (?)')->execute([$userId]);
    $q=$pdo->prepare("SELECT st.selected_task_id,st.default_duration_minutes,fs.*,t.title task_title,p.name project_name FROM os_focus_state st LEFT JOIN os_focus_sessions fs ON fs.id=st.current_session_id LEFT JOIN os_tasks t ON t.id=st.selected_task_id LEFT JOIN os_projects p ON p.id=t.project_id WHERE st.user_id=?");$q->execute([$userId]);$focus=$q->fetch()?:[];
    $start=(new DateTimeImmutable('today',new DateTimeZone('Africa/Lagos')));$end=$start->modify('+1 day');
    $q=$pdo->prepare('SELECT started_at,ended_at FROM os_focus_intervals WHERE user_id=? AND started_at<? AND COALESCE(ended_at,NOW())>?');$q->execute([$userId,$end->format('Y-m-d H:i:s'),$start->format('Y-m-d H:i:s')]);$seconds=0;
    foreach($q->fetchAll() as $row){$seconds+=os_interval_overlap_seconds(new DateTimeImmutable($row['started_at'],new DateTimeZone('Africa/Lagos')),new DateTimeImmutable($row['ended_at']?:'now',new DateTimeZone('Africa/Lagos')),$start,$end);}
    $q=$pdo->prepare('SELECT COUNT(DISTINCT task_id) FROM os_task_completion_events WHERE user_id=? AND completed_at>=? AND completed_at<?');$q->execute([$userId,$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s')]);
    $q2=$pdo->prepare("SELECT t.id,t.title,p.name project_name FROM os_tasks t LEFT JOIN os_projects p ON p.id=t.project_id WHERE t.user_id=? AND t.status IN ('inbox','next','doing','waiting') AND t.id<>COALESCE(?,0) ORDER BY FIELD(t.do_bucket,'now','today','tomorrow','this_week','next_week','this_month','next_month','this_quarter','this_year'),t.priority,COALESCE(t.due_at,'9999-12-31') LIMIT 1");$q2->execute([$userId,$focus['selected_task_id']??0]);
    if(!empty($focus['selected_task_id'])){$q3=$pdo->prepare('SELECT COALESCE(SUM(duration_seconds),0) FROM os_focus_intervals WHERE user_id=? AND task_id=?');$q3->execute([$userId,$focus['selected_task_id']]);$focus['task_focus_seconds']=(int)$q3->fetchColumn();}
    return ['session'=>$focus,'focus_today_seconds'=>$seconds,'tasks_slayed'=>(int)$q->fetchColumn(),'up_next'=>$q2->fetch()?:null];
}
function os_complete_task(PDO $pdo,int $userId,int $taskId,string $source='ui'): bool {
    $q=$pdo->prepare('SELECT status FROM os_tasks WHERE id=? AND user_id=? FOR UPDATE');$q->execute([$taskId,$userId]);$status=$q->fetchColumn();if($status===false)throw new RuntimeException('Task not found.');if($status==='done')return false;
    $now=os_focus_now()->format('Y-m-d H:i:s');$pdo->prepare("UPDATE os_tasks SET status='done',completed_at=?,updated_at=NOW() WHERE id=? AND user_id=?")->execute([$now,$taskId,$userId]);
    $key=$userId.':'.$taskId.':'.str_replace([' ',':','-'],'',$now);$pdo->prepare('INSERT INTO os_task_completion_events (user_id,task_id,completed_at,source,completion_key) VALUES (?,?,?,?,?)')->execute([$userId,$taskId,$now,$source,$key]);$completionId=(int)$pdo->lastInsertId();
    os_award_task_xp($pdo,$userId,$taskId,$completionId);os_emit_domain_event($pdo,$userId,'task.completed','task',$taskId,['completion_event_id'=>$completionId],$key);
    $pdo->prepare('UPDATE os_daily_priorities SET is_done=1,updated_at=NOW() WHERE task_id=? AND user_id=?')->execute([$taskId,$userId]);os_generate_recurrences($pdo,$userId);return true;
}
function os_focus_task(PDO $pdo,int $userId,int $taskId): array {
    $q=$pdo->prepare("SELECT t.*,p.name project_name FROM os_tasks t LEFT JOIN os_projects p ON p.id=t.project_id WHERE t.id=? AND t.user_id=? AND t.status NOT IN ('done','cancelled') LIMIT 1");$q->execute([$taskId,$userId]);$task=$q->fetch();if(!$task)throw new InvalidArgumentException('Choose an open task.');return $task;
}
function os_focus_select(PDO $pdo,int $userId,int $taskId,int $duration): void {
    if(!os_focus_valid_duration($duration))throw new InvalidArgumentException('Focus duration must be a multiple of 15 minutes.');os_focus_task($pdo,$userId,$taskId);
    $pdo->beginTransaction();$state=os_focus_lock_state($pdo,$userId);if($state['current_session_id']){$q=$pdo->prepare('SELECT status FROM os_focus_sessions WHERE id=? FOR UPDATE');$q->execute([$state['current_session_id']]);$status=$q->fetchColumn();if(in_array($status,['running','active','paused'],true)){ $pdo->rollBack();throw new RuntimeException('End or shift the current session before selecting another task.');}}
    $pdo->prepare('UPDATE os_focus_state SET selected_task_id=?,current_session_id=NULL,default_duration_minutes=? WHERE user_id=?')->execute([$taskId,$duration,$userId]);$pdo->commit();
}
function os_focus_start(PDO $pdo,int $userId,int $taskId,int $duration): int {
    $task=os_focus_task($pdo,$userId,$taskId);$estimate=(int)($task['estimate_minutes']??0);if($estimate<=0&&!os_focus_valid_duration($duration))throw new InvalidArgumentException('Focus duration must be a multiple of 15 minutes.');$duration=$estimate>0?$estimate:$duration;$now=os_focus_now()->format('Y-m-d H:i:s');
    $pdo->beginTransaction();$state=os_focus_lock_state($pdo,$userId);if($state['current_session_id']){$q=$pdo->prepare('SELECT status FROM os_focus_sessions WHERE id=? FOR UPDATE');$q->execute([$state['current_session_id']]);if(in_array($q->fetchColumn(),['running','active','paused'],true)){$pdo->rollBack();throw new RuntimeException('A focus session is already open.');}}
    $q=$pdo->prepare("INSERT INTO os_focus_sessions (user_id,task_id,project_id,intention,planned_duration_minutes,accumulated_seconds,running_started_at,started_at,status) VALUES (?,?,?,?,?,0,?,?, 'running')");$q->execute([$userId,$taskId,$task['project_id']?:null,$task['title'],$duration,$now,$now]);$id=(int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO os_focus_intervals (session_id,user_id,task_id,project_id,started_at) VALUES (?,?,?,?,?)')->execute([$id,$userId,$taskId,$task['project_id']?:null,$now]);$pdo->prepare('UPDATE os_focus_state SET selected_task_id=?,current_session_id=?,default_duration_minutes=? WHERE user_id=?')->execute([$taskId,$id,$duration,$userId]);$pdo->commit();return $id;
}
function os_focus_transition(PDO $pdo,int $userId,string $action): void {
    $pdo->beginTransaction();$state=os_focus_lock_state($pdo,$userId);if(!$state['current_session_id']){$pdo->rollBack();throw new RuntimeException('No focus session is open.');}$q=$pdo->prepare('SELECT * FROM os_focus_sessions WHERE id=? AND user_id=? FOR UPDATE');$q->execute([$state['current_session_id'],$userId]);$s=$q->fetch();if(!$s){$pdo->rollBack();throw new RuntimeException('Focus session not found.');}$now=os_focus_now();
    if($action==='pause') { if(!in_array($s['status'],['running','active'],true)){$pdo->rollBack();throw new RuntimeException('Only a running session can be paused.');}$x=os_focus_settle($pdo,$s,$now);$pdo->prepare("UPDATE os_focus_sessions SET status='paused',accumulated_seconds=?,running_started_at=NULL WHERE id=?")->execute([$x['accumulated_seconds'],$s['id']]); }
    elseif($action==='resume'){if($s['status']!=='paused'){$pdo->rollBack();throw new RuntimeException('Only a paused session can be resumed.');}$at=$now->format('Y-m-d H:i:s');$pdo->prepare("UPDATE os_focus_sessions SET status='running',running_started_at=?,ended_at=NULL WHERE id=?")->execute([$at,$s['id']]);$pdo->prepare('INSERT INTO os_focus_intervals (session_id,user_id,task_id,project_id,started_at) VALUES (?,?,?,?,?)')->execute([$s['id'],$userId,$s['task_id'],$s['project_id']?:null,$at]);}
    elseif($action==='end'){$x=os_focus_settle($pdo,$s,$now);$pdo->prepare("UPDATE os_focus_sessions SET status='stopped',accumulated_seconds=?,running_started_at=NULL,ended_at=NOW() WHERE id=?")->execute([$x['accumulated_seconds'],$s['id']]);$pdo->prepare('UPDATE os_focus_state SET current_session_id=NULL WHERE user_id=?')->execute([$userId]);}
    else{$pdo->rollBack();throw new InvalidArgumentException('Unknown focus transition.');}$pdo->commit();
}
function os_focus_shift(PDO $pdo,int $userId,string $reason,string $note,?int $destinationTaskId): void {
    if(trim($reason)===''&&trim($note)==='')throw new InvalidArgumentException('Choose a reason or add a note.');if($destinationTaskId)os_focus_task($pdo,$userId,$destinationTaskId);
    $pdo->beginTransaction();$state=os_focus_lock_state($pdo,$userId);if(!$state['current_session_id']){$pdo->prepare('UPDATE os_focus_state SET selected_task_id=?,current_session_id=NULL WHERE user_id=?')->execute([$destinationTaskId?:null,$userId]);$pdo->commit();return;}$q=$pdo->prepare('SELECT * FROM os_focus_sessions WHERE id=? AND user_id=? FOR UPDATE');$q->execute([$state['current_session_id'],$userId]);$s=$q->fetch();if(!$s||!in_array($s['status'],['running','active','paused'],true)){$pdo->prepare('UPDATE os_focus_state SET selected_task_id=?,current_session_id=NULL WHERE user_id=?')->execute([$destinationTaskId?:null,$userId]);$pdo->commit();return;}$x=os_focus_settle($pdo,$s,os_focus_now());
    $pdo->prepare("UPDATE os_focus_sessions SET status='interrupted',accumulated_seconds=?,running_started_at=NULL,ended_at=NOW() WHERE id=?")->execute([$x['accumulated_seconds'],$s['id']]);$pdo->prepare('INSERT INTO os_focus_interruptions (user_id,session_id,source_task_id,destination_task_id,reason,note,focus_seconds_before) VALUES (?,?,?,?,?,?,?)')->execute([$userId,$s['id'],$s['task_id'],$destinationTaskId?:null,$reason?:'Other',$note?:null,$x['accumulated_seconds']]);$pdo->prepare('UPDATE os_focus_state SET selected_task_id=?,current_session_id=NULL WHERE user_id=?')->execute([$destinationTaskId?:null,$userId]);$pdo->commit();
}
function os_focus_done(PDO $pdo,int $userId,int $taskId): ?int {
    $pdo->beginTransaction();$state=os_focus_lock_state($pdo,$userId);if($state['current_session_id']){$q=$pdo->prepare('SELECT * FROM os_focus_sessions WHERE id=? AND user_id=? FOR UPDATE');$q->execute([$state['current_session_id'],$userId]);$s=$q->fetch();if($s&&(int)$s['task_id']===$taskId){$x=os_focus_settle($pdo,$s,os_focus_now());$pdo->prepare("UPDATE os_focus_sessions SET status='completed',accumulated_seconds=?,running_started_at=NULL,ended_at=NOW(),completed_at=COALESCE(completed_at,NOW()) WHERE id=?")->execute([$x['accumulated_seconds'],$s['id']]);}}
    os_complete_task($pdo,$userId,$taskId,'focus');$q=$pdo->prepare("SELECT id FROM os_tasks WHERE user_id=? AND status IN ('inbox','next','doing','waiting') AND id<>? ORDER BY FIELD(do_bucket,'now','today','tomorrow','this_week','next_week','this_month','next_month','this_quarter','this_year'),priority,COALESCE(due_at,'9999-12-31') LIMIT 1");$q->execute([$userId,$taskId]);$next=$q->fetchColumn();$pdo->prepare('UPDATE os_focus_state SET selected_task_id=?,current_session_id=NULL WHERE user_id=?')->execute([$next?:null,$userId]);$pdo->commit();return $next?(int)$next:null;
}
