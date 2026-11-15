<?php
require_once __DIR__ . '/app.php';
function sa_gate(PDO $pdo): int {
    // Independent fail-closed check while the shared RBAC stub is being replaced.
    $id = (int)($_SESSION['user_id'] ?? 0);
    if (!$id || time() - (int)($_SESSION['last_activity'] ?? 0) > 1800) {
        header('Location: login.php'); exit;
    }
    require_role(['Super-admin']);
    $q = $pdo->prepare("SELECT u.user_id FROM users u JOIN roles r USING(role_id) WHERE u.user_id=? AND u.status='Active' AND r.role_name='Super-admin'");
    $q->execute([$id]);
    if (!$q->fetchColumn()) { http_response_code(403); exit('Forbidden'); }
    $_SESSION['last_activity'] = time();
    return $id;
}
function sa_input(string $key): string { return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : ''; }
function sa_hash(): string {
    $p = $_POST['password'] ?? '';
    if (!is_string($p) || strlen($p)<12 || strlen($p)>72 || str_contains($p,"\0")) throw new InvalidArgumentException('Password must be 12–72 bytes.');
    return password_hash($p,PASSWORD_DEFAULT);
}
function sa_log(PDO $pdo,int $actor,string $action,string $table,int $id,array $details=[]): void {
    $pdo->prepare('INSERT INTO audit_log(user_id,action,table_name,record_id,details) VALUES(?,?,?,?,?)')->execute([$actor,$action,$table,$id,json_encode($details,JSON_THROW_ON_ERROR)]);
}
function sa_post(): void { if (!verify_csrf(sa_input('csrf_token'))) throw new InvalidArgumentException('Invalid form token.'); }
function sa_links(): void { echo '<p><a href="super_admin_dashboard.php">Super-admin</a> · <a href="admin_users.php">Users</a> · <a href="admin_reference_data.php">Reference data</a> · <a href="admin_audit_log.php">Audit log</a></p>'; }
