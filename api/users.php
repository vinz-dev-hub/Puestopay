<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';

$user = current_user();
require_supervisor($user);

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

switch ($method) {
    case 'GET':
        if ($id) {
            $stmt = $pdo->prepare('SELECT id, username, role, created_at FROM users WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) json_out(['error' => 'User not found'], 404);
            json_out($row);
        }
        $rows = $pdo->query('SELECT id, username, role, created_at FROM users ORDER BY id ASC')->fetchAll();
        json_out($rows);

    case 'POST':
        $in = json_in();
        $username = trim((string) ($in['username'] ?? ''));
        $password = (string) ($in['password'] ?? '');
        $role = strtolower(trim((string) ($in['role'] ?? 'collector')));

        if ($username === '' || strlen($password) < 6) {
            json_out(['error' => 'username is required and password must be at least 6 characters'], 422);
        }
        if (!in_array($role, ['collector', 'supervisor'], true)) {
            json_out(['error' => 'role must be collector or supervisor'], 422);
        }

        $dup = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $dup->execute([$username]);
        if ($dup->fetch()) json_out(['error' => 'Conflict: username already exists'], 409);

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)');
        $stmt->execute([$username, $hash, $role]);
        json_out(['id' => (int) $pdo->lastInsertId(), 'username' => $username, 'role' => $role], 201);

    case 'PUT':
        $in = json_in();
        $targetId = $id ?: (int) ($in['id'] ?? 0);
        if (!$targetId) json_out(['error' => 'Missing id'], 400);

        $stmt = $pdo->prepare('SELECT id, username, role FROM users WHERE id = ?');
        $stmt->execute([$targetId]);
        $existing = $stmt->fetch();
        if (!$existing) json_out(['error' => 'User not found'], 404);

        $username = isset($in['username']) ? trim((string) $in['username']) : $existing['username'];
        $role = isset($in['role']) ? strtolower(trim((string) $in['role'])) : $existing['role'];

        if ($username === '') json_out(['error' => 'username cannot be empty'], 422);
        if (!in_array($role, ['collector', 'supervisor'], true)) {
            json_out(['error' => 'role must be collector or supervisor'], 422);
        }

        $dup = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1');
        $dup->execute([$username, $targetId]);
        if ($dup->fetch()) json_out(['error' => 'Conflict: username already in use'], 409);

        if (!empty($in['password'])) {
            if (strlen((string) $in['password']) < 6) {
                json_out(['error' => 'password must be at least 6 characters'], 422);
            }
            $upd = $pdo->prepare('UPDATE users SET username = ?, password_hash = ?, role = ? WHERE id = ?');
            $upd->execute([$username, password_hash((string) $in['password'], PASSWORD_BCRYPT), $role, $targetId]);
        } else {
            $upd = $pdo->prepare('UPDATE users SET username = ?, role = ? WHERE id = ?');
            $upd->execute([$username, $role, $targetId]);
        }
        json_out(['ok' => true, 'id' => $targetId, 'username' => $username, 'role' => $role]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}