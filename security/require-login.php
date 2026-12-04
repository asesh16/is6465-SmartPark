<?php
// Send guests to the root login page.

require_once __DIR__ . '/../includes/session.php';

if ($currentUser === null) {
    header('Location: ' . sp_app_base_path() . 'login.php?required=login');
    exit;
}
