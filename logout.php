<?php
require_once __DIR__ . '/includes/functions.php';
if (hash_equals(csrf_token(), (string)($_GET['t'] ?? ''))) {
    if (!empty($_SESSION['uid'])) log_activity((int)$_SESSION['uid'], 'logout', 'Signed out');
    unset($_SESSION['uid']); session_regenerate_id(true);
}
redirect('login.php');
