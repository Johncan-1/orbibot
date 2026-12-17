<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');
$u = user(); if (!$u) { http_response_code(401); echo '{"error":"auth"}'; exit; }
echo json_encode(['unread' => (int)val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0', [$u['id']])]);
