<?php
// admin/admin_config.php
require_once __DIR__ . '/../config.php';

// ---- BASE_ADMIN must be defined BEFORE requireAdmin() uses it ----
define('BASE_ADMIN', '/realestate/admin/');

// ---- Admin session helpers ----
function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_id']);
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: ' . BASE_ADMIN . 'login.php');
        exit;
    }
}

function currentAdmin(): array|null {
    if (!isAdminLoggedIn()) return null;
    static $admin = null;
    if ($admin === null) {
        $stmt = db()->prepare('SELECT id, name, email, role FROM admin_users WHERE id = ?');
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch() ?: null;
    }
    return $admin;
}

// ---- Pagination helper ----
function paginate(int $total, int $perPage, int $current): array {
    $pages = (int)ceil($total / $perPage);
    return [
        'total'   => $total,
        'pages'   => $pages,
        'current' => $current,
        'offset'  => ($current - 1) * $perPage,
        'perPage' => $perPage,
    ];
}
