<?php
// Notification Management: Dismiss Notification (Delete)
// Drivers only, and only notifications for their OWN reservations
// (ownership check via JOIN to reservations). GET shows a confirmation
// page; POST (with CSRF) deletes the row.

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/notifications.php';

$notificationId = (int) ($_POST['notification_id'] ?? $_GET['notification_id'] ?? 0);
$notification = null;
$pageError = '';

try {
    $notification = sp_load_notification_or_deny($pdo, $notificationId);
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'This notification could not be loaded right now. Please try again later.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $notification !== null) {
    sp_require_csrf();

    try {
        // The JOIN in the WHERE makes sure the row belongs to this driver
        $statement = $pdo->prepare(
            'DELETE n FROM notifications n
             JOIN reservations r ON r.ReservationID = n.ReservationID
             WHERE n.NotificationID = ? AND r.UserID = ?'
        );
        $statement->execute([$notificationId, current_user_id()]);
        sp_redirect('notifications.php?done=dismissed');
    } catch (PDOException $exception) {
        sp_log_db_error($exception);
        $pageError = 'The notification could not be dismissed right now. Please try again later.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dismiss Notification | SmartPark Solutions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="sp-page">
<?php
$basePath = '../';
$activePage = 'notifications';
require __DIR__ . '/../includes/header.php';
?>

<main class="container mt-5 mb-5">
    <div class="card mx-auto" style="max-width: 600px;">
        <div class="card-body p-4 p-md-5 text-center">
            <?php if ($notification === null): ?>
                <h1 class="h3 mb-3">Unable to dismiss notification</h1>
                <p class="mb-4"><?= $pageError !== '' ? h($pageError) : 'The selected notification could not be found.' ?></p>
                <a href="notifications.php" class="btn btn-secondary">Back to notifications</a>
            <?php else: ?>
                <h1 class="h3 mb-3">Dismiss this notification?</h1>
                <?php if ($pageError !== ''): ?>
                    <div class="alert alert-danger"><?= h($pageError) ?></div>
                <?php endif; ?>
                <p class="mb-1"><strong><?= h($notification['Type']) ?></strong> &middot; <?= h(sp_res_code($notification['ReservationID'])) ?></p>
                <p class="mb-2"><?= h($notification['Message']) ?></p>
                <p class="text-muted mb-4">It will be removed from your inbox. Your reservation is not affected.</p>

                <form action="notification-delete.php" method="POST" class="d-flex justify-content-center flex-wrap gap-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="notification_id" value="<?= (int) $notificationId ?>">
                    <a href="notifications.php" class="btn btn-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-danger px-4">Dismiss</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
