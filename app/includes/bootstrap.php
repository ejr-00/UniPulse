<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('unipulse_session');
    session_set_cookie_params(['httponly' => true, 'secure' => isset($_SERVER['HTTPS']), 'samesite' => 'Lax']);
    session_start();
}
function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $path): never { header('Location: ' . APP_URL . '/' . ltrim($path, '/')); exit; }
function flash(string $type, string $message): void { $_SESSION['flash'][] = ['type'=>$type, 'message'=>$message]; }
function get_flashes(): array { $items = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $items; }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verify_csrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Your session expired. Refresh and try again.'); } }
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_auth(): void { if (!current_user()) redirect('auth/login.php'); }
function require_admin(): void { require_auth(); if ((current_user()['role'] ?? '') !== 'admin') { http_response_code(403); exit('Access denied.'); } }
function audit(string $action, string $entityType = '', ?int $entityId = null): void {
    if (!current_user()) return;
    try { $s=db()->prepare('INSERT INTO audit_logs (user_id, action, entity_type, entity_id, ip_address) VALUES (?,?,?,?,?)'); $s->execute([current_user()['id'],$action,$entityType ?: null,$entityId,$_SERVER['REMOTE_ADDR'] ?? null]); } catch (Throwable $e) {}
}
function notify_user(int $userId, string $title, string $body, string $type='general', ?string $url=null): void {
    $s=db()->prepare('INSERT INTO notifications (user_id,title,body,type,action_url) VALUES (?,?,?,?,?)'); $s->execute([$userId,$title,$body,$type,$url]);
}
function setting(string $key, ?string $default=null): ?string { $s=db()->prepare('SELECT setting_value FROM system_settings WHERE setting_key=?'); $s->execute([$key]); return $s->fetchColumn() ?: $default; }
