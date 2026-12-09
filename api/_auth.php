<?php
declare(strict_types=1);

require_once __DIR__ . '/_db.php';

function current_user(): array {
    $pdo = db();
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    $userId = null;
    $role = null;

    if (preg_match('/^Bearer\s+(\d+):(collector|supervisor)$/i', $authHeader, $m)) {
        $userId = (int) $m[1];
        $role = strtolower($m[2]);
    } elseif (!empty($_SERVER['HTTP_X_AUTH_USER_ID']) && !empty($_SERVER['HTTP_X_AUTH_ROLE'])) {
        $userId = (int) $_SERVER['HTTP_X_AUTH_USER_ID'];
        $role = strtolower((string) $_SERVER['HTTP_X_AUTH_ROLE']);
    }

    if (!$userId || !in_array($role, ['collector', 'supervisor'], true)) {
        json_out(['error' => 'Unauthorized: provide Bearer <user_id>:<role>'], 401);
    }

    $stmt = $pdo->prepare('SELECT id, username, role FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user || $user['role'] !== $role) {
        json_out(['error' => 'Unauthorized: invalid credentials or role'], 401);
    }

    $user['id'] = (int) $user['id'];
    $user['collector_id'] = null;

    if ($user['role'] === 'collector') {
        $cStmt = $pdo->prepare('SELECT id FROM collectors WHERE user_id = ? LIMIT 1');
        $cStmt->execute([$user['id']]);
        $collector = $cStmt->fetch();
        if (!$collector) {
            json_out(['error' => 'Forbidden: collector profile not found'], 403);
        }
        $user['collector_id'] = (int) $collector['id'];
    }

    return $user;
}

function require_supervisor(array $user): void {
    if ($user['role'] !== 'supervisor') {
        json_out(['error' => 'Forbidden: market supervisor only'], 403);
    }
}