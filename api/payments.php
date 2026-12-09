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
        $date = !empty($_GET['date']) ? (string) $_GET['date'] : date('Y-m-d');
        if (!is_valid_date($date)) json_out(['error' => 'date must be YYYY-MM-DD'], 422);

        $summary = $_GET['summary'] ?? null;

        if ($user['role'] === 'collector') {
            $stmt = $pdo->prepare('
                SELECT p.*, s.stall_number, s.vendor_name
                FROM payments p
                JOIN stalls s ON s.id = p.stall_id
                WHERE p.collector_id = ? AND p.payment_date = ?
                ORDER BY p.id DESC
            ');
            $stmt->execute([$user['collector_id'], $date]);
            $rows = $stmt->fetchAll();

            $sumStmt = $pdo->prepare('
                SELECT COUNT(*) AS payment_count, COALESCE(SUM(amount), 0) AS total_collected
                FROM payments
                WHERE collector_id = ? AND payment_date = ?
            ');
            $sumStmt->execute([$user['collector_id'], $date]);
            $sum = $sumStmt->fetch();

            json_out([
                'date'    => $date,
                'summary' => [
                    'collector_id'    => $user['collector_id'],
                    'payment_count'   => (int) $sum['payment_count'],
                    'total_collected' => round((float) $sum['total_collected'], 2),
                ],
                'payments' => $rows,
            ]);
        }

        // Supervisor summaries
        if ($summary === 'daily') {
            $stmt = $pdo->prepare('
                SELECT c.id AS collector_id, c.full_name AS collector_name,
                       COUNT(p.id) AS payment_count, COALESCE(SUM(p.amount), 0) AS total_collected
                FROM collectors c
                LEFT JOIN payments p ON p.collector_id = c.id AND p.payment_date = ?
                GROUP BY c.id, c.full_name
                ORDER BY c.full_name ASC
            ');
            $stmt->execute([$date]);
            $list = $stmt->fetchAll();
            $grand = 0.0;
            foreach ($list as &$item) {
                $item['collector_id'] = (int) $item['collector_id'];
                $item['payment_count'] = (int) $item['payment_count'];
                $item['total_collected'] = round((float) $item['total_collected'], 2);
                $grand += $item['total_collected'];
            }
            unset($item);
            json_out(['date' => $date, 'grand_total' => round($grand, 2), 'per_collector' => $list]);
        }

        if ($summary === 'monthly') {
            $month = !empty($_GET['month']) ? (string) $_GET['month'] : date('Y-m');
            if (!preg_match('/^\d{4}-\d{2}$/', $month)) json_out(['error' => 'month must be YYYY-MM'], 422);

            $stmt = $pdo->prepare('
                SELECT payment_date, COUNT(id) AS payment_count, COALESCE(SUM(amount), 0) AS daily_total
                FROM payments
                WHERE DATE_FORMAT(payment_date, "%Y-%m") = ?
                GROUP BY payment_date
                ORDER BY payment_date ASC
            ');
            $stmt->execute([$month]);
            $days = $stmt->fetchAll();
            $monthTotal = 0.0;
            foreach ($days as &$d) {
                $d['payment_count'] = (int) $d['payment_count'];
                $d['daily_total'] = round((float) $d['daily_total'], 2);
                $monthTotal += $d['daily_total'];
            }
            unset($d);
            json_out(['month' => $month, 'month_total' => round($monthTotal, 2), 'days' => $days]);
        }

        // Default supervisor payment list (+ optional arrears)
        $sql = '
            SELECT p.*, s.stall_number, s.vendor_name, c.full_name AS collector_name
            FROM payments p
            JOIN stalls s ON s.id = p.stall_id
            JOIN collectors c ON c.id = p.collector_id
            WHERE 1=1
        ';
        $params = [];
        if (!empty($_GET['date'])) {
            $sql .= ' AND p.payment_date = ?';
            $params[] = (string) $_GET['date'];
        }
        if (!empty($_GET['stall_id'])) {
            $sql .= ' AND p.stall_id = ?';
            $params[] = (int) $_GET['stall_id'];
        }
        if (!empty($_GET['collector_id'])) {
            $sql .= ' AND p.collector_id = ?';
            $params[] = (int) $_GET['collector_id'];
        }
        $sql .= ' ORDER BY p.payment_date DESC, p.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $out = ['payments' => $stmt->fetchAll()];

        if (isset($_GET['arrears']) && in_array((string) $_GET['arrears'], ['1', 'true'], true)) {
            $stalls = $pdo->query('SELECT * FROM stalls ORDER BY stall_number ASC')->fetchAll();
            $arrears = [];
            foreach ($stalls as $st) {
                $calc = compute_stall_arrears($pdo, $st, $date);
                if ($calc['unpaid_days'] > 0) $arrears[] = $calc;
            }
            $out['arrears'] = $arrears;
        }

        json_out($out);

    case 'POST':
        $in = json_in();
        $stallId = (int) ($in['stall_id'] ?? 0);
        $paymentDate = !empty($in['payment_date']) ? (string) $in['payment_date'] : date('Y-m-d');

        if ($stallId <= 0) json_out(['error' => 'stall_id is required'], 422);
        if (!is_valid_date($paymentDate)) json_out(['error' => 'payment_date must be YYYY-MM-DD'], 422);

        $sStmt = $pdo->prepare('SELECT * FROM stalls WHERE id = ? LIMIT 1');
        $sStmt->execute([$stallId]);
        $stall = $sStmt->fetch();
        if (!$stall) json_out(['error' => 'Stall not found'], 404);

        // Rule 1: Collector can only record payments for assigned stalls
        $collectorId = assert_collector_assigned_to_stall($user, $stall);
        if ($user['role'] === 'supervisor') {
            $collectorId = isset($in['collector_id']) ? (int) $in['collector_id'] : $collectorId;
            if ($collectorId <= 0) {
                json_out(['error' => 'collector_id is required when stall has no assigned collector'], 422);
            }
            $cStmt = $pdo->prepare('SELECT id FROM collectors WHERE id = ? LIMIT 1');
            $cStmt->execute([$collectorId]);
            if (!$cStmt->fetch()) json_out(['error' => 'Collector not found'], 404);
        }

        // Rule 2: No duplicate payment for the same stall + payment_date
        assert_no_duplicate_payment($pdo, $stallId, $paymentDate);

        $amount = array_key_exists('amount', $in) && $in['amount'] !== null
            ? round((float) $in['amount'], 2)
            : round((float) $stall['daily_rate'], 2);

        if ($amount <= 0) json_out(['error' => 'amount must be greater than 0'], 422);

        try {
            $ins = $pdo->prepare('
                INSERT INTO payments (stall_id, collector_id, payment_date, amount)
                VALUES (?, ?, ?, ?)
            ');
            $ins->execute([$stallId, $collectorId, $paymentDate, $amount]);
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1062) {
                json_out(['error' => 'Conflict: duplicate payment for stall_id and payment_date'], 409);
            }
            throw $e;
        }

        json_out([
            'id'            => (int) $pdo->lastInsertId(),
            'stall_id'      => $stallId,
            'collector_id'  => $collectorId,
            'payment_date'  => $paymentDate,
            'amount'        => $amount,
            'stall_arrears' => compute_stall_arrears($pdo, $stall, date('Y-m-d')),
        ], 201);

    case 'PUT':
        require_supervisor($user);
        $in = json_in();
        $targetId = $id ?: (int) ($in['id'] ?? 0);
        if (!$targetId) json_out(['error' => 'Missing id'], 400);

        $pStmt = $pdo->prepare('SELECT * FROM payments WHERE id = ? LIMIT 1');
        $pStmt->execute([$targetId]);
        $existing = $pStmt->fetch();
        if (!$existing) json_out(['error' => 'Payment not found'], 404);

        $paymentDate = isset($in['payment_date']) ? (string) $in['payment_date'] : $existing['payment_date'];
        $amount = isset($in['amount']) ? (float) $in['amount'] : (float) $existing['amount'];

        if (!is_valid_date($paymentDate)) json_out(['error' => 'payment_date must be YYYY-MM-DD'], 422);
        if ($amount <= 0) json_out(['error' => 'amount must be greater than 0'], 422);

        assert_no_duplicate_payment($pdo, (int) $existing['stall_id'], $paymentDate, $targetId);

        $upd = $pdo->prepare('UPDATE payments SET payment_date = ?, amount = ? WHERE id = ?');
        $upd->execute([$paymentDate, round($amount, 2), $targetId]);

        json_out([
            'ok'           => true,
            'id'           => $targetId,
            'payment_date' => $paymentDate,
            'amount'       => round($amount, 2),
        ]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}