<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';

$user = current_user();
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

switch ($method) {
    case 'GET':
        if ($user['role'] === 'collector') {
            $stmt = $pdo->prepare('
                SELECT c.id, c.user_id, u.username, c.full_name, c.contact_number, c.created_at,
                       COUNT(s.id) AS stall_count
                FROM collectors c
                JOIN users u ON u.id = c.user_id
                LEFT JOIN stalls s ON s.collector_id = c.id
                WHERE c.id = ?
                GROUP BY c.id
            ');
            $stmt->execute([$user['collector_id']]);
            json_out($stmt->fetchAll());
        }

        if ($id) {
            $stmt = $pdo->prepare('
                SELECT c.id, c.user_id, u.username, c.full_name, c.contact_number, c.created_at,
                       COUNT(s.id) AS stall_count
                FROM collectors c
                JOIN users u ON u.id = c.user_id
                LEFT JOIN stalls s ON s.collector_id = c.id
                WHERE c.id = ?
                GROUP BY c.id
            ');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) json_out(['error' => 'Collector not found'], 404);
            json_out($row);
        }

        $rows = $pdo->query('
            SELECT c.id, c.user_id, u.username, c.full_name, c.contact_number, c.created_at,
                   COUNT(s.id) AS stall_count
            FROM collectors c
            JOIN users u ON u.id = c.user_id
            LEFT JOIN stalls s ON s.collector_id = c.id
            GROUP BY c.id
            ORDER BY c.id ASC
        ')->fetchAll();
        json_out($rows);

    case 'POST':
        require_supervisor($user);
        $in = json_in();
        $userId = (int) ($in['user_id'] ?? 0);
        $fullName = trim((string) ($in['full_name'] ?? ''));
        $contact = trim((string) ($in['contact_number'] ?? ''));

        if ($userId <= 0 || $fullName === '' || $contact === '') {
            json_out(['error' => 'user_id, full_name, and contact_number are required'], 422);
        }

        $uStmt = $pdo->prepare('SELECT id, role FROM users WHERE id = ? LIMIT 1');
        $uStmt->execute([$userId]);
        $targetUser = $uStmt->fetch();
        if (!$targetUser) json_out(['error' => 'Linked user not found'], 404);
        if ($targetUser['role'] !== 'collector') {
            json_out(['error' => 'Conflict: linked user must have role collector'], 409);
        }

        $dup = $pdo->prepare('SELECT id FROM collectors WHERE user_id = ? LIMIT 1');
        $dup->execute([$userId]);
        if ($dup->fetch()) json_out(['error' => 'Conflict: collector profile already exists for user_id'], 409);

        $stmt = $pdo->prepare('INSERT INTO collectors (user_id, full_name, contact_number) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $fullName, $contact]);
        json_out([
            'id'             => (int) $pdo->lastInsertId(),
            'user_id'        => $userId,
            'full_name'      => $fullName,
            'contact_number' => $contact,
        ], 201);

    case 'PUT':
        require_supervisor($user);
        $in = json_in();
        $targetId = $id ?: (int) ($in['id'] ?? 0);
        if (!$targetId) json_out(['error' => 'Missing id'], 400);

        $stmt = $pdo->prepare('SELECT * FROM collectors WHERE id = ? LIMIT 1');
        $stmt->execute([$targetId]);
        $existing = $stmt->fetch();
        if (!$existing) json_out(['error' => 'Collector not found'], 404);

        $fullName = isset($in['full_name']) ? trim((string) $in['full_name']) : $existing['full_name'];
        $contact = isset($in['contact_number']) ? trim((string) $in['contact_number']) : $existing['contact_number'];

        if ($fullName === '' || $contact === '') {
            json_out(['error' => 'full_name and contact_number cannot be empty'], 422);
        }

        $upd = $pdo->prepare('UPDATE collectors SET full_name = ?, contact_number = ? WHERE id = ?');
        $upd->execute([$fullName, $contact, $targetId]);
        json_out(['ok' => true, 'id' => $targetId, 'full_name' => $fullName, 'contact_number' => $contact]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}