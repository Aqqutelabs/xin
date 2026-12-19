<?php
declare(strict_types=1);

function os_finance_ensure_schema(PDO $pdo): void
{
    static $ready = [];
    $key = spl_object_id($pdo);
    if (isset($ready[$key])) return;
    $queries = [
        "CREATE TABLE IF NOT EXISTS os_financial_spaces (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,name VARCHAR(120) NOT NULL,space_type ENUM('personal','business','other') NOT NULL DEFAULT 'other',base_currency CHAR(3) NOT NULL DEFAULT 'NGN',status ENUM('active','archived') NOT NULL DEFAULT 'active',created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,UNIQUE KEY uq_os_fin_space(user_id,name),INDEX idx_os_fin_space_user(user_id,status),CONSTRAINT fk_os_fin_space_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_financial_accounts (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,financial_space_id BIGINT UNSIGNED NOT NULL,name VARCHAR(120) NOT NULL,account_type ENUM('bank','cash','wallet','other') NOT NULL,currency CHAR(3) NOT NULL DEFAULT 'NGN',opening_balance_minor BIGINT NOT NULL DEFAULT 0,opening_balance_date DATE NOT NULL,status ENUM('active','archived') NOT NULL DEFAULT 'active',created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,UNIQUE KEY uq_os_fin_account(financial_space_id,name),INDEX idx_os_fin_account_user(user_id,status),CONSTRAINT fk_os_fin_account_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_os_fin_account_space FOREIGN KEY(financial_space_id) REFERENCES os_financial_spaces(id) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_transaction_categories (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,name VARCHAR(100) NOT NULL,kind ENUM('expense','revenue','both') NOT NULL DEFAULT 'expense',status ENUM('active','archived') NOT NULL DEFAULT 'active',created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uq_os_fin_category(user_id,name),CONSTRAINT fk_os_fin_category_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_debts (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,financial_space_id BIGINT UNSIGNED NOT NULL,creditor_name VARCHAR(160) NOT NULL,description TEXT NULL,currency CHAR(3) NOT NULL,original_principal_minor BIGINT UNSIGNED NOT NULL,opening_outstanding_principal_minor BIGINT UNSIGNED NOT NULL,opening_accrued_interest_minor BIGINT UNSIGNED NOT NULL DEFAULT 0,interest_rate DECIMAL(9,4) NULL,interest_method ENUM('none','fixed','reducing_balance','irregular') NOT NULL DEFAULT 'none',minimum_payment_minor BIGINT UNSIGNED NULL,repayment_frequency VARCHAR(40) NULL,next_payment_date DATE NULL,final_due_date DATE NULL,priority TINYINT UNSIGNED NOT NULL DEFAULT 3,project_id BIGINT UNSIGNED NULL,status ENUM('current','overdue','settled','disputed','archived') NOT NULL DEFAULT 'current',created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX idx_os_debt_due(user_id,status,next_payment_date),CONSTRAINT fk_os_debt_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_os_debt_space FOREIGN KEY(financial_space_id) REFERENCES os_financial_spaces(id) ON DELETE RESTRICT,CONSTRAINT fk_os_debt_project FOREIGN KEY(project_id) REFERENCES os_projects(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_debt_payments (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,debt_id BIGINT UNSIGNED NOT NULL,financial_transaction_id BIGINT UNSIGNED NOT NULL,principal_minor BIGINT UNSIGNED NOT NULL DEFAULT 0,interest_minor BIGINT UNSIGNED NOT NULL DEFAULT 0,fees_minor BIGINT UNSIGNED NOT NULL DEFAULT 0,paid_at DATETIME NOT NULL,reversed_at DATETIME NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX idx_os_debt_payment(debt_id,paid_at),CONSTRAINT fk_os_dp_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_os_dp_debt FOREIGN KEY(debt_id) REFERENCES os_debts(id) ON DELETE RESTRICT,CONSTRAINT fk_os_dp_transaction FOREIGN KEY(financial_transaction_id) REFERENCES os_financial_transactions(id) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_expected_inflows (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,financial_space_id BIGINT UNSIGNED NOT NULL,project_id BIGINT UNSIGNED NULL,payer VARCHAR(160) NOT NULL,amount_minor BIGINT UNSIGNED NOT NULL,received_minor BIGINT UNSIGNED NOT NULL DEFAULT 0,currency CHAR(3) NOT NULL,expected_date DATE NULL,probability DECIMAL(5,2) NOT NULL DEFAULT 50,status ENUM('forecast','contracted','partially_received','received','overdue','cancelled') NOT NULL DEFAULT 'forecast',description TEXT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX idx_os_inflow_due(user_id,status,expected_date),CONSTRAINT fk_os_inflow_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_os_inflow_space FOREIGN KEY(financial_space_id) REFERENCES os_financial_spaces(id) ON DELETE RESTRICT,CONSTRAINT fk_os_inflow_project FOREIGN KEY(project_id) REFERENCES os_projects(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_financial_commitments (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,financial_space_id BIGINT UNSIGNED NOT NULL,project_id BIGINT UNSIGNED NULL,title VARCHAR(180) NOT NULL,amount_minor BIGINT UNSIGNED NOT NULL,currency CHAR(3) NOT NULL,due_date DATE NULL,status ENUM('planned','approved','due','paid','cancelled') NOT NULL DEFAULT 'planned',notes TEXT NULL,financial_transaction_id BIGINT UNSIGNED NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX idx_os_commit_due(user_id,status,due_date),CONSTRAINT fk_os_commit_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_os_commit_space FOREIGN KEY(financial_space_id) REFERENCES os_financial_spaces(id) ON DELETE RESTRICT,CONSTRAINT fk_os_commit_project FOREIGN KEY(project_id) REFERENCES os_projects(id) ON DELETE SET NULL,CONSTRAINT fk_os_commit_transaction FOREIGN KEY(financial_transaction_id) REFERENCES os_financial_transactions(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_financial_checkins (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,review_date DATE NOT NULL,status ENUM('pending','snoozed','reviewed','no_transactions') NOT NULL DEFAULT 'pending',remind_at DATETIME NULL,delivered_at DATETIME NULL,completed_at DATETIME NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,UNIQUE KEY uq_os_fin_checkin(user_id,review_date),INDEX idx_os_fin_checkin_due(user_id,status,remind_at),CONSTRAINT fk_os_fin_checkin_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];
    foreach ($queries as $query) $pdo->exec($query);
    foreach (["recurrence_frequency VARCHAR(20) NOT NULL DEFAULT 'none'","recurrence_interval SMALLINT UNSIGNED NOT NULL DEFAULT 1","recurrence_unit VARCHAR(10) NULL","recurrence_ends_on DATE NULL","recurrence_status VARCHAR(12) NOT NULL DEFAULT 'active'","recurrence_template_id BIGINT UNSIGNED NULL","occurrence_date DATE NULL","is_recurrence_template TINYINT(1) NOT NULL DEFAULT 0"] as $column) $pdo->exec("ALTER TABLE os_expected_inflows ADD COLUMN IF NOT EXISTS {$column}");
    try{$pdo->exec('ALTER TABLE os_expected_inflows ADD UNIQUE KEY uq_os_inflow_occurrence(recurrence_template_id,occurrence_date)');}catch(PDOException $e){if(!str_contains($e->getMessage(),'Duplicate key name'))throw $e;}
    foreach (["financial_space_id BIGINT UNSIGNED NULL","account_id BIGINT UNSIGNED NULL","category_id BIGINT UNSIGNED NULL","type ENUM('expense','revenue','transfer','loan_drawdown','principal_repayment','interest_expense','refund','adjustment') NULL","reference VARCHAR(180) NULL","related_debt_id BIGINT UNSIGNED NULL","attachment_reference VARCHAR(500) NULL","source VARCHAR(40) NOT NULL DEFAULT 'manual'","idempotency_key VARCHAR(180) NULL","transfer_group_id CHAR(36) NULL","expected_inflow_id BIGINT UNSIGNED NULL","reversal_of_id BIGINT UNSIGNED NULL","voided_at DATETIME NULL","updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"] as $column) $pdo->exec("ALTER TABLE os_financial_transactions ADD COLUMN IF NOT EXISTS {$column}");
    foreach (["uq_os_fin_idempotency(user_id,idempotency_key)","idx_os_fin_ledger(user_id,financial_space_id,status,occurred_at)","idx_os_fin_account(account_id,status,occurred_at)"] as $index) { try { $pdo->exec('ALTER TABLE os_financial_transactions ADD '.(str_starts_with($index,'uq_')?'UNIQUE KEY ':'KEY ').$index); } catch (PDOException $e) { if (!str_contains($e->getMessage(),'Duplicate key name')) throw $e; } }
    $scheduledJobs=$pdo->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='scheduled_jobs'")->fetchColumn();
    if($scheduledJobs)$pdo->exec("INSERT INTO scheduled_jobs(name,queue_name,job_type,payload,interval_seconds,max_attempts,enabled,next_run_at,created_at,updated_at) VALUES ('finance-daily-checkins','default','finance_daily_checkins','{}',900,5,1,NOW(),NOW(),NOW()) ON DUPLICATE KEY UPDATE job_type=VALUES(job_type),queue_name=VALUES(queue_name),interval_seconds=VALUES(interval_seconds)");
    if($scheduledJobs)$pdo->exec("INSERT INTO scheduled_jobs(name,queue_name,job_type,payload,interval_seconds,max_attempts,enabled,next_run_at,created_at,updated_at) VALUES ('finance-recurring-inflows','default','finance_recurring_inflows','{}',21600,5,1,NOW(),NOW(),NOW()) ON DUPLICATE KEY UPDATE job_type=VALUES(job_type),queue_name=VALUES(queue_name),interval_seconds=VALUES(interval_seconds),enabled=1");
    $ready[$key] = true;
}

function os_finance_seed(PDO $pdo, int $userId): void
{
    $q=$pdo->prepare("INSERT IGNORE INTO os_financial_spaces(user_id,name,space_type,base_currency) VALUES (?,'Personal','personal','NGN'),(?,'Aqqute','business','NGN')");$q->execute([$userId,$userId]);
    $categories=['Food','Transport','Housing','Utilities','Software','Equipment','Marketing','Salaries','Education','Healthcare','Subscriptions','Professional Services','Other'];
    $q=$pdo->prepare("INSERT IGNORE INTO os_transaction_categories(user_id,name,kind) VALUES (?,?,'expense')");foreach($categories as $name)$q->execute([$userId,$name]);
    $q=$pdo->prepare("INSERT IGNORE INTO os_transaction_categories(user_id,name,kind) VALUES (?,?,'revenue')");foreach(['Sales','Services','Salary','Investment income','Refund received'] as $name)$q->execute([$userId,$name]);
}

function os_money_minor(mixed $value): int
{
    $minor=os_parse_money_minor($value,false);if($minor<=0)throw new InvalidArgumentException('Amount must be greater than zero.');return $minor;
}

function os_signed_money_minor(mixed $value): int
{
    return os_parse_money_minor($value,true);
}

function os_finance_currency(mixed $value,string $fallback): string
{
    if($value!==null&&!is_string($value))throw new InvalidArgumentException('Use a three-letter currency code.');
    $currency=strtoupper(trim((string)($value??$fallback)));
    if(!preg_match('/^[A-Z]{3}$/',$currency))throw new InvalidArgumentException('Use a three-letter currency code.');
    return $currency;
}

function os_finance_date(mixed $value,bool $required=false): ?string
{
    if(!is_string($value))throw new InvalidArgumentException('Choose a valid date.');
    $raw=trim((string)$value);
    if($raw===''){if($required)throw new InvalidArgumentException('Choose a valid date.');return null;}
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$raw);
    $errors=DateTimeImmutable::getLastErrors();
    if(!$date||$date->format('Y-m-d')!==$raw||($errors!==false&&($errors['warning_count']||$errors['error_count'])))throw new InvalidArgumentException('Choose a valid date.');
    return $raw;
}

function os_finance_datetime(mixed $value): DateTimeImmutable
{
    if(!is_string($value))throw new InvalidArgumentException('Choose a valid date and time.');
    $raw=trim((string)$value);
    if($raw==='')return new DateTimeImmutable('now',new DateTimeZone('Africa/Lagos'));
    $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw,new DateTimeZone('Africa/Lagos'));
    $errors=DateTimeImmutable::getLastErrors();
    if(!$date||$date->format('Y-m-d\TH:i')!==$raw||($errors!==false&&($errors['warning_count']||$errors['error_count'])))throw new InvalidArgumentException('Choose a valid date and time.');
    return $date;
}

function os_parse_money_minor(mixed $value,bool $signed): int
{
    if(!is_string($value)&&!is_int($value)&&!is_float($value))throw new InvalidArgumentException('Enter an amount with no more than two decimal places.');
    $raw=trim((string)$value);$pattern=$signed?'/^-?\d+(?:\.\d{1,2})?$/':'/^\d+(?:\.\d{1,2})?$/';if(!preg_match($pattern,$raw))throw new InvalidArgumentException('Enter an amount with no more than two decimal places.');
    $negative=str_starts_with($raw,'-');if($negative)$raw=substr($raw,1);[$whole,$decimal]=array_pad(explode('.',$raw,2),2,'');$whole=ltrim($whole,'0')?:'0';$maxWhole=(string)intdiv(PHP_INT_MAX-99,100);
    if(strlen($whole)>strlen($maxWhole)||(strlen($whole)===strlen($maxWhole)&&strcmp($whole,$maxWhole)>0))throw new InvalidArgumentException('Amount is too large.');
    $minor=((int)$whole*100)+(int)str_pad($decimal,2,'0');return $negative?-$minor:$minor;
}

function os_risk_adjusted_minor(int $outstandingMinor, float $probability): int
{
    $basisPoints=(int)round(max(0,min(100,$probability))*100);$amount=max(0,$outstandingMinor);
    $whole=intdiv($amount,10000)*$basisPoints;$fraction=(int)round(($amount%10000)*$basisPoints/10000);
    return $whole+$fraction;
}

function os_finance_owned(PDO $pdo,string $table,int $id,int $userId): array|false
{
    $allowed=['os_financial_spaces','os_financial_accounts','os_transaction_categories','os_debts','os_expected_inflows','os_financial_commitments'];if(!in_array($table,$allowed,true))return false;
    $q=$pdo->prepare("SELECT * FROM {$table} WHERE id=? AND user_id=? LIMIT 1");$q->execute([$id,$userId]);return $q->fetch();
}

function os_finance_project_id(PDO $pdo,int $userId,mixed $value): ?int
{
    if($value===null||$value===''||$value==='0'||$value===0)return null;
    $projectId=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if($projectId===false)throw new InvalidArgumentException('Choose an active project you own.');
    $q=$pdo->prepare("SELECT 1 FROM os_projects WHERE id=? AND user_id=? AND status NOT IN ('cancelled','archived')");$q->execute([$projectId,$userId]);if(!$q->fetchColumn())throw new InvalidArgumentException('Choose an active project you own.');return $projectId;
}

function os_finance_record(PDO $pdo,int $userId,array $data): int
{
    $type=(string)($data['type']??'');if(!in_array($type,['expense','revenue','loan_drawdown','principal_repayment','interest_expense','refund','adjustment'],true))throw new InvalidArgumentException('Choose a valid transaction type.');
    $account=os_finance_owned($pdo,'os_financial_accounts',(int)($data['account_id']??0),$userId);if(!$account||$account['status']!=='active')throw new InvalidArgumentException('Choose an active account.');
    $amount=os_money_minor($data['amount']??'');$description=mb_substr(trim((string)($data['description']??'')),0,255);if($description==='')$description=ucwords(str_replace('_',' ',$type));
    $categoryId=(int)($data['category_id']??0)?:null;
    if($categoryId){$category=os_finance_owned($pdo,'os_transaction_categories',$categoryId,$userId);$requiredKind=$type==='revenue'?'revenue':'expense';if(!$category||$category['status']!=='active'||!in_array($category['kind'],[$requiredKind,'both'],true))throw new InvalidArgumentException('Choose an active category for this transaction type.');}
    $projectId=os_finance_project_id($pdo,$userId,$data['project_id']??null);$taskId=(int)($data['task_id']??0)?:null;
    if($taskId){$q=$pdo->prepare('SELECT project_id FROM os_tasks WHERE id=? AND user_id=?');$q->execute([$taskId,$userId]);$taskProject=(int)$q->fetchColumn();if(!$taskProject)throw new InvalidArgumentException('Task not found.');if($projectId&&$projectId!==$taskProject)throw new InvalidArgumentException('The selected task does not belong to that project.');$projectId=$taskProject;}
    $debtId=(int)($data['related_debt_id']??0)?:null;
    if($debtId){$debt=os_finance_owned($pdo,'os_debts',$debtId,$userId);if(!$debt||(int)$debt['financial_space_id']!==(int)$account['financial_space_id']||$debt['currency']!==$account['currency'])throw new InvalidArgumentException('Choose a debt in this account’s financial space and currency.');}
    $inflowId=(int)($data['expected_inflow_id']??0)?:null;
    if($inflowId){$inflow=os_finance_owned($pdo,'os_expected_inflows',$inflowId,$userId);if(!$inflow||$type!=='revenue'||(int)$inflow['financial_space_id']!==(int)$account['financial_space_id']||$inflow['currency']!==$account['currency']||in_array($inflow['status'],['received','cancelled'],true))throw new InvalidArgumentException('Choose an open expected inflow in this account’s financial space and currency.');}
    $key=mb_substr(trim((string)($data['idempotency_key']??'')),0,180)?:os_uuid();$date=os_finance_datetime($data['occurred_at']??'');
    $direction=in_array($type,['revenue','loan_drawdown','refund'],true)?'income':'expense';
    $q=$pdo->prepare('SELECT id,type,account_id,amount_minor,project_id,task_id,category_id,related_debt_id,expected_inflow_id,currency FROM os_financial_transactions WHERE user_id=? AND idempotency_key=?');$q->execute([$userId,$key]);$existing=$q->fetch();
    if($existing){$same=(string)$existing['type']===$type&&(int)$existing['account_id']===(int)$account['id']&&(int)$existing['amount_minor']===$amount&&(int)$existing['project_id']===(int)($projectId??0)&&(int)$existing['task_id']===(int)($taskId??0)&&(int)$existing['category_id']===(int)($categoryId??0)&&(int)$existing['related_debt_id']===(int)($debtId??0)&&(int)$existing['expected_inflow_id']===(int)($inflowId??0)&&(string)$existing['currency']===(string)$account['currency'];if(!$same)throw new InvalidArgumentException('This idempotency key was already used for a different transaction.');return (int)$existing['id'];}
    $q=$pdo->prepare("INSERT INTO os_financial_transactions(user_id,project_id,task_id,direction,status,amount_minor,currency,description,occurred_at,external_transaction_id,financial_space_id,account_id,category_id,type,reference,related_debt_id,attachment_reference,source,idempotency_key,expected_inflow_id,created_at,updated_at) VALUES (?,?,?,?,'posted',?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())");
    $q->execute([$userId,$projectId,$taskId,$direction,$amount,$account['currency'],$description,$date->format('Y-m-d H:i:s'),null,(int)$account['financial_space_id'],(int)$account['id'],$categoryId,$type,mb_substr(trim((string)($data['reference']??'')),0,180)?:null,$debtId,mb_substr(trim((string)($data['attachment_reference']??'')),0,500)?:null,mb_substr(trim((string)($data['source']??'manual')),0,40),$key,$inflowId]);
    $id=(int)$pdo->lastInsertId();os_audit($pdo,$userId,'financial_transaction',$id,'post',null,['type'=>$type,'amount_minor'=>$amount,'currency'=>$account['currency'],'account_id'=>(int)$account['id'],'project_id'=>$projectId,'task_id'=>$taskId]);return $id;
}

function os_finance_transfer(PDO $pdo,int $userId,array $data): array
{
    $from=os_finance_owned($pdo,'os_financial_accounts',(int)($data['from_account_id']??0),$userId);$to=os_finance_owned($pdo,'os_financial_accounts',(int)($data['to_account_id']??0),$userId);
    if(!$from||!$to||$from['status']!=='active'||$to['status']!=='active'||(int)$from['id']===(int)$to['id'])throw new InvalidArgumentException('Choose two different active accounts you own.');if($from['currency']!==$to['currency'])throw new InvalidArgumentException('Cross-currency transfers require an explicit FX workflow and are not available yet.');
    $amount=os_money_minor($data['amount']??'');$group=os_uuid();$key=mb_substr(trim((string)($data['idempotency_key']??'')),0,160)?:os_uuid();$date=os_finance_datetime($data['occurred_at']??'');$description=mb_substr(trim((string)($data['description']??'Transfer')),0,255)?:'Transfer';
    $q=$pdo->prepare('SELECT id,direction,account_id,amount_minor,currency,transfer_group_id FROM os_financial_transactions WHERE user_id=? AND idempotency_key IN (?,?) ORDER BY id');$q->execute([$userId,$key.':out',$key.':in']);$existing=$q->fetchAll();
    if(count($existing)===2){$out=$existing[0];$in=$existing[1];$same=$out['direction']==='expense'&&$in['direction']==='income'&&(int)$out['account_id']===(int)$from['id']&&(int)$in['account_id']===(int)$to['id']&&(int)$out['amount_minor']===$amount&&(int)$in['amount_minor']===$amount&&$out['currency']===$from['currency']&&$in['currency']===$to['currency']&&$out['transfer_group_id']===$in['transfer_group_id'];if(!$same)throw new InvalidArgumentException('This idempotency key was already used for a different transfer.');return [(int)$out['id'],(int)$in['id']];}
    if($existing)throw new RuntimeException('A previous transfer is incomplete. Review the ledger before retrying.');
    $q=$pdo->prepare("INSERT INTO os_financial_transactions(user_id,direction,status,amount_minor,currency,description,occurred_at,financial_space_id,account_id,type,source,idempotency_key,transfer_group_id,created_at,updated_at) VALUES (?,?,'posted',?,?,?,?,?,?,'transfer','manual',?,?,NOW(),NOW())");$q->execute([$userId,'expense',$amount,$from['currency'],$description,$date->format('Y-m-d H:i:s'),$from['financial_space_id'],$from['id'],$key.':out',$group]);$out=(int)$pdo->lastInsertId();$q->execute([$userId,'income',$amount,$to['currency'],$description,$date->format('Y-m-d H:i:s'),$to['financial_space_id'],$to['id'],$key.':in',$group]);$in=(int)$pdo->lastInsertId();os_audit($pdo,$userId,'financial_transfer',$group,'post',null,['out_id'=>$out,'in_id'=>$in,'amount_minor'=>$amount]);return [$out,$in];
}

function os_finance_sync_inflow(PDO $pdo,int $userId,int $inflowId): void
{
    $q=$pdo->prepare('SELECT * FROM os_expected_inflows WHERE id=? AND user_id=? FOR UPDATE');$q->execute([$inflowId,$userId]);$inflow=$q->fetch();if(!$inflow)throw new InvalidArgumentException('Expected inflow not found.');
    $q=$pdo->prepare("SELECT COALESCE(SUM(amount_minor),0) FROM os_financial_transactions WHERE user_id=? AND expected_inflow_id=? AND type='revenue' AND status='posted' AND voided_at IS NULL");$q->execute([$userId,$inflowId]);$received=min((int)$inflow['amount_minor'],(int)$q->fetchColumn());
    $status=$received>=(int)$inflow['amount_minor']?'received':($received>0?'partially_received':(in_array($inflow['status'],['contracted','overdue'],true)?$inflow['status']:'forecast'));
    $pdo->prepare('UPDATE os_expected_inflows SET received_minor=?,status=?,updated_at=NOW() WHERE id=? AND user_id=?')->execute([$received,$status,$inflowId,$userId]);
}

function os_finance_generate_inflows(PDO $pdo,int $userId,int $days=90): int
{
    $q=$pdo->prepare("SELECT * FROM os_expected_inflows WHERE user_id=? AND is_recurrence_template=1 AND recurrence_status='active' AND recurrence_frequency<>'none'");$q->execute([$userId]);$created=0;$today=new DateTimeImmutable('today',new DateTimeZone('Africa/Lagos'));$horizon=$today->modify('+'.max(1,$days).' days');
    foreach($q->fetchAll() as $template){$start=new DateTimeImmutable((string)($template['expected_date']?:$template['occurrence_date']?:$today->format('Y-m-d')));$cursor=$start;$anchorDay=(int)$start->format('j');$interval=max(1,(int)$template['recurrence_interval']);$frequency=(string)$template['recurrence_frequency'];$unit=(string)($template['recurrence_unit']?:match($frequency){'weekly'=>'week','monthly'=>'month',default=>'day'});$end=!empty($template['recurrence_ends_on'])?new DateTimeImmutable($template['recurrence_ends_on']):null;$guard=0;
        while($cursor<=$horizon&&(!$end||$cursor<=$end)&&$guard++<1000){if($cursor>=$today->modify('-90 days')){$insert=$pdo->prepare("INSERT IGNORE INTO os_expected_inflows(user_id,financial_space_id,project_id,payer,amount_minor,currency,expected_date,probability,status,description,recurrence_frequency,recurrence_interval,recurrence_unit,recurrence_ends_on,recurrence_status,recurrence_template_id,occurrence_date,is_recurrence_template) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0)");$insert->execute([$userId,$template['financial_space_id'],$template['project_id'],$template['payer'],$template['amount_minor'],$template['currency'],$cursor->format('Y-m-d'),$template['probability'],$template['status']==='contracted'?'contracted':'forecast',$template['description'],$frequency,$interval,$unit,$template['recurrence_ends_on'],'active',$template['id'],$cursor->format('Y-m-d')]);$created+=$insert->rowCount();}
            if($unit==='month'){$month=$cursor->modify('first day of +'.$interval.' months');$cursor=$month->setDate((int)$month->format('Y'),(int)$month->format('n'),min($anchorDay,(int)$month->format('t')));}else $cursor=$unit==='week'?$cursor->modify('+'.$interval.' weeks'):$cursor->modify('+'.$interval.' days');}
    }
    return $created;
}

function os_finance_confirm_inflow(PDO $pdo,int $userId,array $data): int
{
    $inflowId=(int)($data['inflow_id']??0);$inflow=os_finance_owned($pdo,'os_expected_inflows',$inflowId,$userId);if(!$inflow||!empty($inflow['is_recurrence_template'])||in_array($inflow['status'],['cancelled'],true))throw new InvalidArgumentException('Expected inflow not found.');
    $payload=['type'=>'revenue','account_id'=>$data['account_id']??0,'amount'=>$data['amount']??'','occurred_at'=>$data['occurred_at']??'','description'=>$data['description']??('Payment from '.$inflow['payer']),'project_id'=>$inflow['project_id'],'expected_inflow_id'=>$inflowId,'category_id'=>$data['category_id']??null,'reference'=>$data['reference']??null,'idempotency_key'=>$data['idempotency_key']??null,'source'=>'inflow_confirmation'];
    $id=os_finance_record($pdo,$userId,$payload);os_finance_sync_inflow($pdo,$userId,$inflowId);return $id;
}

function os_finance_checkin_target(DateTimeImmutable $now): ?string
{
    $hour=(int)$now->format('G');
    if($hour>=21)return $now->format('Y-m-d');
    if($hour<6)return $now->modify('-1 day')->format('Y-m-d');
    return null;
}

function os_finance_checkin(PDO $pdo,int $userId,DateTimeImmutable $now): array
{
    if(!function_exists('xinng_ensure_communication_tables'))throw new RuntimeException('Flox notification service is unavailable.');
    xinng_ensure_communication_tables($pdo);
    $today=$now->format('Y-m-d');$target=os_finance_checkin_target($now);
    $pdo->beginTransaction();
    try{
        $q=$pdo->prepare("SELECT review_date FROM os_financial_checkins WHERE user_id=? AND review_date<? AND status IN ('pending','snoozed') ORDER BY review_date LIMIT 1 FOR UPDATE");$q->execute([$userId,$today]);$missed=$q->fetchColumn();
        if($missed!==false)$target=(string)$missed;
        elseif($target===null&&(int)$now->format('G')>=6){$yesterday=$now->modify('-1 day')->format('Y-m-d');$q=$pdo->prepare('SELECT status FROM os_financial_checkins WHERE user_id=? AND review_date=? FOR UPDATE');$q->execute([$userId,$yesterday]);if($q->fetchColumn()===false)$target=$yesterday;}
        if($target===null){$pdo->commit();return ['review_date'=>$today,'status'=>'not_due'];}
        $pdo->prepare("INSERT IGNORE INTO os_financial_checkins(user_id,review_date,status) VALUES (?,?,'pending')")->execute([$userId,$target]);
        $q=$pdo->prepare('SELECT * FROM os_financial_checkins WHERE user_id=? AND review_date=? FOR UPDATE');$q->execute([$userId,$target]);$checkin=$q->fetch();
        $isDue=$checkin&&in_array($checkin['status'],['pending','snoozed'],true)&&(
            ($checkin['status']==='snoozed'&&$checkin['remind_at']!==null&&$checkin['remind_at']<=$now->format('Y-m-d H:i:s'))
            ||($target<$today&&(int)$now->format('G')>=6)
            ||($target===$today&&(int)$now->format('G')>=21)
        );
        $deliveredAt=(string)($checkin['delivered_at']??'');
        if($isDue&&($deliveredAt===''||substr($deliveredAt,0,10)<$today)){
            if(!function_exists('xinng_create_notification'))throw new RuntimeException('Flox notification service is unavailable.');
            $base=function_exists('os_base_path')?rtrim(os_base_path(),'/'):'';
            xinng_create_notification($pdo,$userId,'finance','Daily financial check-in','Have you recorded your income and expenses for '.$target.'?',$base.'/os/#finance');
            $pdo->prepare('UPDATE os_financial_checkins SET delivered_at=?,updated_at=NOW() WHERE user_id=? AND review_date=?')->execute([$now->format('Y-m-d H:i:s'),$userId,$target]);
            $checkin['delivered_at']=$now->format('Y-m-d H:i:s');
        }
        $pdo->commit();return $checkin?:['review_date'=>$target,'status'=>'pending'];
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

function os_finance_reverse(PDO $pdo,int $userId,int $transactionId,string $reason): void
{
    $q=$pdo->prepare("SELECT * FROM os_financial_transactions WHERE id=? AND user_id=? AND status='posted' AND voided_at IS NULL FOR UPDATE");$q->execute([$transactionId,$userId]);$transaction=$q->fetch();if(!$transaction)throw new InvalidArgumentException('Posted transaction not found.');
    $transactions=[$transaction];
    if($transaction['transfer_group_id']){$q=$pdo->prepare("SELECT * FROM os_financial_transactions WHERE user_id=? AND transfer_group_id=? AND status='posted' AND voided_at IS NULL FOR UPDATE");$q->execute([$userId,$transaction['transfer_group_id']]);$transactions=$q->fetchAll();if(count($transactions)!==2)throw new RuntimeException('This transfer does not have exactly two active ledger entries. Review the ledger before reversing it.');}
    $inflowIds=[];
    foreach($transactions as $entry){$pdo->prepare("UPDATE os_financial_transactions SET status='reversed',voided_at=NOW(),updated_at=NOW() WHERE id=? AND user_id=?")->execute([$entry['id'],$userId]);$pdo->prepare('UPDATE os_debt_payments SET reversed_at=NOW() WHERE financial_transaction_id=? AND user_id=? AND reversed_at IS NULL')->execute([$entry['id'],$userId]);$pdo->prepare("UPDATE os_financial_commitments SET status='planned',financial_transaction_id=NULL,updated_at=NOW() WHERE financial_transaction_id=? AND user_id=? AND status='paid'")->execute([$entry['id'],$userId]);if((int)$entry['expected_inflow_id'])$inflowIds[(int)$entry['expected_inflow_id']]=true;os_audit($pdo,$userId,'financial_transaction',(int)$entry['id'],'reverse',$entry,['reason'=>$reason]);}
    foreach(array_keys($inflowIds) as $inflowId)os_finance_sync_inflow($pdo,$userId,$inflowId);
    if($transaction['transfer_group_id'])os_audit($pdo,$userId,'financial_transfer',(string)$transaction['transfer_group_id'],'reverse',null,['transaction_ids'=>array_map(static fn(array $entry):int=>(int)$entry['id'],$transactions),'reason'=>$reason]);
}

function os_finance_snapshot(PDO $pdo,int $userId,?int $spaceId=null,string $from='',string $to=''): array
{
    os_finance_generate_inflows($pdo,$userId);
    $pdo->prepare("UPDATE os_debts d SET d.status='settled',d.updated_at=NOW() WHERE d.user_id=? AND d.status NOT IN ('settled','archived') AND d.opening_outstanding_principal_minor<=COALESCE((SELECT SUM(dp.principal_minor) FROM os_debt_payments dp WHERE dp.debt_id=d.id AND dp.reversed_at IS NULL),0)")->execute([$userId]);
    $spaceSql=$spaceId?' AND s.id=?':'';$spaceParams=$spaceId?[$userId,$spaceId]:[$userId];
    $q=$pdo->prepare("SELECT a.*,s.name space_name,a.opening_balance_minor+COALESCE(SUM(CASE WHEN t.status='posted' AND t.voided_at IS NULL THEN CASE WHEN t.direction='income' THEN t.amount_minor ELSE -t.amount_minor END ELSE 0 END),0) balance_minor FROM os_financial_accounts a JOIN os_financial_spaces s ON s.id=a.financial_space_id LEFT JOIN os_financial_transactions t ON t.account_id=a.id AND t.user_id=a.user_id AND t.occurred_at>=a.opening_balance_date WHERE a.user_id=?{$spaceSql} GROUP BY a.id ORDER BY s.name,a.name");$q->execute($spaceParams);$accounts=$q->fetchAll();
    $where=['t.user_id=?',"t.status='posted'",'t.voided_at IS NULL'];$params=[$userId];if($spaceId){$where[]='t.financial_space_id=?';$params[]=$spaceId;}if($from){$where[]='t.occurred_at>=?';$params[]=$from.' 00:00:00';}if($to){$where[]='t.occurred_at<?';$params[]=(new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d').' 00:00:00';}
    $q=$pdo->prepare('SELECT currency,COALESCE(SUM(CASE WHEN type IN (\'expense\',\'interest_expense\') THEN amount_minor ELSE 0 END),0) spend_minor,COALESCE(SUM(CASE WHEN type=\'revenue\' THEN amount_minor ELSE 0 END),0) revenue_minor FROM os_financial_transactions t WHERE '.implode(' AND ',$where).' GROUP BY currency');$q->execute($params);$metricsByCurrency=[];foreach($q->fetchAll() as $row)$metricsByCurrency[$row['currency']]=['spend_minor'=>(int)$row['spend_minor'],'revenue_minor'=>(int)$row['revenue_minor']];
    $paymentWhere=['dp.user_id=?','dp.reversed_at IS NULL',"ft.status='posted'",'ft.voided_at IS NULL'];$paymentParams=[$userId];if($spaceId){$paymentWhere[]='d.financial_space_id=?';$paymentParams[]=$spaceId;}if($from){$paymentWhere[]='dp.paid_at>=?';$paymentParams[]=$from.' 00:00:00';}if($to){$paymentWhere[]='dp.paid_at<?';$paymentParams[]=(new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d').' 00:00:00';}$q=$pdo->prepare('SELECT ft.currency,COALESCE(SUM(dp.interest_minor+dp.fees_minor),0) spend_minor FROM os_debt_payments dp JOIN os_debts d ON d.id=dp.debt_id AND d.user_id=dp.user_id JOIN os_financial_transactions ft ON ft.id=dp.financial_transaction_id AND ft.user_id=dp.user_id WHERE '.implode(' AND ',$paymentWhere).' GROUP BY ft.currency');$q->execute($paymentParams);foreach($q->fetchAll() as $row){$currency=$row['currency'];if(!isset($metricsByCurrency[$currency]))$metricsByCurrency[$currency]=['spend_minor'=>0,'revenue_minor'=>0];$metricsByCurrency[$currency]['spend_minor']+=(int)$row['spend_minor'];}
    $q=$pdo->prepare('SELECT t.*,a.name account_name,c.name category_name,p.name project_name,tk.title task_title FROM os_financial_transactions t LEFT JOIN os_financial_accounts a ON a.id=t.account_id LEFT JOIN os_transaction_categories c ON c.id=t.category_id LEFT JOIN os_projects p ON p.id=t.project_id LEFT JOIN os_tasks tk ON tk.id=t.task_id WHERE '.implode(' AND ',$where).' ORDER BY t.occurred_at DESC,t.id DESC LIMIT 100');$q->execute($params);$transactions=$q->fetchAll();
    $q=$pdo->prepare("SELECT d.*,GREATEST(0,d.opening_outstanding_principal_minor-COALESCE(SUM(CASE WHEN dp.reversed_at IS NULL THEN dp.principal_minor ELSE 0 END),0)) outstanding_minor,(SELECT MAX(ft2.occurred_at) FROM os_debt_payments dp2 JOIN os_financial_transactions ft2 ON ft2.id=dp2.financial_transaction_id WHERE dp2.debt_id=d.id AND dp2.reversed_at IS NULL) last_payment_at,(SELECT dp3.principal_minor+dp3.interest_minor+dp3.fees_minor FROM os_debt_payments dp3 JOIN os_financial_transactions ft3 ON ft3.id=dp3.financial_transaction_id WHERE dp3.debt_id=d.id AND dp3.reversed_at IS NULL ORDER BY ft3.occurred_at DESC,dp3.id DESC LIMIT 1) last_payment_minor FROM os_debts d LEFT JOIN os_debt_payments dp ON dp.debt_id=d.id AND dp.user_id=d.user_id WHERE d.user_id=?".($spaceId?' AND d.financial_space_id=?':'')." GROUP BY d.id ORDER BY FIELD(d.status,'overdue','current','disputed','settled','archived'),d.next_payment_date");$q->execute($spaceParams);$debts=$q->fetchAll();
    $q=$pdo->prepare("SELECT *,(GREATEST(0,amount_minor-received_minor)) outstanding_minor,ROUND(GREATEST(0,amount_minor-received_minor)*probability/100) risk_adjusted_minor,ROUND(CASE WHEN amount_minor>0 THEN received_minor*100/amount_minor ELSE 0 END,1) yield_percent FROM os_expected_inflows WHERE user_id=?".($spaceId?' AND financial_space_id=?':'')." AND is_recurrence_template=0 AND status<>'cancelled' ORDER BY expected_date IS NULL,expected_date DESC,id DESC");$q->execute($spaceParams);$inflows=$q->fetchAll();
    $q=$pdo->prepare("SELECT * FROM os_expected_inflows WHERE user_id=?".($spaceId?' AND financial_space_id=?':'')." AND is_recurrence_template=1 ORDER BY recurrence_status,payer");$q->execute($spaceParams);$inflowSeries=$q->fetchAll();
    $q=$pdo->prepare("SELECT fc.*,ft.occurred_at paid_at FROM os_financial_commitments fc LEFT JOIN os_financial_transactions ft ON ft.id=fc.financial_transaction_id AND ft.user_id=fc.user_id WHERE fc.user_id=?".($spaceId?' AND fc.financial_space_id=?':'')." ORDER BY FIELD(fc.status,'due','approved','planned','paid','cancelled'),fc.due_date IS NULL,fc.due_date");$q->execute($spaceParams);$commitments=$q->fetchAll();
    $taskSql="SELECT t.id,t.title,t.cost_minor amount_minor,t.currency,DATE(t.due_at) due_date,t.status,p.name project_name,'task' source_type FROM os_tasks t JOIN os_projects p ON p.id=t.project_id WHERE t.user_id=? AND t.cost_minor>0 AND t.status NOT IN ('done','cancelled') ORDER BY t.due_at IS NULL,t.due_at";$q=$pdo->prepare($taskSql);$q->execute([$userId]);$taskCommitments=$q->fetchAll();
    $sumByCurrency=static function(array $rows,string $amountKey):array{$totals=[];foreach($rows as $row){$currency=(string)$row['currency'];$totals[$currency]=($totals[$currency]??0)+(int)$row[$amountKey];}ksort($totals);return $totals;};
    $spendByCurrency=[];$revenueByCurrency=[];foreach($metricsByCurrency as $currency=>$totals){if($totals['spend_minor']!==0)$spendByCurrency[$currency]=$totals['spend_minor'];if($totals['revenue_minor']!==0)$revenueByCurrency[$currency]=$totals['revenue_minor'];}
    $netByCurrency=[];foreach(array_unique(array_merge(array_keys($spendByCurrency),array_keys($revenueByCurrency))) as $currency)$netByCurrency[$currency]=($revenueByCurrency[$currency]??0)-($spendByCurrency[$currency]??0);ksort($netByCurrency);
    $graphCurrency=(string)($accounts[0]['currency']??'NGN');$daily=[];$cursor=new DateTimeImmutable($from?:os_lagos_today());$last=new DateTimeImmutable($to?:os_lagos_today());$running=(int)($sumByCurrency($accounts,'balance_minor')[$graphCurrency]??0);$periodNet=0;foreach($transactions as $tx)if($tx['currency']===$graphCurrency)$periodNet+=(int)$tx['amount_minor']*($tx['direction']==='income'?1:-1);$running-=$periodNet;$byDay=[];foreach($transactions as $tx)if($tx['currency']===$graphCurrency){$day=substr($tx['occurred_at'],0,10);$byDay[$day]['revenue']=($byDay[$day]['revenue']??0)+($tx['type']==='revenue'?(int)$tx['amount_minor']:0);$byDay[$day]['spend']=($byDay[$day]['spend']??0)+(in_array($tx['type'],['expense','interest_expense'],true)?(int)$tx['amount_minor']:0);$byDay[$day]['delta']=($byDay[$day]['delta']??0)+(int)$tx['amount_minor']*($tx['direction']==='income'?1:-1);}while($cursor<=$last&&count($daily)<370){$day=$cursor->format('Y-m-d');$running+=(int)($byDay[$day]['delta']??0);$revenue=(int)($byDay[$day]['revenue']??0);$spend=(int)($byDay[$day]['spend']??0);$daily[]=['date'=>$day,'balance_minor'=>$running,'spend_minor'=>$spend,'revenue_minor'=>$revenue,'margin_minor'=>$revenue-$spend,'outstanding_minor'=>(int)($sumByCurrency($debts,'outstanding_minor')[$graphCurrency]??0)];$cursor=$cursor->modify('+1 day');}
    return ['accounts'=>$accounts,'transactions'=>$transactions,'debts'=>$debts,'inflows'=>$inflows,'inflow_series'=>$inflowSeries,'commitments'=>$commitments,'task_commitments'=>$taskCommitments,'graph'=>['currency'=>$graphCurrency,'points'=>$daily],'metrics'=>['spend_by_currency'=>$spendByCurrency,'revenue_by_currency'=>$revenueByCurrency,'net_by_currency'=>$netByCurrency,'debt_by_currency'=>$sumByCurrency($debts,'outstanding_minor'),'expected_inflow_by_currency'=>$sumByCurrency(array_filter($inflows,static fn(array $row):bool=>!in_array($row['status'],['received','cancelled'],true)),'risk_adjusted_minor'),'cash_by_currency'=>$sumByCurrency($accounts,'balance_minor')]];
}
