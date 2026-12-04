<?php
require_once __DIR__.'/../../app/includes/auth.php';
if(current_user()) redirect('dashboard.php');
$message=''; $devLink='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $email=strtolower(trim($_POST['email']??''));
 if(filter_var($email,FILTER_VALIDATE_EMAIL)){
  $q=db()->prepare('SELECT id,full_name FROM users WHERE email=? AND is_active=1 LIMIT 1'); $q->execute([$email]); $u=$q->fetch();
  if($u){
   $token=bin2hex(random_bytes(32)); $hash=hash('sha256',$token);
   db()->prepare('DELETE FROM password_resets WHERE user_id=?')->execute([$u['id']]);
   db()->prepare('INSERT INTO password_resets (user_id,token_hash,expires_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 30 MINUTE))')->execute([$u['id'],$hash]);
   $link=APP_URL.'/auth/reset-password.php?token='.urlencode($token);
   $from=(string)env_value('MAIL_FROM','no-reply@unipulse.local');
   $sent=@mail($email,'Reset your UniPulse password',"Hello {$u['full_name']},\n\nUse this link within 30 minutes to reset your password:\n{$link}\n\nIf you did not request this, ignore this email.","From: UniPulse <{$from}>\r\nContent-Type: text/plain; charset=UTF-8");
   if(!$sent && APP_ENV!=='production') $devLink=$link;
  }
 }
 $message='If an active account matches that email, password reset instructions have been sent.';
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Forgot password · UniPulse</title><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?=APP_URL?>/assets/css/style.css"></head><body class="auth-body"><div class="auth-card"><a class="brand auth-brand" href="<?=APP_URL?>"><span class="brand-mark">✦</span><span>UniPulse</span></a><div class="auth-heading"><h1>Reset your password</h1><p>Enter the email linked to your account.</p></div><?php if($message):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?><?php if($devLink):?><div class="alert alert-info">Local development reset link: <a href="<?=e($devLink)?>">Reset password</a></div><?php endif;?><form method="post" class="form-stack"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><label>Email address<input type="email" name="email" required></label><button class="btn btn-primary btn-full">Send reset link</button></form><p class="auth-switch"><a href="<?=APP_URL?>/auth/login.php">Back to sign in</a></p></div></body></html>