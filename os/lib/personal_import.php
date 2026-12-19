<?php
declare(strict_types=1);

const OS_PERSONAL_IMPORT_SOURCE = 'skills-life-goals-2026-10-29';

function os_personal_import_skills(): array
{
    return [
        ['key'=>'content-creation-audience','name'=>'Content Creation – Building an Audience','category'=>'Creative','current'=>'Basic','target'=>'Advanced','importance'=>5,'goal'=>'50-million'],
        ['key'=>'coding-web-design','name'=>'Coding / Web Design','category'=>'Technical','current'=>'Intermediate','target'=>'Advanced','importance'=>10,'goal'=>'50-million'],
        ['key'=>'logo-design','name'=>'Logo Design','category'=>'Creative','current'=>'Basic','target'=>'Intermediate','importance'=>5,'goal'=>'retire-happy-at-50'],
        ['key'=>'3d-websites','name'=>'3D Websites','category'=>'Technical','current'=>'Basic','target'=>'Expert','importance'=>8,'goal'=>'50-million'],
        ['key'=>'react-native','name'=>'Mobile Development – React Native','category'=>'Technical','current'=>'Basic','target'=>'Intermediate','importance'=>10,'goal'=>'50-million'],
        ['key'=>'ndt','name'=>'NDT','category'=>'Technical','current'=>'Basic','target'=>'Expert','importance'=>5,'goal'=>'50-million'],
        ['key'=>'subsea-drone-piloting','name'=>'Subsea Drone Piloting','category'=>'Technical','current'=>'Basic','target'=>'Expert','importance'=>5,'goal'=>'50-million'],
        ['key'=>'video-editing','name'=>'Video Editing','category'=>'Creative','current'=>'Basic','target'=>'Intermediate','importance'=>7,'goal'=>'50-million'],
        ['key'=>'networking','name'=>'Networking','category'=>'Business','current'=>'Intermediate','target'=>'Expert','importance'=>10,'goal'=>'50-million'],
        ['key'=>'marketing','name'=>'Marketing','category'=>'Business','current'=>'Intermediate','target'=>'Expert','importance'=>10,'goal'=>'50-million'],
        ['key'=>'agent-building','name'=>'Agent Building','category'=>'Technical','current'=>'Basic','target'=>'Expert','importance'=>9,'goal'=>'50-million'],
    ];
}

function os_personal_import_goals(): array
{
    return [
        '50-million'=>['key'=>'50-million','title'=>'50 Million','goal_type'=>'major_achievement','description'=>'A financial goal with a target of 50 million. Currency and exact measurement remain pending clarification.','measurement_type'=>'qualitative','target_value'=>'50000000','unit'=>null,'aliases'=>['50 Million','50 million by Dec 31st','Make 50 Million','Earn 50 Million','₦50 Million','Financial Goal — 50 Million']],
        'cfa-finance'=>['key'=>'cfa-finance','title'=>'CFA – Finance','goal_type'=>'major_achievement','description'=>'Develop advanced financial expertise through the CFA pathway.','measurement_type'=>'milestone_based','target_value'=>null,'unit'=>null,'aliases'=>['CFA – Finance','CFA - Finance','CFA Finance']],
        'crypto-auditing'=>['key'=>'crypto-auditing','title'=>'Crypto Auditing','goal_type'=>'major_achievement','description'=>'Develop expertise and demonstrated competency in cryptocurrency and blockchain auditing.','measurement_type'=>'milestone_based','target_value'=>null,'unit'=>null,'aliases'=>['Crypto Auditing','Cryptocurrency Auditing','Blockchain Auditing']],
        'retire-happy-at-50'=>['key'=>'retire-happy-at-50','title'=>'Retire Happy at 50','goal_type'=>'life_direction','description'=>'Achieve the financial security and personal circumstances required to retire happily by age 50.','measurement_type'=>'milestone_based','target_value'=>null,'unit'=>'age 50','aliases'=>['Retire Happy at 50','Retire Happy','Retire at 50']],
        'aqqute-100m'=>['key'=>'aqqute-100m','title'=>'Build Aqqute into a $100 Million Business','goal_type'=>'major_achievement','description'=>'Build Aqqute into a business worth $100 million. The specific financial measure has not yet been defined.','measurement_type'=>'monetary','target_value'=>'100000000','unit'=>'USD','aliases'=>['Build Aqqute into a $100 Million Business','Aqqute $100 Million Business','Aqqute 100 Million']],
        'aqqute-five-clients'=>['key'=>'aqqute-five-clients','title'=>'Get 5 Consistent $500/Month Clients for Aqqute','goal_type'=>'major_achievement','description'=>'Secure and maintain five consistently paying Aqqute clients, each providing at least $500 in recurring monthly revenue. The retention period remains configurable.','measurement_type'=>'count','target_value'=>'5','unit'=>'paying clients','aliases'=>['Get 5 Consistent $500/Month Clients for Aqqute','5 Consistent Aqqute Clients','Five Consistent Aqqute Clients']],
        'nonagon-1m-funding'=>['key'=>'nonagon-1m-funding','title'=>'Raise $1,000,000 for Nonagon','goal_type'=>'major_achievement','description'=>'Secure $1 million in qualifying, verified funding for Nonagon.','measurement_type'=>'monetary','target_value'=>'1000000','unit'=>'USD','aliases'=>['Raise $1,000,000 for Nonagon','Raise 1,000,000 for Nonagon','Nonagon $1 Million Funding']],
        'aquila-10000-followers'=>['key'=>'aquila-10000-followers','title'=>'Get 10,000 Followers Across Socials (Aquila)','goal_type'=>'major_achievement','description'=>"Grow Aquila's combined following across personal social media accounts to 10,000 followers.",'measurement_type'=>'count','target_value'=>'10000','unit'=>'followers','aliases'=>['Get 10,000 Followers Across Socials (Aquila)','Aquila 10,000 Followers','10,000 Followers Across Socials']],
    ];
}

function os_personal_import_conversions(): array
{
    return [
        ['key'=>'cfa-finance','goal'=>'cfa-finance','aliases'=>['CFA – Finance','CFA - Finance','CFA Finance']],
        ['key'=>'crypto-auditing','goal'=>'crypto-auditing','aliases'=>['Crypto Auditing','Cryptocurrency Auditing','Blockchain Auditing']],
    ];
}

function os_personal_norm(string $value): string
{
    $value=mb_strtolower(trim($value),'UTF-8');
    $value=str_replace(['–','—','&'],['-','-',' and '],$value);
    $value=preg_replace('/[^a-z0-9]+/u',' ',(string)$value);
    return trim(preg_replace('/\s+/',' ',(string)$value));
}

function os_personal_level(string $level): string
{
    return match(strtolower(trim($level))){'basic','beginner'=>'developing','intermediate','intermediatte'=>'practicing','advanced','advances'=>'advanced','expert'=>'expert',default=>throw new InvalidArgumentException('Unknown imported skill level: '.$level)};
}

function os_personal_import_ensure_schema(PDO $pdo): void
{
    os_skills_ensure_schema($pdo);
    $pdo->exec("CREATE TABLE IF NOT EXISTS os_personal_import_records (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,source_key VARCHAR(100) NOT NULL,stable_identifier VARCHAR(190) NOT NULL,entity_type ENUM('skill','goal','conversion') NOT NULL,entity_id BIGINT UNSIGNED NOT NULL,related_entity_id BIGINT UNSIGNED NULL,metadata_json JSON NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,UNIQUE KEY uq_os_personal_import_identifier(user_id,source_key,stable_identifier),INDEX idx_os_personal_import_entity(user_id,entity_type,entity_id),CONSTRAINT fk_os_personal_import_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS os_personal_import_runs (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,source_key VARCHAR(100) NOT NULL,mode ENUM('dry_run','apply') NOT NULL,status ENUM('started','completed','failed') NOT NULL,backup_path VARCHAR(500) NULL,report_json JSON NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,completed_at DATETIME NULL,INDEX idx_os_personal_import_runs(user_id,source_key,created_at),CONSTRAINT fk_os_personal_import_run_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function os_personal_find_match(array $records,array $aliases): array
{
    $accepted=array_values(array_unique(array_map('os_personal_norm',$aliases)));
    $matches=array_values(array_filter($records,fn($row)=>in_array(os_personal_norm((string)($row['name']??$row['title']??'')),$accepted,true)));
    if(count($matches)===1)return ['kind'=>'matched','record'=>$matches[0],'candidates'=>[]];
    if(count($matches)>1)return ['kind'=>'ambiguous','record'=>null,'candidates'=>$matches];
    return ['kind'=>'missing','record'=>null,'candidates'=>[]];
}

function os_personal_import_plan(PDO $pdo,int $userId): array
{
    $q=$pdo->prepare('SELECT * FROM os_goals WHERE user_id=? ORDER BY id');$q->execute([$userId]);$goals=$q->fetchAll();
    $q=$pdo->prepare('SELECT * FROM os_skills WHERE user_id=? ORDER BY id');$q->execute([$userId]);$skills=$q->fetchAll();
    $q=$pdo->prepare('SELECT stable_identifier,entity_type,entity_id,related_entity_id FROM os_personal_import_records WHERE user_id=? AND source_key=?');$q->execute([$userId,OS_PERSONAL_IMPORT_SOURCE]);$maps=[];foreach($q->fetchAll() as $row)$maps[$row['stable_identifier']]=$row;
    $plan=['goals'=>[],'skills'=>[],'conversions'=>[]];
    foreach(os_personal_import_goals() as $key=>$goal){$sid='flox-seed:goal:'.$key;$mapped=$maps[$sid]??null;$record=null;if($mapped){foreach($goals as $g)if((int)$g['id']===(int)$mapped['entity_id'])$record=$g;}$match=$record?['kind'=>'mapped','record'=>$record,'candidates'=>[]]:os_personal_find_match($goals,$goal['aliases']);$plan['goals'][$key]=['stable_identifier'=>$sid,'source'=>$goal,'action'=>in_array($match['kind'],['mapped','matched'],true)?'update':($match['kind']==='ambiguous'?'skip':'create'),'record'=>$match['record'],'match_kind'=>$match['kind'],'candidates'=>$match['candidates']];}
    $aliases=['content-creation-audience'=>['Content Creation – Building an Audience','Content Creation','Audience Building'],'coding-web-design'=>['Coding / Web Design','Web Development','Coding and Web Design'],'logo-design'=>['Logo Design'],'3d-websites'=>['3D Websites'],'react-native'=>['Mobile Development – React Native','React Native','React Native Development'],'ndt'=>['NDT'],'subsea-drone-piloting'=>['Subsea Drone Piloting'],'video-editing'=>['Video Editing'],'networking'=>['Networking'],'marketing'=>['Marketing'],'agent-building'=>['Agent Building','AI Agent Building','AI Agents Development']];
    foreach(os_personal_import_skills() as $skill){$sid='flox-seed:skill:'.$skill['key'];$mapped=$maps[$sid]??null;$record=null;if($mapped){foreach($skills as $s)if((int)$s['id']===(int)$mapped['entity_id'])$record=$s;}$match=$record?['kind'=>'mapped','record'=>$record,'candidates'=>[]]:os_personal_find_match($skills,$aliases[$skill['key']]);$plan['skills'][$skill['key']]=['stable_identifier'=>$sid,'source'=>$skill,'action'=>in_array($match['kind'],['mapped','matched'],true)?'update':($match['kind']==='ambiguous'?'skip':'create'),'record'=>$match['record'],'match_kind'=>$match['kind'],'candidates'=>$match['candidates']];}
    foreach(os_personal_import_conversions() as $conversion){$sid='flox-seed:conversion:'.$conversion['key'];$match=os_personal_find_match($skills,$conversion['aliases']);$plan['conversions'][$conversion['key']]=['stable_identifier'=>$sid,'source'=>$conversion,'action'=>$match['kind']==='matched'?'archive':($match['kind']==='ambiguous'?'skip':'not_found'),'record'=>$match['record'],'match_kind'=>$match['kind'],'candidates'=>$match['candidates']];}
    return $plan;
}

function os_personal_import_map(PDO $pdo,int $userId,string $sid,string $type,int $entityId,?int $relatedId,array $metadata=[]): void
{
    $q=$pdo->prepare('INSERT INTO os_personal_import_records(user_id,source_key,stable_identifier,entity_type,entity_id,related_entity_id,metadata_json) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE entity_type=VALUES(entity_type),entity_id=VALUES(entity_id),related_entity_id=VALUES(related_entity_id),metadata_json=VALUES(metadata_json),updated_at=NOW()');
    $q->execute([$userId,OS_PERSONAL_IMPORT_SOURCE,$sid,$type,$entityId,$relatedId,json_encode($metadata,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)]);
}

function os_personal_goal_snapshot(array $g): array
{
    return array_intersect_key($g,array_flip(['title','description','outcome','goal_type','measurement_type','target_value','unit','status','horizon','target_date','start_date','deadline','priority','completed_at']));
}

function os_personal_import_apply(PDO $pdo,int $userId,array $plan): array
{
    $report=['goals'=>[],'skills'=>[],'conversions'=>[],'duplicate_records_prevented'=>0,'historical'=>[],'ambiguities'=>[]];
    $pdo->beginTransaction();
    try{
        $goalIds=[];
        foreach($plan['goals'] as $key=>$item){
            $src=$item['source'];
            if($item['action']==='skip'){$report['ambiguities'][]=['type'=>'goal','name'=>$src['title'],'candidates'=>array_column($item['candidates'],'title')];$report['goals'][]=['name'=>$src['title'],'action'=>'Skipped','id'=>null,'type'=>$src['goal_type'],'associations'=>[],'notes'=>'Ambiguous equivalent goals'];continue;}
            if($item['action']==='create'){
                $q=$pdo->prepare("INSERT INTO os_goals(user_id,title,outcome,horizon,status,description,goal_type,measurement_type,target_value,unit,priority,created_at,updated_at) VALUES (?,?,?,'someday','active',?,?,?,?,?,50,NOW(),NOW())");
                $q->execute([$userId,$src['title'],$src['description'],$src['description'],$src['goal_type'],$src['measurement_type'],$src['target_value'],$src['unit']]);$id=(int)$pdo->lastInsertId();$after=$pdo->query('SELECT * FROM os_goals WHERE id='.$id)->fetch();$pdo->prepare('INSERT INTO os_goal_versions(goal_id,version_no,snapshot_json,reason,actor_user_id) VALUES (?,1,?,?,?)')->execute([$id,json_encode(os_personal_goal_snapshot($after)),'Skills and life goals import',$userId]);$action='Created';
            }else{
                $before=$item['record'];$id=(int)$before['id'];
                if($key==='50-million'){$q=$pdo->prepare('UPDATE os_goals SET description=COALESCE(description,?),outcome=COALESCE(outcome,?),updated_at=NOW() WHERE id=? AND user_id=?');$q->execute([$src['description'],$src['description'],$id,$userId]);}else{$q=$pdo->prepare('UPDATE os_goals SET description=?,outcome=?,goal_type=?,measurement_type=?,target_value=?,unit=?,updated_at=NOW() WHERE id=? AND user_id=?');$q->execute([$src['description'],$src['description'],$src['goal_type'],$src['measurement_type'],$src['target_value'],$src['unit'],$id,$userId]);}$after=$pdo->query('SELECT * FROM os_goals WHERE id='.$id)->fetch();$changed=os_personal_goal_snapshot($before)!=os_personal_goal_snapshot($after);
                if($changed){$v=$pdo->prepare('SELECT COALESCE(MAX(version_no),0)+1 FROM os_goal_versions WHERE goal_id=?');$v->execute([$id]);$version=(int)$v->fetchColumn();$pdo->prepare('INSERT INTO os_goal_versions(goal_id,version_no,snapshot_json,reason,actor_user_id) VALUES (?,?,?,?,?)')->execute([$id,$version,json_encode(os_personal_goal_snapshot($after)),'Skills and life goals reconciliation',$userId]);os_audit($pdo,$userId,'goal',$id,'reconcile',os_personal_goal_snapshot($before),os_personal_goal_snapshot($after));}$action=$changed?'Updated':'Matched existing';$report['duplicate_records_prevented']++;
            }
            $goalIds[$key]=$id;os_personal_import_map($pdo,$userId,$item['stable_identifier'],'goal',$id,null,['title'=>$src['title']]);$report['goals'][]=['name'=>$src['title'],'action'=>$action,'id'=>$id,'type'=>$src['goal_type'],'associations'=>[],'notes'=>$key==='50-million'?'Currency and exact measure remain unconfirmed; no progress automation created.':'No milestones or progress generated.'];
        }
        foreach($plan['skills'] as $key=>$item){
            $src=$item['source'];
            if($item['action']==='skip'){$report['ambiguities'][]=['type'=>'skill','name'=>$src['name'],'candidates'=>array_column($item['candidates'],'name')];$report['skills'][]=['name'=>$src['name'],'action'=>'Skipped','id'=>null,'category'=>$src['category'],'associations'=>[],'notes'=>'Ambiguous equivalent skills'];continue;}
            $goalId=$goalIds[$src['goal']]??0;if(!$goalId)throw new RuntimeException('Required goal unavailable for '.$src['name']);
            if($item['action']==='create'){$id=os_skill_save($pdo,$userId,['name'=>$src['name'],'category'=>$src['category'],'starting_level'=>os_personal_level($src['current']),'target_level'=>os_personal_level($src['target']),'importance_rating'=>$src['importance'],'goal_ids'=>[$goalId],'status'=>'active']);$action='Created';}
            else{$before=$item['record'];$id=(int)$before['id'];$gq=$pdo->prepare('SELECT goal_id FROM os_skill_goal_links WHERE skill_id=? AND user_id=?');$gq->execute([$id,$userId]);$skillGoals=array_map('intval',$gq->fetchAll(PDO::FETCH_COLUMN));if(!in_array($goalId,$skillGoals,true))$skillGoals[]=$goalId;os_skill_save($pdo,$userId,['id'=>$id,'name'=>$src['name'],'category'=>$src['category'],'starting_level'=>os_personal_level($src['current']),'target_level'=>os_personal_level($src['target']),'importance_rating'=>$src['importance'],'goal_ids'=>$skillGoals,'status'=>$before['status']==='archived'?'active':$before['status']]);$action='Updated';$report['duplicate_records_prevented']++;}
            os_personal_import_map($pdo,$userId,$item['stable_identifier'],'skill',$id,$goalId,['import_current_level'=>$src['current'],'flox_starting_level'=>os_personal_level($src['current']),'importance'=>$src['importance']]);$report['skills'][]=['name'=>$src['name'],'action'=>$action,'id'=>$id,'category'=>$src['category'],'current_level'=>$src['current'].' (Flox baseline: '.ucfirst(os_personal_level($src['current'])).')','target_level'=>$src['target'],'importance'=>$src['importance'],'associations'=>[$plan['goals'][$src['goal']]['source']['title']],'notes'=>'XP, focus, task links and assessment-backed mastery preserved.'];
        }
        $projectLinks=['aqqute-100m'=>'Aqqute','aqqute-five-clients'=>'Aqqute','nonagon-1m-funding'=>'Nonagon'];
        foreach($projectLinks as $goalKey=>$projectName){if(empty($goalIds[$goalKey]))continue;$q=$pdo->prepare('SELECT id,name FROM os_projects WHERE user_id=? AND LOWER(name)=LOWER(?)');$q->execute([$userId,$projectName]);$projects=$q->fetchAll();if(count($projects)===1){$pdo->prepare('INSERT IGNORE INTO os_project_goals(project_id,goal_id,contribution_note) VALUES (?,?,?)')->execute([(int)$projects[0]['id'],$goalIds[$goalKey],'Imported life-goal association']);foreach($report['goals'] as &$r)if($r['id']===$goalIds[$goalKey])$r['associations'][]=$projectName;unset($r);}elseif(count($projects)>1)$report['ambiguities'][]=['type'=>'project','name'=>$projectName,'candidates'=>array_column($projects,'name')];else $report['ambiguities'][]=['type'=>'project','name'=>$projectName,'candidates'=>[],'note'=>'Existing project not found; none created.'];}
        foreach($plan['conversions'] as $key=>$item){$goalId=$goalIds[$item['source']['goal']]??0;if($item['action']==='archive'){$skill=$item['record'];$id=(int)$skill['id'];$counts=[];foreach(['xp_events'=>'SELECT COUNT(*) FROM os_skill_xp_events WHERE skill_id=?','task_links'=>'SELECT COUNT(*) FROM os_task_skills WHERE skill_id=?','evidence'=>'SELECT COUNT(*) FROM os_skill_evidence WHERE skill_id=?','focus_allocations'=>'SELECT COUNT(*) FROM os_focus_skill_allocations WHERE skill_id=?','assessments'=>'SELECT COUNT(*) FROM os_skill_assessments WHERE skill_id=?'] as $label=>$sql){$q=$pdo->prepare($sql);$q->execute([$id]);$counts[$label]=(int)$q->fetchColumn();}$pdo->prepare("UPDATE os_skills SET status='archived',updated_at=NOW() WHERE id=? AND user_id=?")->execute([$id,$userId]);os_personal_import_map($pdo,$userId,$item['stable_identifier'],'conversion',$id,$goalId,['history_preserved'=>$counts]);os_audit($pdo,$userId,'skill',$id,'convert_to_goal',['status'=>$skill['status']],['status'=>'archived','goal_id'=>$goalId]);$report['conversions'][]=['name'=>$skill['name'],'action'=>'Archived','id'=>$id,'goal_id'=>$goalId,'history'=>$counts,'notes'=>'Original skill retained; no XP transferred to goal progress.'];$report['historical'][]=['skill'=>$skill['name'],...$counts];}
            elseif($item['action']==='skip'){$report['ambiguities'][]=['type'=>'conversion','name'=>$key,'candidates'=>array_column($item['candidates'],'name')];$report['conversions'][]=['name'=>$key,'action'=>'Skipped','id'=>null,'goal_id'=>$goalId,'notes'=>'Ambiguous source skills'];}
            else{$report['conversions'][]=['name'=>$key,'action'=>'Not found','id'=>null,'goal_id'=>$goalId,'notes'=>'Goal reconciled; no legacy active skill required archival.'];}}
        $pdo->commit();return $report;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

function os_personal_import_verify(PDO $pdo,int $userId): array
{
    $requested=array_column(os_personal_import_skills(),'name');$marks=implode(',',array_fill(0,count($requested),'?'));
    $q=$pdo->prepare("SELECT COUNT(*) FROM os_skills WHERE user_id=? AND status='active'");$q->execute([$userId]);$total=(int)$q->fetchColumn();
    $q=$pdo->prepare("SELECT COUNT(*) FROM os_skills WHERE user_id=? AND status='active' AND name IN ($marks)");$q->execute([$userId,...$requested]);$requestedActive=(int)$q->fetchColumn();
    $q=$pdo->prepare("SELECT COUNT(*) FROM os_skills WHERE user_id=? AND status='active' AND (LOWER(name) IN ('cfa – finance','cfa - finance','cfa finance','crypto auditing','cryptocurrency auditing','blockchain auditing'))");$q->execute([$userId]);$convertedActive=(int)$q->fetchColumn();
    $q=$pdo->prepare("SELECT COUNT(*) FROM os_skill_goal_links l JOIN os_skills s ON s.id=l.skill_id WHERE l.user_id=? AND s.status='active' AND s.name IN ($marks)");$q->execute([$userId,...$requested]);$links=(int)$q->fetchColumn();
    $q=$pdo->prepare("SELECT COUNT(*) FROM os_personal_import_records WHERE user_id=? AND source_key=? AND entity_type='goal'");$q->execute([$userId,OS_PERSONAL_IMPORT_SOURCE]);$goalMaps=(int)$q->fetchColumn();
    return ['total_active_skills'=>$total,'requested_active_skills'=>$requestedActive,'requested_skill_goal_links'=>$links,'converted_skills_still_active'=>$convertedActive,'mapped_goals'=>$goalMaps,'pass'=>$requestedActive===11&&$links>=11&&$convertedActive===0&&$goalMaps===8];
}
