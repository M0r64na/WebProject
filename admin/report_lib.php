<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

// Споделена логика за справката: ползва се от report.php и export.php.
// Връща агрегирани данни според филтрите (период + категория).
// Броят се само потвърдени резервации.

function report_filters(array $src): array
{
    $from = $src['from'] ?? '';
    $to   = $src['to'] ?? '';
    $cat  = $src['category'] ?? 'Всички';

    $valid = static fn(string $d): bool =>
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1;

    return [
        'from'     => $valid($from) ? $from : '',
        'to'       => $valid($to) ? $to : '',
        'category' => in_array($cat, ['Стандартен', 'Студент/Учащ', 'Пенсионер', 'Дете'], true)
            ? $cat : 'Всички',
    ];
}

// WHERE клауза + параметри, споделени от всички заявки в справката
function report_where(array $f): array
{
    $where = ["r.status = 'Потвърдена'"];
    $params = [];
    if ($f['from'] !== '') {
        $where[] = 'r.created_at >= ?';
        $params[] = $f['from'] . ' 00:00:00';
    }
    if ($f['to'] !== '') {
        $where[] = 'r.created_at <= ?';
        $params[] = $f['to'] . ' 23:59:59';
    }
    if ($f['category'] !== 'Всички') {
        $where[] = 'p.category = ?';
        $params[] = $f['category'];
    }
    return ['sql' => implode(' AND ', $where), 'params' => $params];
}

function report_data(array $f): array
{
    $w = report_where($f);

    // Обобщени показатели
    $sql = "SELECT COUNT(*) AS tickets, COALESCE(SUM(p.fare), 0) AS revenue
            FROM reservation_passengers p
            JOIN reservations r ON r.id = p.reservation_id
            WHERE {$w['sql']}";
    $stmt = db()->prepare($sql);
    $stmt->execute($w['params']);
    $totals = $stmt->fetch();

    // Най-продавани отсечки (брой билети по отсечка)
    $sql = "SELECT CONCAT(rt.from_city, ' → ', rt.to_city) AS route,
                   COUNT(*) AS tickets, COALESCE(SUM(p.fare), 0) AS revenue
            FROM reservation_passengers p
            JOIN reservations r ON r.id = p.reservation_id
            JOIN routes rt ON rt.id = r.route_id
            WHERE {$w['sql']}
            GROUP BY rt.id
            ORDER BY tickets DESC";
    $stmt = db()->prepare($sql);
    $stmt->execute($w['params']);
    $byRoute = $stmt->fetchAll();

    return [
        'tickets'  => (int) $totals['tickets'],
        'revenue'  => (float) $totals['revenue'],
        'top_route' => $byRoute[0]['route'] ?? '—',
        'by_route' => $byRoute,
    ];
}
