<?php
declare(strict_types=1);

require_once __DIR__ . '/_db.php';

function is_valid_date(string $date): bool {
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

function assert_collector_assigned_to_stall(array $user, array $stall): int {
    if ($user['role'] === 'collector') {
        if ($stall['collector_id'] === null || (int) $stall['collector_id'] !== (int) $user['collector_id']) {
            json_out(['error' => 'Conflict: stall is not assigned to this collector'], 409);
        }
        return (int) $user['collector_id'];
    }

    // Supervisor path
    $collectorId = $stall['collector_id'] !== null ? (int) $stall['collector_id'] : 0;
    return $collectorId;
}

function assert_no_duplicate_payment(PDO $pdo, int $stallId, string $paymentDate, ?int $ignorePaymentId = null): void {
    if ($ignorePaymentId !== null) {
        $stmt = $pdo->prepare('
            SELECT id FROM payments
            WHERE stall_id = ? AND payment_date = ? AND id != ?
            LIMIT 1
        ');
        $stmt->execute([$stallId, $paymentDate, $ignorePaymentId]);
    } else {
        $stmt = $pdo->prepare('
            SELECT id FROM payments
            WHERE stall_id = ? AND payment_date = ?
            LIMIT 1
        ');
        $stmt->execute([$stallId, $paymentDate]);
    }

    if ($stmt->fetch()) {
        json_out([
            'error' => "Conflict: payment already recorded for stall {$stallId} on {$paymentDate}",
        ], 409);
    }
}

function compute_stall_arrears(PDO $pdo, array $stall, ?string $asOfDate = null): array {
    $refStr = $asOfDate ?: date('Y-m-d');
    if (!is_valid_date($refStr)) {
        json_out(['error' => 'Invalid as_of date; use YYYY-MM-DD'], 422);
    }

    $start = DateTimeImmutable::createFromFormat('Y-m-d', (string) $stall['start_date']);
    $end   = DateTimeImmutable::createFromFormat('Y-m-d', $refStr);

    if (!$start || !$end || $start > $end) {
        return [
            'stall_id'     => (int) $stall['id'],
            'stall_number' => $stall['stall_number'],
            'vendor_name'  => $stall['vendor_name'],
            'daily_rate'   => round((float) $stall['daily_rate'], 2),
            'unpaid_days'  => 0,
            'amount_owed'  => 0.00,
            'unpaid_dates' => [],
        ];
    }

    $stmt = $pdo->prepare('
        SELECT payment_date
        FROM payments
        WHERE stall_id = ? AND payment_date BETWEEN ? AND ?
        ORDER BY payment_date ASC
    ');
    $stmt->execute([$stall['id'], $start->format('Y-m-d'), $end->format('Y-m-d')]);

    $paidMap = [];
    foreach ($stmt->fetchAll() as $row) {
        $paidMap[$row['payment_date']] = true;
    }

    $unpaidDates = [];
    for ($d = $start; $d <= $end; $d = $d->modify('+1 day')) {
        $str = $d->format('Y-m-d');
        if (!isset($paidMap[$str])) {
            $unpaidDates[] = $str;
        }
    }

    $unpaidDays = count($unpaidDates);
    return [
        'stall_id'     => (int) $stall['id'],
        'stall_number' => $stall['stall_number'],
        'vendor_name'  => $stall['vendor_name'],
        'start_date'   => $start->format('Y-m-d'),
        'as_of_date'   => $end->format('Y-m-d'),
        'daily_rate'   => round((float) $stall['daily_rate'], 2),
        'unpaid_days'  => $unpaidDays,
        'amount_owed'  => round($unpaidDays * (float) $stall['daily_rate'], 2),
        'unpaid_dates' => $unpaidDates,
    ];
}