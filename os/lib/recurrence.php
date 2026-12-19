<?php
declare(strict_types=1);

const OS_RECURRENCE_TZ = 'Africa/Lagos';

function os_recurrence_pattern(array $input): array {
    $frequency=(string)($input['frequency']??'none');
    if(!in_array($frequency,['daily','weekly','monthly','custom'],true))throw new InvalidArgumentException('Choose daily, weekly, monthly, or custom recurrence.');
    $interval=max(1,(int)($input['interval']??1));
    if($interval>365)throw new InvalidArgumentException('Repeat interval must be between 1 and 365.');
    $unit=(string)($input['custom_unit']??'day');
    if(!in_array($unit,['day','week','month'],true))$unit='day';
    $weekdays=array_values(array_unique(array_filter(array_map('intval',(array)($input['weekdays']??[])),static fn(int $day):bool=>$day>=1&&$day<=7)));
    sort($weekdays);
    $monthDay=max(1,min(31,(int)($input['month_day']??1)));
    $limit=trim((string)($input['occurrence_limit']??''));
    if($limit!==''&&(!ctype_digit($limit)||(int)$limit<1||(int)$limit>10000))throw new InvalidArgumentException('Occurrence limit must be between 1 and 10,000.');
    return ['interval'=>$interval,'custom_unit'=>$unit,'weekdays'=>$weekdays,'month_day'=>$monthDay,'occurrence_limit'=>$limit===''?null:(int)$limit];
}

function os_recurrence_matches(array $rule,DateTimeImmutable $date): bool {
    $start=new DateTimeImmutable((string)$rule['starts_on'],new DateTimeZone(OS_RECURRENCE_TZ));
    if($date<$start||(!empty($rule['ends_on'])&&$date>new DateTimeImmutable((string)$rule['ends_on'],new DateTimeZone(OS_RECURRENCE_TZ))))return false;
    $pattern=is_array($rule['pattern_json']??null)?$rule['pattern_json']:(json_decode((string)($rule['pattern_json']??'{}'),true)?:[]);
    $frequency=(string)$rule['frequency'];$unit=$frequency==='custom'?(string)($pattern['custom_unit']??'day'):['daily'=>'day','weekly'=>'week','monthly'=>'month'][$frequency];
    $interval=max(1,(int)($pattern['interval']??1));$days=(int)$start->diff($date)->format('%a');
    if($unit==='day')return $days%$interval===0;
    if($unit==='week'){
        if(intdiv($days,7)%$interval!==0)return false;
        $weekdays=array_map('intval',(array)($pattern['weekdays']??[]));if(!$weekdays)$weekdays=[(int)$start->format('N')];
        return in_array((int)$date->format('N'),$weekdays,true);
    }
    $months=((int)$date->format('Y')-(int)$start->format('Y'))*12+(int)$date->format('n')-(int)$start->format('n');
    if($months<0||$months%$interval!==0)return false;
    $wanted=max(1,min(31,(int)($pattern['month_day']??$start->format('j'))));$last=(int)$date->format('t');
    if($wanted>$last&&($rule['month_end_policy']??'last_day')==='skip')return false;
    return (int)$date->format('j')===min($wanted,$last);
}

function os_recurrence_bucket(DateTimeImmutable $date,DateTimeImmutable $today): string {
    $days=(int)$today->diff($date)->format('%r%a');
    if($days===0)return 'today';if($days===1)return 'tomorrow';if($days<=7)return 'this_week';if($days<=14)return 'next_week';
    return $date->format('Y-m')===$today->format('Y-m')?'this_month':'next_month';
}

function os_recurrence_next_date(array $rule,string $afterDate,int $occurrencesUsed=0): ?string {
    $pattern=is_array($rule['pattern_json']??null)?$rule['pattern_json']:(json_decode((string)($rule['pattern_json']??'{}'),true)?:[]);
    $limit=(int)($pattern['occurrence_limit']??0);
    if($limit>0&&$occurrencesUsed>=$limit)return null;
    $after=DateTimeImmutable::createFromFormat('!Y-m-d',substr($afterDate,0,10),new DateTimeZone(OS_RECURRENCE_TZ));
    if(!$after)return null;
    $start=new DateTimeImmutable((string)$rule['starts_on'],new DateTimeZone(OS_RECURRENCE_TZ));
    $date=$after->modify('+1 day');
    if($date<$start)$date=$start;
    $end=!empty($rule['ends_on'])?new DateTimeImmutable((string)$rule['ends_on'],new DateTimeZone(OS_RECURRENCE_TZ)):$date->modify('+36600 days');
    for(;$date<=$end;$date=$date->modify('+1 day'))if(os_recurrence_matches($rule,$date))return $date->format('Y-m-d');
    return null;
}

function os_recurrence_project_dates(array $rule,string $rangeStart,string $rangeEnd,int $occurrencesUsed=0): array {
    $tz=new DateTimeZone(OS_RECURRENCE_TZ);
    $start=DateTimeImmutable::createFromFormat('!Y-m-d',$rangeStart,$tz);
    $end=DateTimeImmutable::createFromFormat('!Y-m-d',$rangeEnd,$tz);
    if(!$start||!$end||$start>$end)return [];

    $pattern=is_array($rule['pattern_json']??null)?$rule['pattern_json']:(json_decode((string)($rule['pattern_json']??'{}'),true)?:[]);
    $limit=(int)($pattern['occurrence_limit']??0);
    $dates=[];
    for($date=$start;$date<=$end;$date=$date->modify('+1 day')){
        if($limit&&$occurrencesUsed+count($dates)>=$limit)break;
        if(os_recurrence_matches($rule,$date))$dates[]=$date->format('Y-m-d');
    }
    return $dates;
}

function os_recurrence_save(PDO $pdo,int $userId,int $taskId,array $input): int {
    $q=$pdo->prepare('SELECT * FROM os_tasks WHERE id=? AND user_id=? LIMIT 1');$q->execute([$taskId,$userId]);$task=$q->fetch();
    if(!$task)throw new InvalidArgumentException('Task not found.');
    $templateId=(int)($task['recurrence_template_id']?:$task['id']);$pattern=os_recurrence_pattern($input);
    $frequency=(string)$input['frequency'];$starts=(string)($input['starts_on']??os_lagos_today());
    $validDate=static function(string $value):bool{return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/',$value,$parts)===1&&checkdate((int)$parts[2],(int)$parts[3],(int)$parts[1]);};
    if(!$validDate($starts))throw new InvalidArgumentException('Choose a valid recurrence start date.');
    $ends=trim((string)($input['ends_on']??''));if($ends!==''&&!$validDate($ends))throw new InvalidArgumentException('Choose a valid recurrence end date.');
    if($ends!==''&&$ends<$starts)throw new InvalidArgumentException('Recurrence end date must be on or after its start date.');
    $time=trim((string)($input['time_of_day']??'09:00'));if(!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$time))throw new InvalidArgumentException('Choose a valid recurrence time.');
    $policy=($input['month_end_policy']??'last_day')==='skip'?'skip':'last_day';
    $q=$pdo->prepare('SELECT id FROM os_recurrence_rules WHERE user_id=? AND template_task_id=? LIMIT 1');$q->execute([$userId,$templateId]);$ruleId=(int)($q->fetchColumn()?:0);
    $json=json_encode($pattern,JSON_UNESCAPED_SLASHES);
    if($ruleId){$pdo->prepare("UPDATE os_recurrence_rules SET frequency=?,pattern_json=?,time_of_day=?,month_end_policy=?,status='active',starts_on=?,ends_on=?,updated_at=NOW() WHERE id=? AND user_id=?")->execute([$frequency,$json,$time.':00',$policy,$starts,$ends?:null,$ruleId,$userId]);}
    else{$pdo->prepare("INSERT INTO os_recurrence_rules(user_id,template_task_id,frequency,pattern_json,time_of_day,month_end_policy,status,starts_on,ends_on,created_at,updated_at) VALUES(?,?,?,?,?,?,'active',?,?,NOW(),NOW())")->execute([$userId,$templateId,$frequency,$json,$time.':00',$policy,$starts,$ends?:null]);$ruleId=(int)$pdo->lastInsertId();}
    $pdo->prepare("UPDATE os_tasks SET source_type='recurrence_template',recurrence_rule_id=?,updated_at=NOW() WHERE id=? AND user_id=?")->execute([$ruleId,$templateId,$userId]);
    return $ruleId;
}

function os_generate_recurrences(PDO $pdo,int $userId,int $days=45): int {
    $q=$pdo->prepare("SELECT r.*,t.title,t.notes,t.project_id,t.priority,t.estimate_minutes,t.cost_minor,t.currency,t.important,t.effort_category FROM os_recurrence_rules r JOIN os_tasks t ON t.id=r.template_task_id AND t.user_id=r.user_id JOIN os_projects p ON p.id=t.project_id AND p.user_id=t.user_id WHERE r.user_id=? AND r.status='active' AND t.status<>'cancelled' AND p.status NOT IN ('cancelled','closed','archived')");$q->execute([$userId]);
    $today=new DateTimeImmutable('today',new DateTimeZone(OS_RECURRENCE_TZ));$end=$today->modify('+'.max(0,$days).' days');$created=0;
    foreach($q->fetchAll() as $rule){$pattern=json_decode((string)$rule['pattern_json'],true)?:[];$limit=(int)($pattern['occurrence_limit']??0);
        $openQ=$pdo->prepare("SELECT 1 FROM os_tasks WHERE user_id=? AND recurrence_rule_id=? AND source_type='recurrence' AND status NOT IN ('done','cancelled') LIMIT 1");$openQ->execute([$userId,$rule['id']]);if($openQ->fetchColumn())continue;
        $countQ=$pdo->prepare("SELECT COUNT(*) FROM os_tasks WHERE user_id=? AND recurrence_rule_id=? AND source_type='recurrence' AND (status='done' OR (status='cancelled' AND completed_at IS NOT NULL))");$countQ->execute([$userId,$rule['id']]);$count=(int)$countQ->fetchColumn();if($limit&&$count>=$limit)continue;
        $lastQ=$pdo->prepare("SELECT MAX(occurrence_date) FROM os_tasks WHERE user_id=? AND recurrence_rule_id=? AND source_type='recurrence' AND (status='done' OR (status='cancelled' AND completed_at IS NOT NULL))");$lastQ->execute([$userId,$rule['id']]);$last=$lastQ->fetchColumn();
        $date=$last?new DateTimeImmutable((string)$last,new DateTimeZone(OS_RECURRENCE_TZ)):$today;
        if(!$last){$start=new DateTimeImmutable((string)$rule['starts_on'],new DateTimeZone(OS_RECURRENCE_TZ));if($date<$start)$date=$start;}
        if($last)$date=$date->modify('+1 day');
        for(;$date<=$end;$date=$date->modify('+1 day')){if($limit&&$count>=$limit)break;if(!os_recurrence_matches($rule,$date))continue;$day=$date->format('Y-m-d');$key='recurrence:'.$rule['id'].':'.$day;
            $insert=$pdo->prepare("INSERT IGNORE INTO os_tasks(user_id,project_id,title,notes,status,priority,due_at,do_at,do_bucket,estimate_minutes,cost_minor,currency,important,effort_category,recurrence_rule_id,recurrence_template_id,occurrence_date,source_type,external_task_id,created_at,updated_at) VALUES(?,?,?,?,'next',?,?,?,?,?,?,?,?,?,?,?,?,'recurrence',?,NOW(),NOW())");
            $insert->execute([$userId,$rule['project_id'],$rule['title'],$rule['notes'],(int)$rule['priority'],$day.' 23:59:59',$day.' '.($rule['time_of_day']?:'09:00:00'),os_recurrence_bucket($date,$today),$rule['estimate_minutes'],$rule['cost_minor'],$rule['currency'],$rule['important'],$rule['effort_category'],$rule['id'],$rule['template_task_id'],$day,$key]);
            if(!$insert->rowCount())continue;$taskId=(int)$pdo->lastInsertId();$pdo->prepare('INSERT IGNORE INTO os_task_skills(task_id,skill_id,xp_allocation_percent,difficulty_level) SELECT ?,skill_id,xp_allocation_percent,difficulty_level FROM os_task_skills WHERE task_id=?')->execute([$taskId,$rule['template_task_id']]);$created++;break;
        }
    }
    return $created;
}
