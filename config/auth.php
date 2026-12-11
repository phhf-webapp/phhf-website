<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Returns true if a user is currently logged in.
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id'], $_SESSION['user_role']);
}

/**
 * Redirects to login page if not logged in.
 */
function require_login(): void {
    if (!is_logged_in()) {
        header('Location: /phhf-website/modules/admin/login.php');
        exit;
    }
}

/**
 * Restricts a page to specific roles.
 * Example: require_role(['super_admin', 'admin', 'staff']);
 */
function require_role(array $allowedRoles): void {
    require_login();
    if (!in_array($_SESSION['user_role'], $allowedRoles, true)) {
        http_response_code(403);
        exit('403 Forbidden: You do not have permission to access this page.');
    }
}

/**
 * Logs an important action into the audit_logs table.
 */
function log_audit(PDO $pdo, string $action, string $targetTable, int $targetId, ?string $details = null): void {
    $stmt = $pdo->prepare("
        INSERT INTO audit_logs (user_id, action, target_table, target_id, details, ip_address)
        VALUES (:user_id, :action, :target_table, :target_id, :details, :ip_address)
    ");
    $stmt->execute([
        ':user_id'      => $_SESSION['user_id'] ?? null,
        ':action'       => $action,
        ':target_table' => $targetTable,
        ':target_id'    => $targetId,
        ':details'      => $details,
        ':ip_address'   => $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}