<?php
// Clear the complete session and expire its browser cookie.

require_once __DIR__ . '/includes/session.php';

sp_destroy_session();

header('Location: login.php?logged_out=1');
exit;
