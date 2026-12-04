<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/includes/bootstrap.php';
require_auth();
header('Content-Type: application/json; charset=utf-8');
function respond(int $status, array $payload): never { http_response_code($status); echo json_encode($payload); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(405, ['error'=>'Method not allowed.']);
$input=json_decode(file_get_contents('php://input'),true) ?: [];
if (!hash_equals(csrf_token(), (string)($input['csrf'] ?? ''))) respond(419, ['error'=>'Session expired. Refresh and try again.']);
$user=current_user(); $uid=(int)$user['id']; $uni=(int)$user['university_id']; $emailId=(int)($input['email_id'] ?? 0); $type=(string)($input['type'] ?? '');
if ($emailId<1 || !in_array($type,['task','event'],true)) respond(422,['error'=>'Invalid email action.']);
$stmt=db()->prepare('SELECT id,subject,body_preview,extracted_data FROM email_messages WHERE id=? AND user_id=?'); $stmt->execute([$emailId,$uid]); $email=$stmt->fetch();
if (!$email || empty($email['extracted_data'])) respond(404,['error'=>'Analyze this email first.']);
$a=json_decode((string)$email['extracted_data'],true); if (!is_array($a)) respond(422,['error'=>'Saved analysis could not be read. Analyze the email again.']);
try {
 if ($type==='task') {
  $title=trim((string)($a['task_title'] ?? '')); if ($title==='') respond(422,['error'=>'No task was extracted from this email.']);
  $dueDate=trim((string)($a['due_date'] ?? '')); $dueAt=null;
  if ($dueDate!=='') { $d=DateTime::createFromFormat('!Y-m-d',$dueDate); if (!$d || $d->format('Y-m-d')!==$dueDate) respond(422,['error'=>'The extracted deadline is invalid.']); $dueAt=$dueDate.' 23:59:00'; }
  $check=db()->prepare('SELECT id FROM tasks WHERE user_id=? AND source="email" AND source_reference=? LIMIT 1'); $check->execute([$uid,(string)$emailId]);
  if ($check->fetch()) respond(200,['message'=>'This email task is already in My Tasks.']);
  $desc='Extracted from email: '.(string)($email['subject'] ?? '')."\n".(string)($a['summary'] ?? $email['body_preview'] ?? '');
  $ins=db()->prepare('INSERT INTO tasks (user_id,university_id,title,description,category,due_at,priority,source,source_reference) VALUES (?,?,?, ?,"assignment",?,"medium","email",?)');
  $ins->execute([$uid,$uni,$title,$desc,$dueAt,(string)$emailId]); respond(200,['message'=>'Task added to My Tasks.']);
 }
 $title=trim((string)($a['event_title'] ?? '')); $date=trim((string)($a['event_date'] ?? '')); $time=trim((string)($a['event_time'] ?? ''));
 if ($title==='' || $date==='') respond(422,['error'=>'The AI did not find both an event title and date.']);
 if ($time==='') respond(422,['error'=>'The email did not include a clear event time. Add the event manually in Campus Activities instead.']);
 $d=DateTime::createFromFormat('!Y-m-d',$date); $t=DateTime::createFromFormat('!H:i',$time);
 if (!$d || $d->format('Y-m-d')!==$date || !$t || $t->format('H:i')!==$time) respond(422,['error'=>'The extracted event date or time is invalid.']);
 $starts=$date.' '.$time.':00'; $check=db()->prepare('SELECT id FROM events WHERE university_id=? AND created_by=? AND title=? AND starts_at=? LIMIT 1'); $check->execute([$uni,$uid,$title,$starts]);
 if ($check->fetch()) respond(200,['message'=>'This event is already published.']);
 $desc='Shared from email: '.(string)($email['subject'] ?? '')."\n".(string)($a['summary'] ?? $email['body_preview'] ?? ''); $venue=trim((string)($a['venue'] ?? ''));
 $ins=db()->prepare('INSERT INTO events (university_id,created_by,title,description,category,venue,starts_at,status) VALUES (?,?,?, ?,"Academic",?, ?,"approved")');
 $ins->execute([$uni,$uid,$title,$desc,$venue!==''?$venue:null,$starts]); respond(200,['message'=>'Event published to Campus Activities.']);
} catch (Throwable $e) { error_log('UniPulse email action error: '.$e->getMessage()); respond(500,['error'=>'Could not save this item. Please try again.']); }
