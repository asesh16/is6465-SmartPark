<?php
// SmartPark database bootstrap (include-only).
// Include this at the top of any page that needs the database. It loads the
// shared helpers and opens $pdo from db/connection.php. If MySQL cannot be
// reached, the user sees a friendly message instead of a raw PDO error.

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/helpers.php';

try {
    $pdo = sp_pdo();
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    sp_render_message_page(
        'Service Unavailable',
        'SmartPark cannot reach its database right now. Please try again in a few minutes.',
        sp_app_base_path() . 'home.php',
        'Back to Home',
        503
    );
}
