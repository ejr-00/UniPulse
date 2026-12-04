<?php
// Run from CLI every 15 minutes: php app/cron/task-reminders.php
if(PHP_SAPI!=='cli'){http_response_code(403);exit("CLI only\n");}
require_once __DIR__.'/../includes/bootstrap.php';
$pdo=db(); $created=0;
// Due in the next 24h window, but more than 1h away.
$sql="SELECT id,user_id,title,due_at FROM tasks WHERE status='pending' AND due_at IS NOT NULL AND reminder_24h_sent=0 AND due_at>DATE_ADD(NOW(),INTERVAL 1 HOUR) AND due_at<=DATE_ADD(NOW(),INTERVAL 24 HOUR)";
foreach($pdo->query($sql)->fetchAll() as $t){
 $body='Due '.date('j M, g:i A',strtotime($t['due_at'])).'. Open My Tasks to review it.';
 $pdo->prepare("INSERT INTO notifications (user_id,title,body,type,action_url) VALUES (?,?,?,'task','tasks.php')")->execute([$t['user_id'],'Task due within 24 hours: '.$t['title'],$body]);
 $pdo->prepare('UPDATE tasks SET reminder_24h_sent=1 WHERE id=? AND reminder_24h_sent=0')->execute([$t['id']]); $created++;
}
// Due within the next hour.
$sql="SELECT id,user_id,title,due_at FROM tasks WHERE status='pending' AND due_at IS NOT NULL AND reminder_1h_sent=0 AND due_at>NOW() AND due_at<=DATE_ADD(NOW(),INTERVAL 1 HOUR)";
foreach($pdo->query($sql)->fetchAll() as $t){
 $body='Due '.date('g:i A',strtotime($t['due_at'])).'. Open My Tasks to review it.';
 $pdo->prepare("INSERT INTO notifications (user_id,title,body,type,action_url) VALUES (?,?,?,'task','tasks.php')")->execute([$t['user_id'],'Task due in 1 hour: '.$t['title'],$body]);
 $pdo->prepare('UPDATE tasks SET reminder_1h_sent=1 WHERE id=? AND reminder_1h_sent=0')->execute([$t['id']]); $created++;
}
echo "Created {$created} task reminder(s).\n";
