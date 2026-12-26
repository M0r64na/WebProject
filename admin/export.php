<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/report_lib.php';

$f = report_filters($_GET);
$data = report_data($f);
$format = ($_GET['format'] ?? 'csv') === 'json' ? 'json' : 'csv';
$stamp = date('Ymd_His');

if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="sales_report_' . $stamp . '.json"');
    echo json_encode([
        'filters' => $f,
        'summary' => [
            'tickets'    => $data['tickets'],
            'revenue'    => $data['revenue'],
            'top_route'  => $data['top_route'],
        ],
        'by_route' => array_map(static fn(array $r): array => [
            'route'   => $r['route'],
            'tickets' => (int) $r['tickets'],
            'revenue' => (float) $r['revenue'],
        ], $data['by_route']),
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="sales_report_' . $stamp . '.csv"');

$out = fopen('php://output', 'w');
fprintf($out, "\xEF\xBB\xBF"); // UTF-8 BOM за Excel
fputcsv($out, ['Отсечка', 'Продадени билети', 'Приход (лв.)']);
foreach ($data['by_route'] as $r) {
    fputcsv($out, [$r['route'], (int) $r['tickets'], number_format((float) $r['revenue'], 2, '.', '')]);
}
fputcsv($out, []);
fputcsv($out, ['ОБЩО', $data['tickets'], number_format($data['revenue'], 2, '.', '')]);
fclose($out);
exit;
