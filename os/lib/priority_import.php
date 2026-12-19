<?php
declare(strict_types=1);

const OS_PRIORITY_IMPORT_SOURCE='portfolio_20261103';

function os_priority_import_ensure_schema(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS os_priority_import_records(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,source_key VARCHAR(190) NOT NULL,entity_type ENUM('task','side_quest') NOT NULL,entity_id BIGINT UNSIGNED NOT NULL,source_snapshot_date DATE NOT NULL,metadata_json JSON NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,UNIQUE KEY uq_os_priority_source(user_id,source_key),INDEX idx_os_priority_entity(user_id,entity_type,entity_id),CONSTRAINT fk_os_priority_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS os_priority_import_runs(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,source_key VARCHAR(100) NOT NULL,mode ENUM('dry_run','apply') NOT NULL,status ENUM('started','completed','failed') NOT NULL,backup_path VARCHAR(500) NULL,report_json JSON NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,completed_at DATETIME NULL,INDEX idx_os_priority_run(user_id,created_at),CONSTRAINT fk_os_priority_run_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("ALTER TABLE os_tasks ADD COLUMN IF NOT EXISTS reported_completed_on DATE NULL");
}

function os_priority_normalize(string $value): string {
    $value=mb_strtolower(trim($value),'UTF-8');$value=preg_replace('/[^\pL\pN]+/u',' ',$value)??$value;return trim(preg_replace('/\s+/',' ',$value)??$value);
}

function os_priority_similarity(string $a,string $b): float {
    $left=array_values(array_unique(explode(' ',os_priority_normalize($a))));$right=array_values(array_unique(explode(' ',os_priority_normalize($b))));if(!$left||!$right)return 0.0;$union=array_unique([...$left,...$right]);return count(array_intersect($left,$right))/count($union);
}

function os_priority_fixture(): array {
    $path=dirname(__DIR__).'/imports/priority-work-20261103.fixture.json';$data=json_decode((string)file_get_contents($path),true);if(!is_array($data)||count($data['tasks']??[])!==24)throw new RuntimeException('Priority import fixture is invalid.');return $data;
}

function os_priority_import_plan(PDO $pdo,int $userId): array {
    os_priority_import_ensure_schema($pdo);$fixture=os_priority_fixture();
    $q=$pdo->prepare('SELECT * FROM os_projects WHERE user_id=?');$q->execute([$userId]);$projects=$q->fetchAll();$aliases=['xing'=>['xing','xinng']];$projectMap=[];$projectConflicts=[];
    foreach($fixture['projects'] as $spec){$names=$aliases[os_priority_normalize($spec['canonical'])]??[os_priority_normalize($spec['canonical'])];$matches=array_values(array_filter($projects,fn(array $p):bool=>in_array(os_priority_normalize((string)$p['name']),$names,true)));if(count($matches)===1)$projectMap[$spec['canonical']]=$matches[0];else $projectConflicts[$spec['canonical']]=array_map(fn($p)=>['id'=>(int)$p['id'],'name'=>$p['name']],$matches);}
    $plan=[];
    foreach($fixture['tasks'] as $task){$sourceKey=(string)$task['stable_key'];$type=($task['entity_type']??'task')==='sidequest'?'side_quest':'task';$mapped=$pdo->prepare('SELECT * FROM os_priority_import_records WHERE user_id=? AND source_key=?');$mapped->execute([$userId,$sourceKey]);$map=$mapped->fetch();
        if($map){$plan[]=['source'=>$task,'action'=>'REUSE','entity_type'=>$type,'entity_id'=>(int)$map['entity_id'],'reason'=>'Stable source mapping'];continue;}
        if($type==='side_quest'){$q=$pdo->prepare('SELECT id,title,status FROM os_side_quests WHERE user_id=?');$q->execute([$userId]);$matches=array_values(array_filter($q->fetchAll(),fn($r)=>os_priority_normalize($r['title'])===os_priority_normalize($task['title'])));$plan[]=['source'=>$task,'action'=>count($matches)===1?'UPDATE':(count($matches)>1?'CONFLICT':'CREATE'),'entity_type'=>$type,'entity_id'=>count($matches)===1?(int)$matches[0]['id']:null,'candidates'=>$matches,'reason'=>count($matches)>1?'Multiple exact sidequest matches':'Exact scoped matching'];continue;}
        $project=$projectMap[$task['project']]??null;if(!$project){$plan[]=['source'=>$task,'action'=>'CONFLICT','entity_type'=>'task','entity_id'=>null,'candidates'=>$projectConflicts[$task['project']]??[],'reason'=>'Parent project is missing or ambiguous'];continue;}
        $q=$pdo->prepare('SELECT id,title,status,external_task_id FROM os_tasks WHERE user_id=? AND project_id=?');$q->execute([$userId,$project['id']]);$rows=$q->fetchAll();$exact=array_values(array_filter($rows,fn($r)=>os_priority_normalize($r['title'])===os_priority_normalize($task['title'])));$similar=array_values(array_filter($rows,fn($r)=>os_priority_similarity($r['title'],$task['title'])>=0.45));
        if(count($exact)===1)$entry=['action'=>'UPDATE','entity_id'=>(int)$exact[0]['id'],'candidates'=>$exact,'reason'=>'One exact scoped title match'];elseif(count($exact)>1||$similar)$entry=['action'=>'CONFLICT','entity_id'=>null,'candidates'=>$exact?:$similar,'reason'=>'Potential duplicate requires owner review'];else $entry=['action'=>'CREATE','entity_id'=>null,'candidates'=>[],'reason'=>'No stable, exact, or materially similar scoped match'];
        $plan[]=['source'=>$task,'entity_type'=>'task','project_id'=>(int)$project['id'],'project_name'=>$project['name'],...$entry];
    }
    return ['source_key'=>OS_PRIORITY_IMPORT_SOURCE,'snapshot_date'=>$fixture['snapshot_date'],'items'=>$plan,'project_map'=>$projectMap,'project_conflicts'=>$projectConflicts];
}

function os_priority_import_apply(PDO $pdo,int $userId,array $plan): array {
    $counts=['reused'=>0,'updated'=>0,'created'=>0,'conflicts'=>0];$pdo->beginTransaction();try{
        foreach($plan['items'] as $item){$action=strtolower($item['action']);if($action==='conflict'){$counts['conflicts']++;continue;}$src=$item['source'];$type=$item['entity_type'];$id=(int)($item['entity_id']??0);
            if($type==='task'){$priority=['P0'=>1,'P1'=>2,'P2'=>3][$src['priority']]??3;$bucket=$src['priority']==='P0'?'this_week':($src['priority']==='P1'?'next_week':'this_month');if($action==='create'){$q=$pdo->prepare("INSERT INTO os_tasks(user_id,project_id,title,status,priority,do_bucket,project_sort_order,source_type,external_task_id,created_at,updated_at) VALUES(?,?,?,'next',?,?,?,'priority_import',?,NOW(),NOW())");$q->execute([$userId,$item['project_id'],$src['title'],$priority,$bucket,(int)$src['order'],$src['stable_key']]);$id=(int)$pdo->lastInsertId();$counts['created']++;}elseif($action==='update'){$pdo->prepare('UPDATE os_tasks SET priority=?,project_sort_order=?,external_task_id=COALESCE(external_task_id,?),updated_at=NOW() WHERE id=? AND user_id=?')->execute([$priority,(int)$src['order'],$src['stable_key'],$id,$userId]);$counts['updated']++;}else $counts['reused']++;}
            else{if($action==='create'){$pdo->prepare("INSERT INTO os_side_quests(user_id,title,hypothesis,time_cap_minutes,status,created_at,updated_at) VALUES(?,?,?,120,'approved',NOW(),NOW())")->execute([$userId,$src['title'],'Time-boxed verification and draft preparation; sending requires owner review.']);$id=(int)$pdo->lastInsertId();$counts['created']++;}elseif($action==='update')$counts['updated']++;else $counts['reused']++;}
            $pdo->prepare('INSERT INTO os_priority_import_records(user_id,source_key,entity_type,entity_id,source_snapshot_date,metadata_json) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE entity_type=VALUES(entity_type),entity_id=VALUES(entity_id),metadata_json=VALUES(metadata_json),updated_at=NOW()')->execute([$userId,$src['stable_key'],$type,$id,$plan['snapshot_date'],json_encode(['order'=>$src['order'],'priority'=>$src['priority']],JSON_UNESCAPED_SLASHES)]);os_audit($pdo,$userId,$type,$id,'priority_reconcile',null,['source_key'=>$src['stable_key'],'order'=>$src['order'],'priority'=>$src['priority']]);
        }
        $pdo->commit();return $counts;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
