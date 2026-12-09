<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_rules.php';

$user = current_user();
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

switch ($method) {
    case 'GET':
        $includeArrears = isset($_GET['arrears']) && in_array((string) $_GET['arrears'], ['1', 'true'], true);
        $asOf = !empty($_GET['as_of']) ? (string) $_GET['as_of'] : date('Y-m-d');

        if ($user['role'] === 'collector') {
            $stmt = $pdo->prepare('
                SELECT s.*, c.full_name AS collector_name
                FROM stalls s
                LEFT JOIN collectors c ON c.id = s.collector_id
                WHERE s.collector_id = ?
                ORDER BY s.stall_number ASC
            ');
            $stmt->execute([$user['collector_id']]);
            $rows = $stmt->fetchAll();
        } else {
            if ($id) {
                $stmt = $pdo->prepare('
                    SELECT s.*, c.full_name AS collector_name
                    FROM stalls s
                    LEFT JOIN collectors c ON c.id = s.collector_id
                    WHERE s.id = ?
                ');
                $stmt->execute([$id]);
                $one = $stmt->fetch();
                if (!$one) json_out(['error' => 'Stall not found'], 404);
                if ($includeArrears) $one['arrears'] = compute_stall_arrears($pdo, $one, $asOf);
                json_out($one);
            }

            $sql = '
                SELECT s.*, c.full_name AS collector_name
                FROM stalls s
                LEFT JOIN collectors c ON c.id = s.collector_id
            ';
            $params = [];
            if (!empty($_GET['collector_id'])) {
                $sql .= ' WHERE s.collector_id = ?';
                $params[] = (int) $_GET['collector_id'];
            }
            $sql .= ' ORDER BY s.stall_number ASC';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();
        }

        if ($includeArrears) {
            foreach ($rows as &$r) {
                $r['arrears'] = compute_stall_arrears($pdo, $r, $asOf);
            }
            unset($r);
        }

        json_out($rows);

    case 'POST':
        require_supervisor($user);
        $in = json_in();

        $stallNumber = trim((string) ($in['stall_number'] ?? ''));
        $vendorName  = trim((string) ($in['vendor_name'] ?? ''));
        $dailyRate   = $in['daily_rate'] ?? null;
        $collectorId = array_key_exists('collector_id', $in) && $in['collector_id'] !== null ? (int) $in['collector_id'] : null;
        $startDate   = !empty($in['start_date']) ? (string) $in['start_date'] : date('Y-m-d');

        if ($stallNumber === '' || $vendorName === '' || !is_numeric($dailyRate) || (float) $dailyRate <= 0) {
            json_out(['error' => 'stall_number, vendor_name, and positive daily_rate are required'], 422);
        }
        if (!is_valid_date($startDate)) {
            json_out(['error' => 'start_date must be YYYY-MM-DD'], 422);
        }

        $dup = $pdo->prepare('SELECT id FROM stalls WHERE stall_number = ? LIMIT 1');
        $dup->execute([$stallNumber]);
        if ($dup->fetch()) json_out(['error' => 'Conflict: stall_number already exists'], 409);

        if ($collectorId !== null) {
            $cStmt = $pdo->prepare('SELECT id FROM collectors WHERE id = ? LIMIT 1');
            $cStmt->execute([$collectorId]);
            if (!$cStmt->fetch()) json_out(['error' => 'Collector not found'], 404);
        }

        $stmt = $pdo->prepare('
            INSERT INTO stalls (stall_number, vendor_name, daily_rate, collector_id, start_date)
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([$stallNumber, $vendorName, round((float) $dailyRate, 2), $collectorId, $startDate]);

        json_out([
            'id'           => (int) $pdo->lastInsertId(),
            'stall_number' => $stallNumber,
            'vendor_name'  => $vendorName,
            'daily_rate'   => round((float) $dailyRate, 2),
            'collector_id' => $collectorId,
            'start_date'   => $startDate,
        ], 201);

    case 'PUT':
        require_supervisor($user);
        $in = json_in();
        $targetId = $id ?: (int) ($in['id'] ?? 0);
        if (!$targetId) json_out(['error' => 'Missing id'], 400);

        $stmt = $pdo->prepare('SELECT * FROM stalls WHERE id = ? LIMIT 1');
        $stmt->execute([$targetId]);
        $existing = $stmt->fetch();
        if (!$existing) json_out(['error' => 'Stall not found'], 404);

        $stallNumber = isset($in['stall_number']) ? trim((string) $in['stall_number']) : $existing['stall_number'];
        $vendorName  = isset($in['vendor_name']) ? trim((string) $in['vendor_name']) : $existing['vendor_name'];
        $dailyRate   = isset($in['daily_rate']) ? $in['daily_rate'] : $existing['daily_rate'];
        $startDate   = isset($in['start_date']) ? (string) $in['start_date'] : $existing['start_date'];
        $collectorId = array_key_exists('collector_id', $in)
            ? ($in['collector_id'] === null ? null : (int) $in['collector_id'])
            : ($existing['collector_id'] !== null ? (int) $existing['collector_id'] : null);

        if ($stallNumber === '' || $vendorName === '' || !is_numeric($dailyRate) || (float) $dailyRate <= 0) {
            json_out(['error' => 'Invalid stall_number, vendor_name, or daily_rate'], 422);
        }
        if (!is_valid_date($startDate)) {
            json_out(['error' => 'start_date must be YYYY-MM-DD'], 422);
        }

        $dup = $pdo->prepare('SELECT id FROM stalls WHERE stall_number = ? AND id != ? LIMIT 1');
        $dup->execute([$stallNumber, $targetId]);
        if ($dup->fetch()) json_out(['error' => 'Conflict: stall_number already in use'], 409);

        if ($collectorId !== null) {
            $cStmt = $pdo->prepare('SELECT id FROM collectors WHERE id = ? LIMIT 1');
            $cStmt->execute([$collectorId]);
            if (!$cStmt->fetch()) json_out(['error' => 'Collector not found'], 404);
        }

        $upd = $pdo->prepare('
            UPDATE stalls
            SET stall_number = ?, vendor_name = ?, daily_rate = ?, collector_id = ?, start_date = ?
            WHERE id = ?
        ');
        $upd->execute([$stallNumber, $vendorName, round((float) $dailyRate, 2), $collectorId, $startDate, $targetId]);

        json_out([
            'ok'           => true,
            'id'           => $targetId,
            'stall_number' => $stallNumber,
            'vendor_name'  => $vendorName,
            'daily_rate'   => round((float) $dailyRate, 2),
            'collector_id' => $collectorId,
            'start_date'   => $startDate,
        ]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}