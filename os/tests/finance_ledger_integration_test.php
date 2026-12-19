<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/lib/bootstrap.php';

$pdo=os_db();
$userId=(int)$pdo->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
if(!$userId)throw new RuntimeException('Finance integration test needs an existing user.');
$assert=static function(bool $condition,string $message):void{
    if(!$condition)throw new RuntimeException($message);
};

$pdo->beginTransaction();
try{
    $q=$pdo->prepare("INSERT INTO os_financial_spaces(user_id,name,space_type,base_currency) VALUES (?,?,'other','NGN')");
    $q->execute([$userId,'Finance test '.os_uuid()]);
    $spaceId=(int)$pdo->lastInsertId();

    $q=$pdo->prepare("INSERT INTO os_financial_accounts(user_id,financial_space_id,name,account_type,currency,opening_balance_minor,opening_balance_date) VALUES (?,?,?,'bank','NGN',100000,'2000-01-01')");
    $q->execute([$userId,$spaceId,'A']);
    $accountA=(int)$pdo->lastInsertId();
    $q->execute([$userId,$spaceId,'B']);
    $accountB=(int)$pdo->lastInsertId();
    $pdo->prepare('UPDATE os_financial_accounts SET opening_balance_minor=0 WHERE id=? AND user_id=?')->execute([$accountB,$userId]);

    $q=$pdo->prepare("INSERT INTO os_projects(user_id,name,project_type,status) VALUES (?,?,'fixed','active')");
    $q->execute([$userId,'Finance test '.os_uuid()]);
    $projectId=(int)$pdo->lastInsertId();
    $occurredAt=(new DateTimeImmutable('now',new DateTimeZone('Africa/Lagos')))->format('Y-m-d\TH:i');
    $expense=[
        'type'=>'expense',
        'account_id'=>$accountA,
        'amount'=>'10.01',
        'description'=>'Finance test expense',
        'occurred_at'=>$occurredAt,
        'idempotency_key'=>os_uuid(),
        'project_id'=>$projectId,
    ];
    $expenseId=os_finance_record($pdo,$userId,$expense);
    $assert(os_finance_record($pdo,$userId,$expense)===$expenseId,'Expense retries must be idempotent.');
    $revenueId=os_finance_record($pdo,$userId,[
        'type'=>'revenue',
        'account_id'=>$accountB,
        'amount'=>'30.00',
        'description'=>'Finance test revenue',
        'occurred_at'=>$occurredAt,
        'idempotency_key'=>os_uuid(),
        'project_id'=>$projectId,
    ]);
    $transferData=[
        'from_account_id'=>$accountA,
        'to_account_id'=>$accountB,
        'amount'=>'2.00',
        'occurred_at'=>$occurredAt,
        'idempotency_key'=>os_uuid(),
    ];
    $transfer=os_finance_transfer($pdo,$userId,$transferData);
    $assert(os_finance_transfer($pdo,$userId,$transferData)===$transfer,'Transfer retries must be idempotent.');

    $snapshot=os_finance_snapshot($pdo,$userId,$spaceId,os_lagos_today(),os_lagos_today());
    $balances=[];
    foreach($snapshot['accounts'] as $account)$balances[(int)$account['id']]=(int)$account['balance_minor'];
    $assert(($balances[$accountA]??null)===98799&&($balances[$accountB]??null)===3200,'Expense, revenue and transfer balances must reconcile.');
    $assert(($snapshot['metrics']['spend_by_currency']['NGN']??null)===1001&&($snapshot['metrics']['revenue_by_currency']['NGN']??null)===3000,'Actual metrics must use integer minor units.');

    $q=$pdo->prepare("SELECT currency,SUM(CASE WHEN type IN ('expense','interest_expense') THEN amount_minor ELSE 0 END) actual_cost_minor,SUM(CASE WHEN type='revenue' THEN amount_minor ELSE 0 END) actual_revenue_minor FROM os_financial_transactions WHERE user_id=? AND project_id=? AND status='posted' AND voided_at IS NULL GROUP BY currency");
    $q->execute([$userId,$projectId]);
    $actuals=$q->fetch();
    $assert((int)$actuals['actual_cost_minor']===1001&&(int)$actuals['actual_revenue_minor']===3000,'Project actuals must derive from attributed posted ledger records.');

    os_finance_reverse($pdo,$userId,$transfer[0],'Test reversal');
    os_finance_reverse($pdo,$userId,$expenseId,'Test reversal');
    os_finance_reverse($pdo,$userId,$revenueId,'Test reversal');
    $snapshot=os_finance_snapshot($pdo,$userId,$spaceId,os_lagos_today(),os_lagos_today());
    $balances=[];
    foreach($snapshot['accounts'] as $account)$balances[(int)$account['id']]=(int)$account['balance_minor'];
    $assert(($balances[$accountA]??null)===100000&&($balances[$accountB]??null)===0,'Reversals must restore opening balances.');
    $assert(!isset($snapshot['metrics']['spend_by_currency']['NGN'])&&!isset($snapshot['metrics']['revenue_by_currency']['NGN']),'Reversed entries must not count as actuals.');
    echo "PASS: transactional Finance ledger and project integration\n";
}finally{
    if($pdo->inTransaction())$pdo->rollBack();
}
