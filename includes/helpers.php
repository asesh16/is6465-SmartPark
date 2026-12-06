<?php
// SmartPark shared helper functions (include-only).
// Small utilities every database page uses: output escaping, the shared
// PDO connection, database error checks, redirects, and simple message pages.

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/session.php';

// Escape a value for safe HTML output (use on EVERY value we print)
function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Return the shared PDO connection from db/connection.php.
// The connection is created once per request and reused.
// Throws PDOException if the database cannot be reached.
function sp_pdo(): PDO
{
    if (!isset($GLOBALS['pdo']) || !($GLOBALS['pdo'] instanceof PDO)) {
        require __DIR__ . '/../db/connection.php'; // defines $pdo in this scope
        $GLOBALS['pdo'] = $pdo;
    }

    return $GLOBALS['pdo'];
}

// Record the real database error in the server log (never shown to users)
function sp_log_db_error(PDOException $exception): void
{
    error_log('SmartPark database error: ' . $exception->getMessage());
}

// True when a query failed because of a UNIQUE key (duplicate value)
function sp_is_duplicate_error(PDOException $exception): bool
{
    return ($exception->errorInfo[1] ?? 0) === 1062;
}

// True when a delete/update failed because other rows still point to this
// row through a FOREIGN KEY (SQLSTATE 23000, MySQL error 1451)
function sp_is_fk_error(PDOException $exception): bool
{
    return $exception->getCode() === '23000' && !sp_is_duplicate_error($exception);
}

// Send the user to the shared "Access Denied" page and stop
function sp_deny(): void
{
    header('Location: ' . sp_app_base_path() . 'security/unauthorized.php');
    exit;
}

// Redirect to a page in the current folder and stop
function sp_redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// Bootstrap "is-invalid" class for a form field that has an error
function sp_field_class(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

// Show the invalid-feedback message under a form field, if any
function sp_field_error(array $errors, string $field): string
{
    return isset($errors[$field])
        ? '<div class="invalid-feedback d-block">' . h($errors[$field]) . '</div>'
        : '';
}

// Reservation IDs are shown to users as RES-1001, RES-1002, ...
function sp_res_code($reservationId): string
{
    return 'RES-' . (int) $reservationId;
}

// Colored Bootstrap badge for a reservation or payment status
function sp_status_badge(?string $status): string
{
    $classes = [
        'Confirmed' => 'bg-success',
        'Completed' => 'bg-primary',
        'Pending' => 'bg-warning text-dark',
        'Cancelled' => 'bg-secondary',
        'Refunded' => 'bg-info text-dark',
        'Failed' => 'bg-danger',
    ];

    if ($status === null || $status === '') {
        return '<span class="text-muted">&mdash;</span>';
    }

    return '<span class="badge ' . ($classes[$status] ?? 'bg-secondary') . '">' . h($status) . '</span>';
}

// Stop a POST request whose CSRF token is missing or wrong
function sp_require_csrf(): void
{
    require_once __DIR__ . '/../security/csrf.php';

    if (!csrf_verify()) {
        sp_render_message_page(
            'Form Expired',
            'Your form expired or was not submitted from SmartPark. Please go back, reload the page, and try again.',
            'javascript:history.back()',
            'Go Back',
            400
        );
    }
}

// Show a full SmartPark page with one message and a back button, then stop.
// Used for "database unavailable" and other friendly error screens.
function sp_render_message_page(string $title, string $message, string $backUrl, string $backLabel, int $status = 500): void
{
    http_response_code($status);
    $basePath = sp_app_base_path();
    $activePage = '';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title) ?> | SmartPark Solutions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= h($basePath) ?>css/styles.css">
</head>
<body class="sp-page">
<?php require __DIR__ . '/header.php'; ?>
<main class="container mt-5 mb-5">
    <div class="card mx-auto" style="max-width: 640px;">
        <div class="card-body text-center p-5">
            <h1 class="h3"><?= h($title) ?></h1>
            <p class="text-muted"><?= h($message) ?></p>
            <a class="btn btn-secondary" href="<?= h($backUrl) ?>"><?= h($backLabel) ?></a>
        </div>
    </div>
</main>
<?php require __DIR__ . '/footer.php'; ?>
</body>
</html>
    <?php
    exit;
}
