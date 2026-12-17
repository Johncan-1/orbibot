<?php
require_once __DIR__ . '/../includes/functions.php';
if (hash_equals(csrf_token(), (string)($_GET['t'] ?? '')) && !empty($_SESSION['admin_id'])) { admin_log((int)$_SESSION['admin_id'], 'admin_logout', ''); unset($_SESSION['admin_id']); session_regenerate_id(true); }
redirect('admin/login.php');
