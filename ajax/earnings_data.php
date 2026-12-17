<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');
$u = user(); if (!$u) { http_response_code(401); echo '{"error":"auth"}'; exit; }
$days = in_array((int)($_GET['days'] ?? 7), [7, 30, 90], true) ? (int)$_GET['days'] : 7;
$map = [];
foreach (rows('SELECT DATE(created_at) d, source, SUM(amount) s FROM earnings WHERE user_id=? AND created_at>=DATE_SUB(CURDATE(), INTERVAL ' . ($days - 1) . ' DAY) GROUP BY d, source', [$u['id']]) as $r) $map[$r['d']][$r['source']] = (float)$r['s'];
$out = ['labels' => [], 'bot' => [], 'referral' => []];
for ($i = $days - 1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $out['labels'][] = date('M j', strtotime($d)); $out['bot'][] = $map[$d]['bot'] ?? 0; $out['referral'][] = $map[$d]['referral'] ?? 0;
}
echo json_encode($out);
