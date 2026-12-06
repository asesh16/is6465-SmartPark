<?php
// Notification Management: Update Notification (Update)
//   Drivers (POST only, with CSRF):
//     action=mark_read / mark_unread - one of their own notifications
//     action=mark_all_read           - every notification for their reservations
//   Lot Managers:
//     GET  ?notification_id=  - form to edit the message text
//     POST action=edit_message - save it (only notifications at lots they manage)
// Ownership is checked by sp_load_notification_or_deny().

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager', 'driver']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/notifications.php';

$action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
$notificationId = (int) ($_POST['notification_id'] ?? $_GET['notification_id'] ?? 0);

// ---------------------------------------------------------------------
// Drivers: mark read / unread (no page of its own; returns to the inbox)
// ---------------------------------------------------------------------
if (!$isLotManager) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sp_redirect('notifications.php');
    }
    sp_require_csrf();

    try {
        if ($action === 'mark_all_read') {
            // UPDATE with a JOIN: only rows for this driver's reservations
            $statement = $pdo->prepare(
                'UPDATE notifications n
                 JOIN reservations r ON r.ReservationID = n.ReservationID
                 SET n.IsRead = 1
                 WHERE r.UserID = ? AND n.IsRead = 0'
            );
            $statement->execute([current_user_id()]);
            sp_redirect('notifications.php?done=all_read');
        }

        if ($action === 'mark_read' || $action === 'mark_unread') {
            $notification = sp_load_notification_or_deny($pdo, $notificationId);
            if ($notification === null) {
                sp_redirect('notifications.php');
            }

            $statement = $pdo->prepare('UPDATE notifications SET IsRead = ? WHERE NotificationID = ?');
            $statement->execute([$action === 'mark_read' ? 1 : 0, $notificationId]);
            sp_redirect('notifications.php?done=' . ($action === 'mark_read' ? 'read' : 'unread'));
        }
    } catch (PDOException $exception) {
        sp_log_db_error($exception);
        sp_render_message_page('Unable to Update Notification', 'Your notification could not be updated right now. Please try again later.', 'notifications.php', 'Back to Notifications');
    }

    sp_redirect('notifications.php');
}

// ---------------------------------------------------------------------
// Lot Managers: edit the message text
// ---------------------------------------------------------------------
$errors = [];
$pageError = '';
$notification = null;

try {
    $notification = sp_load_notification_or_deny($pdo, $notificationId);
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'This notification could not be loaded right now. Please try again later.';
}

$messageText = $notification['Message'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $notification !== null) {
    sp_require_csrf();
    $messageText = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';

    if ($messageText === '') {
        $errors['message'] = 'Please enter the message text.';
    } elseif (mb_strlen($messageText) > 255) {
        $errors['message'] = 'The message cannot exceed 255 characters.';
    }

    if (empty($errors)) {
        try {
            $statement = $pdo->prepare('UPDATE notifications SET Message = ? WHERE NotificationID = ?');
            $statement->execute([$messageText, $notificationId]);
            sp_redirect('notifications.php?done=edited');
        } catch (PDOException $exception) {
            sp_log_db_error($exception);
            $pageError = 'The notification could not be saved right now. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Notification | SmartPark Solutions</title>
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
    <h1>Edit Notification</h1>

    <?php if ($notification === null): ?>
        <div class="alert alert-danger mt-4">
            <?= $pageError !== '' ? h($pageError) : 'The selected notification could not be found.' ?>
        </div>
    <?php else: ?>
        <div class="card mt-4" style="max-width: 760px;">
            <div class="card-header">
                <?= h($notification['Type']) ?> &middot; <?= h(sp_res_code($notification['ReservationID'])) ?>
                &middot; <?= h($notification['LotName']) ?> &middot; <?= h($notification['DriverName']) ?>
            </div>
            <div class="card-body">
                <?php if ($pageError !== ''): ?>
                    <div class="alert alert-danger"><?= h($pageError) ?></div>
                <?php endif; ?>

                <p class="text-muted">Sent <?= h(date('F j, Y g:i A', strtotime($notification['SentAt']))) ?></p>

                <form action="notification-update.php" method="POST" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="edit_message">
                    <input type="hidden" name="notification_id" value="<?= (int) $notificationId ?>">

                    <div class="mb-4">
                        <label for="message" class="form-label">Message</label>
                        <textarea id="message" name="message" rows="3" maxlength="255" required
                                  class="form-control<?= sp_field_class($errors, 'message') ?>"><?= h($messageText) ?></textarea>
                        <?= sp_field_error($errors, 'message') ?>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="notifications.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Save message</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <p class="mt-3"><a href="notifications.php">Back to notifications</a></p>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
