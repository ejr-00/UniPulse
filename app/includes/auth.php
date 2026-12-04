<?php
require_once __DIR__ . '/bootstrap.php';
function login_user(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user'] = ['id'=>(int)$user['id'],'name'=>$user['full_name'],'email'=>$user['email'],'role'=>$user['role'],'university_id'=>(int)$user['university_id']];
    $s=db()->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?'); $s->execute([$user['id']]);
    audit('login');
}
function logout_user(): void { if (current_user()) audit('logout'); $_SESSION=[]; if (ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']); } session_destroy(); }
