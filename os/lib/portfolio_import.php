<?php
declare(strict_types=1);

function os_portfolio_source_rows(): array
{
    return [
        ['sn'=>1,'name'=>'OFISSA','cost_ngn'=>100000,'cost_frequency'=>'monthly','annual_upside_ngn'=>1000000000,'maturity_months'=>120,'maturity_label'=>null,'desire'=>5,'certainty'=>7,'current_monthly_revenue_ngn'=>250000,'weekly_grind_hours'=>20,'reported_status'=>'ONGOING'],
        ['sn'=>2,'name'=>'WRITING ONLINE - BUILDING AN AUDIENCE','cost_ngn'=>35000,'cost_frequency'=>'monthly','annual_upside_ngn'=>50000000,'maturity_months'=>15,'maturity_label'=>null,'desire'=>6,'certainty'=>3,'current_monthly_revenue_ngn'=>0,'weekly_grind_hours'=>10,'reported_status'=>'PAUSED'],
        ['sn'=>3,'name'=>'NDT','cost_ngn'=>2000000,'cost_frequency'=>'unspecified','annual_upside_ngn'=>10000000,'maturity_months'=>6,'maturity_label'=>null,'desire'=>10,'certainty'=>6,'current_monthly_revenue_ngn'=>0,'weekly_grind_hours'=>6,'reported_status'=>'NOT STARTED'],
        ['sn'=>4,'name'=>'NONAGON','cost_ngn'=>150000,'cost_frequency'=>'unspecified','annual_upside_ngn'=>5000000000,'maturity_months'=>24,'maturity_label'=>null,'desire'=>10,'certainty'=>5,'current_monthly_revenue_ngn'=>0,'weekly_grind_hours'=>10,'reported_status'=>'ONGOING'],
        ['sn'=>5,'name'=>'AQQUTE','cost_ngn'=>150000,'cost_frequency'=>'unspecified','annual_upside_ngn'=>50000000,'maturity_months'=>6,'maturity_label'=>null,'desire'=>10,'certainty'=>7,'current_monthly_revenue_ngn'=>350000,'weekly_grind_hours'=>25,'reported_status'=>'ONGOING'],
        ['sn'=>6,'name'=>'PHYNA','cost_ngn'=>1500000,'cost_frequency'=>'unspecified','annual_upside_ngn'=>5000000000,'maturity_months'=>36,'maturity_label'=>null,'desire'=>8,'certainty'=>1,'current_monthly_revenue_ngn'=>0,'weekly_grind_hours'=>5,'reported_status'=>'NOT STARTED'],
        ['sn'=>7,'name'=>'MEDCON','cost_ngn'=>0,'cost_frequency'=>'unspecified','annual_upside_ngn'=>10000000,'maturity_months'=>null,'maturity_label'=>'PAYING','desire'=>3,'certainty'=>8,'current_monthly_revenue_ngn'=>150000,'weekly_grind_hours'=>10,'reported_status'=>'ONGOING'],
        ['sn'=>8,'name'=>'TAGA','cost_ngn'=>30000,'cost_frequency'=>'unspecified','annual_upside_ngn'=>2000000,'maturity_months'=>null,'maturity_label'=>'PAYING','desire'=>3,'certainty'=>8,'current_monthly_revenue_ngn'=>100000,'weekly_grind_hours'=>8,'reported_status'=>'ONGOING'],
        ['sn'=>9,'name'=>'XING','cost_ngn'=>60000,'cost_frequency'=>'unspecified','annual_upside_ngn'=>200000000,'maturity_months'=>24,'maturity_label'=>null,'desire'=>5,'certainty'=>6,'current_monthly_revenue_ngn'=>0,'weekly_grind_hours'=>2,'reported_status'=>'ABOUT TO LAUNCH'],
        ['sn'=>10,'name'=>'FLOX','cost_ngn'=>10000,'cost_frequency'=>'unspecified','annual_upside_ngn'=>10000000,'maturity_months'=>24,'maturity_label'=>null,'desire'=>9,'certainty'=>9,'current_monthly_revenue_ngn'=>0,'weekly_grind_hours'=>2,'reported_status'=>'ONGOING'],
        ['sn'=>11,'name'=>'SAFER','description'=>'NDLEA, NAFDAC, food and drug security seal','cost_ngn'=>500000,'cost_frequency'=>'unspecified','annual_upside_ngn'=>20000000000,'maturity_months'=>3,'maturity_label'=>null,'desire'=>10,'certainty'=>1,'current_monthly_revenue_ngn'=>0,'weekly_grind_hours'=>10,'reported_status'=>'NOT STARTED'],
        ['sn'=>12,'name'=>'BARRUSH - LOGISTICS SECURITY','cost_ngn'=>0,'cost_frequency'=>'unspecified','annual_upside_ngn'=>5000000,'maturity_months'=>1,'maturity_label'=>null,'desire'=>8,'certainty'=>5,'current_monthly_revenue_ngn'=>0,'weekly_grind_hours'=>2,'reported_status'=>'NOT STARTED'],
        ['sn'=>13,'name'=>'SEND EUNICE TO CANADA','cost_ngn'=>10000000,'cost_frequency'=>'unspecified','annual_upside_ngn'=>20000000,'maturity_months'=>18,'maturity_label'=>null,'desire'=>10,'certainty'=>7,'current_monthly_revenue_ngn'=>0,'weekly_grind_hours'=>1,'reported_status'=>'URGENT'],
    ];
}

function os_portfolio_slug(string $name): string
{
    $value=mb_strtolower(trim($name),'UTF-8');$value=preg_replace('/\b(limited|ltd|inc|plc|llc)\b/u','',$value);$value=preg_replace('/[^a-z0-9]+/u',' ',(string)$value);return trim(preg_replace('/\s+/',' ',(string)$value));
}

function os_portfolio_source_id(string $name): string
{
    return 'portfolio-2026-10-29:'.str_replace(' ','-',os_portfolio_slug($name));
}

function os_portfolio_aliases(): array
{
    return [
        'ofissa'=>['ofissa','ofissa international','ofissa international limited'],
        'aqqute'=>['aqqute','aqqute labs','aqqute labs ltd'],
        'nonagon'=>['nonagon'],
        'medcon'=>['medcon','medcon educational services'],
        'xing'=>['xing','xing events'],
        'flox'=>['flox'],
        'barrush logistics security'=>['barrush security logistics','barrush logistics security'],
        'writing online building an audience'=>['writing online','building an audience','writing online building an audience'],
    ];
}

function os_portfolio_validate(array $rows): array
{
    $errors=[];$ids=[];foreach($rows as $i=>$row){$label='Row '.($i+1);foreach(['sn','name','cost_ngn','cost_frequency','annual_upside_ngn','desire','certainty','current_monthly_revenue_ngn','weekly_grind_hours','reported_status'] as $field)if(!array_key_exists($field,$row))$errors[]="{$label}: missing {$field}.";if(!in_array($row['cost_frequency']??'', ['monthly','unspecified'],true))$errors[]="{$label}: invalid cost frequency.";foreach(['desire','certainty'] as $field)if(($row[$field]??0)<1||($row[$field]??0)>10)$errors[]="{$label}: {$field} must be 1–10.";$id=os_portfolio_source_id((string)($row['name']??''));if(isset($ids[$id]))$errors[]="{$label}: duplicate source identifier.";$ids[$id]=true;}
    $revenue=array_sum(array_column($rows,'current_monthly_revenue_ngn'));$grind=array_sum(array_column($rows,'weekly_grind_hours'));$paying=count(array_filter($rows,fn($r)=>(int)$r['current_monthly_revenue_ngn']>0));if(count($rows)!==13)$errors[]='Expected 13 source projects.';if($revenue!==850000)$errors[]='Expected monthly revenue snapshot total of NGN 850,000.';if($grind!==111)$errors[]='Expected weekly grind total of 111 hours.';if($paying!==4)$errors[]='Expected four projects with nonzero monthly revenue.';return $errors;
}

function os_portfolio_status(array $row): string
{
    return match($row['reported_status']){'ONGOING','ABOUT TO LAUNCH'=>'active','PAUSED'=>'paused',default=>'planned'};
}

function os_portfolio_match(array $row,array $projects,array $importMap=[]): array
{
    $sourceId=os_portfolio_source_id($row['name']);if(isset($importMap[$sourceId]))return ['kind'=>'source','project'=>$importMap[$sourceId],'candidates'=>[]];$target=os_portfolio_slug($row['name']);$aliases=os_portfolio_aliases();$accepted=$aliases[$target]??[$target];$accepted=array_unique(array_map('os_portfolio_slug',$accepted));$matches=array_values(array_filter($projects,fn($project)=>in_array(os_portfolio_slug((string)$project['name']),$accepted,true)));
    if(count($matches)===1)return ['kind'=>'name','project'=>$matches[0],'candidates'=>[]];if(count($matches)>1)return ['kind'=>'ambiguous','project'=>null,'candidates'=>$matches];return ['kind'=>'new','project'=>null,'candidates'=>[]];
}

function os_portfolio_ensure_schema(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS os_project_portfolio_evaluations (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,project_id BIGINT UNSIGNED NOT NULL,source_identifier VARCHAR(190) NOT NULL,source_snapshot_date DATE NOT NULL,annual_upside_minor BIGINT UNSIGNED NOT NULL,desire_rating TINYINT UNSIGNED NOT NULL,certainty_rating TINYINT UNSIGNED NOT NULL,certainty_percent TINYINT UNSIGNED NOT NULL,maturity_months SMALLINT UNSIGNED NULL,maturity_label VARCHAR(40) NULL,reported_cost_minor BIGINT UNSIGNED NOT NULL,cost_frequency ENUM('monthly','unspecified') NOT NULL,reported_monthly_revenue_minor BIGINT UNSIGNED NOT NULL,weekly_grind_hours SMALLINT UNSIGNED NOT NULL,reported_status VARCHAR(40) NOT NULL,source_description TEXT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,UNIQUE KEY uq_os_portfolio_source(user_id,source_identifier),UNIQUE KEY uq_os_portfolio_project(project_id),CONSTRAINT fk_os_portfolio_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_os_portfolio_project FOREIGN KEY(project_id) REFERENCES os_projects(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS os_portfolio_import_runs (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,source_key VARCHAR(100) NOT NULL,mode ENUM('dry_run','apply') NOT NULL,status ENUM('started','completed','failed') NOT NULL,report_json JSON NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,completed_at DATETIME NULL,INDEX idx_os_portfolio_run(user_id,created_at),CONSTRAINT fk_os_portfolio_run_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function os_portfolio_plan(PDO $pdo,int $userId,array $rows): array
{
    $q=$pdo->prepare('SELECT * FROM os_projects WHERE user_id=? ORDER BY id');$q->execute([$userId]);$projects=$q->fetchAll();$q=$pdo->prepare('SELECT e.source_identifier,p.* FROM os_project_portfolio_evaluations e JOIN os_projects p ON p.id=e.project_id WHERE e.user_id=?');$q->execute([$userId]);$map=[];foreach($q->fetchAll() as $item)$map[$item['source_identifier']]=$item;$plan=[];foreach($rows as $row){$match=os_portfolio_match($row,$projects,$map);$plan[]=['source'=>$row,'source_identifier'=>os_portfolio_source_id($row['name']),'action'=>$match['kind']==='new'?'create':($match['kind']==='ambiguous'?'skip':'update'),'project'=>$match['project'],'candidates'=>$match['candidates']];}return $plan;
}

function os_portfolio_apply(PDO $pdo,int $userId,array $plan): array
{
    $report=[];$pdo->beginTransaction();try{foreach($plan as $item){$row=$item['source'];if($item['action']==='skip'){$report[]=['name'=>$row['name'],'action'=>'skipped','reason'=>'ambiguous','candidates'=>array_column($item['candidates'],'name')];continue;}$project=$item['project'];if($item['action']==='create'){$q=$pdo->prepare('INSERT INTO os_projects(user_id,name,description,project_type,priority_rank,color,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,NOW(),NOW())');$q->execute([$userId,$row['name'],$row['description']??null,'fixed',$row['reported_status']==='URGENT'?1:50,'#7dd3fc',os_portfolio_status($row)]);$projectId=(int)$pdo->lastInsertId();$finalStatus=os_portfolio_status($row);$action='created';}else{$projectId=(int)$project['id'];$finalStatus=(string)$project['status'];$action='updated';}
        $q=$pdo->prepare("INSERT INTO os_project_portfolio_evaluations(user_id,project_id,source_identifier,source_snapshot_date,annual_upside_minor,desire_rating,certainty_rating,certainty_percent,maturity_months,maturity_label,reported_cost_minor,cost_frequency,reported_monthly_revenue_minor,weekly_grind_hours,reported_status,source_description) VALUES (?,?,?,'2026-10-29',?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE project_id=VALUES(project_id),annual_upside_minor=VALUES(annual_upside_minor),desire_rating=VALUES(desire_rating),certainty_rating=VALUES(certainty_rating),certainty_percent=VALUES(certainty_percent),maturity_months=VALUES(maturity_months),maturity_label=VALUES(maturity_label),reported_cost_minor=VALUES(reported_cost_minor),cost_frequency=VALUES(cost_frequency),reported_monthly_revenue_minor=VALUES(reported_monthly_revenue_minor),weekly_grind_hours=VALUES(weekly_grind_hours),reported_status=VALUES(reported_status),source_description=VALUES(source_description),updated_at=NOW()");$q->execute([$userId,$projectId,$item['source_identifier'],$row['annual_upside_ngn']*100,$row['desire'],$row['certainty'],$row['certainty']*10,$row['maturity_months'],$row['maturity_label'],$row['cost_ngn']*100,$row['cost_frequency'],$row['current_monthly_revenue_ngn']*100,$row['weekly_grind_hours'],$row['reported_status'],$row['description']??null]);os_audit($pdo,$userId,'project_portfolio_evaluation',$projectId,'reconcile',null,['source_identifier'=>$item['source_identifier'],'reported_status'=>$row['reported_status']]);$report[]=['name'=>$row['name'],'action'=>$action,'project_id'=>$projectId,'final_status'=>$finalStatus,'annual_upside_ngn'=>$row['annual_upside_ngn'],'desire'=>$row['desire'],'certainty'=>$row['certainty'],'maturity_months'=>$row['maturity_months'],'maturity_label'=>$row['maturity_label'],'reported_cost_ngn'=>$row['cost_ngn'],'cost_frequency'=>$row['cost_frequency'],'current_monthly_revenue_ngn'=>$row['current_monthly_revenue_ngn'],'weekly_grind_hours'=>$row['weekly_grind_hours'],'reported_status'=>$row['reported_status']];}
        $pdo->commit();return $report;}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
