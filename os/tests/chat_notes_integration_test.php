<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/lib/bootstrap.php';

$pdo=os_db();
$userId=(int)$pdo->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
if(!$userId)throw new RuntimeException('Chat & Notes integration test needs an existing user.');
$assert=static function(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);};
$pdo->beginTransaction();
try{
    $suffix=os_uuid();
    $q=$pdo->prepare('INSERT INTO os_chat_threads(user_id,title,last_message_at) VALUES(?,?,NOW())');
    $q->execute([$userId,'Chat test A '.$suffix]);$threadA=(int)$pdo->lastInsertId();
    $q->execute([$userId,'Chat test B '.$suffix]);$threadB=(int)$pdo->lastInsertId();
    $q=$pdo->prepare("INSERT INTO os_chat_messages(thread_id,role,content) VALUES(?,'user',?)");
    $q->execute([$threadA,'message only in A '.$suffix]);
    $q->execute([$threadB,'message only in B '.$suffix]);
    $q=$pdo->prepare('SELECT COUNT(*) FROM os_chat_messages WHERE thread_id=?');$q->execute([$threadA]);
    $assert((int)$q->fetchColumn()===1,'Thread history remains isolated.');
    $q=$pdo->prepare("INSERT INTO os_chat_messages(thread_id,role,content) VALUES(?,'user',?)");
    for($i=0;$i<35;$i++)$q->execute([$threadA,'older history '.$i.' '.$suffix]);
    $q=$pdo->prepare('SELECT id FROM os_chat_messages WHERE thread_id=? ORDER BY id DESC LIMIT 31');$q->execute([$threadA]);$latest=$q->fetchAll(PDO::FETCH_COLUMN);
    $hasEarlier=count($latest)>30;if($hasEarlier)array_pop($latest);
    $assert(count($latest)===30&&$hasEarlier,'The first chat page signals that older messages remain.');
    $q=$pdo->prepare('SELECT id FROM os_chat_messages WHERE thread_id=? AND id<? ORDER BY id DESC LIMIT 31');$q->execute([$threadA,end($latest)]);$older=$q->fetchAll(PDO::FETCH_COLUMN);
    $assert(count($older)===6,'The earlier-message page returns history before the first visible message.');

    $q=$pdo->prepare("INSERT INTO os_notes(user_id,title,content,note_type) VALUES(?,?,?,'general')");
    $q->execute([$userId,'General '.$suffix,'ordinary note '.$suffix]);$generalId=(int)$pdo->lastInsertId();
    $q=$pdo->prepare("INSERT INTO os_notes(user_id,title,content,note_type) VALUES(?,?,?,'idea')");
    $q->execute([$userId,'Idea '.$suffix,'idea note '.$suffix]);
    $q=$pdo->prepare("INSERT INTO os_notes(user_id,title,content,note_type) VALUES(?,?,?,'diary')");
    $q->execute([$userId,'Private diary '.$suffix,'private diary text '.$suffix]);$diaryId=(int)$pdo->lastInsertId();
    $q=$pdo->prepare("SELECT COUNT(*) FROM os_notes WHERE user_id=? AND archived_at IS NULL AND note_type IN ('general','idea')");
    $q->execute([$userId]);$assert((int)$q->fetchColumn()===2,'Default note results exclude diary entries.');
    $pdo->prepare('UPDATE os_notes SET archived_at=NOW() WHERE id=? AND user_id=?')->execute([$generalId,$userId]);
    $q=$pdo->prepare('SELECT COUNT(*) FROM os_notes WHERE id=? AND user_id=? AND archived_at IS NOT NULL');$q->execute([$generalId,$userId]);
    $assert((int)$q->fetchColumn()===1,'Archived notes remain available for the archived-entry view.');
    $pdo->prepare('UPDATE os_notes SET archived_at=NULL WHERE id=? AND user_id=?')->execute([$generalId,$userId]);
    $q=$pdo->prepare('SELECT COUNT(*) FROM os_notes WHERE id=? AND user_id=? AND archived_at IS NULL');$q->execute([$generalId,$userId]);
    $assert((int)$q->fetchColumn()===1,'Restored notes return to the active entries view.');

    $pdo->prepare("INSERT INTO os_note_links(user_id,note_id,entity_type,entity_id) VALUES(?,?,'chat_thread',?)")->execute([$userId,$diaryId,$threadA]);
    $pdo->prepare("INSERT INTO os_chat_messages(thread_id,role,content,tool_action_reference) VALUES(?,'user',?,'diary-share:test')")->execute([$threadA,'explicitly shared diary '.$suffix]);
    $q=$pdo->prepare("SELECT COUNT(*) FROM os_chat_messages m JOIN os_chat_threads t ON t.id=m.thread_id WHERE t.user_id=? AND m.content LIKE ? AND m.tool_action_reference IS NULL");
    $q->execute([$userId,'%'.$suffix.'%']);$assert((int)$q->fetchColumn()===2,'Default chat search excludes messages explicitly shared from diary.');
    $q=$pdo->prepare("SELECT COUNT(*) FROM os_chat_threads t WHERE t.user_id=? AND t.id=? AND NOT EXISTS (SELECT 1 FROM os_note_links l JOIN os_notes n ON n.id=l.note_id WHERE l.user_id=t.user_id AND l.entity_type='chat_thread' AND l.entity_id=t.id AND n.note_type='diary')");
    $q->execute([$userId,$threadA]);$assert((int)$q->fetchColumn()===0,'Default thread search excludes diary-linked conversations.');

    $local=new DateTimeImmutable('2026-03-20 09:00',new DateTimeZone('Africa/Lagos'));
    $q=$pdo->prepare("INSERT INTO os_reminders(user_id,title,remind_at,timezone,linked_entity_type,linked_entity_id) VALUES(?,?,?,?, 'note',?)");
    $q->execute([$userId,'Reminder '.$suffix,$local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),'Africa/Lagos',$generalId]);
    $q=$pdo->prepare('SELECT remind_at,timezone FROM os_reminders WHERE id=?');$q->execute([(int)$pdo->lastInsertId()]);$reminder=$q->fetch();
    $assert($reminder['remind_at']==='2026-03-20 08:00:00'&&$reminder['timezone']==='Africa/Lagos','Reminder instants preserve the selected timezone.');
    echo "PASS: Chat & Notes isolation, diary privacy, and reminder persistence\n";
}finally{
    if($pdo->inTransaction())$pdo->rollBack();
}
