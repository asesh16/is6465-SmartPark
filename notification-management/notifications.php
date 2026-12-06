<?php
// Notification Management: View Notifications (Read)
// Notifications link to a reservation (there is no UserID column), so we JOIN:
//   notifications n JOIN reservations r JOIN parking_lots l
//   - Drivers:      WHERE r.UserID    = their UserID  (their inbox, unread highlighted)
//   - Lot Managers: WHERE l.ManagerID = their UserID  (alerts for reservations at their lots)
// Newest first.

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager', 'driver']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/notifications.php';

$notifications = [];
$unreadCount = 0;
$pageError = '';

try {
    $statement = $pdo->prepare(
        'SELECT n.NotificationID, n.ReservationID, n.Type, n.Message, n.SentAt, n.IsRead,
                l.Name AS LotName, u.Name AS DriverName
         FROM notifications n
         JOIN reservations r ON r.ReservationID = n.ReservationID
         JOIN parking_lots l ON l.LotID = r.LotID
         JOIN users u        ON u.UserID = r.UserID
         WHERE ' . ($isLotManager ? 'l.ManagerID = ?' : 'r.UserID = ?') . '
         ORDER BY n.SentAt DESC, n.NotificationID DESC'
    );
    $statement->execute([current_user_id()]);
    $notifications = $statement->fetchAll();

    foreach ($notifications as $notification) {
        if ((int) $notification['IsRead'] === 0) {
            $unreadCount++;
        }
    }
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'Notifications could not be loaded right now. Please try again later.';
}

// Success messages after Add, Update, or Delete
$messages = [
    'sent' => 'Your Time Limit alert was sent.',
    'edited' => 'The notification message was updated.',
    'read' => 'Notification marked as read.',
    'unread' => 'Notification marked as unread.',
    'all_read' => 'All notifications marked as read.',
    'dismissed' => 'The notification was dismissed.',
];
$message = $messages[$_GET['done'] ?? ''] ?? '';

// Badge color for each notification type
$typeBadges = [
    'Confirmation' => 'bg-success',
    'Time Limit' => 'bg-warning text-dark',
    'Cancellation' => 'bg-secondary',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | SmartPark Solutions</title>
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
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <h1 class="mb-0">
            <?= $isLotManager ? 'Lot Notifications' : 'My Notifications' ?>
            <?php if (!$isLotManager && $unreadCount > 0): ?>
                <span class="badge rounded-pill bg-danger fs-6 align-middle"><?= $unreadCount ?> unread</span>
            <?php endif; ?>
        </h1>

        <div class="d-flex gap-2">
            <?php if ($isLotManager): ?>
                <a href="notification-add.php" class="btn btn-primary">+ Send Time Limit Alert</a>
            <?php elseif ($unreadCount > 0): ?>
                <form action="notification-update.php" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="mark_all_read">
                    <button type="submit" class="btn btn-secondary">Mark all read</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <p class="text-muted mt-2">
        <?= $isLotManager
            ? 'Confirmation, time-limit, and cancellation alerts for reservations at the lots you manage.'
            : 'Confirmations, time-limit alerts, and cancellations for your reservations. Unread messages are highlighted.' ?>
    </p>

    <?php if ($message !== ''): ?>
        <div class="alert alert-success"><?= h($message) ?></div>
    <?php endif; ?>
    <?php if ($pageError !== ''): ?>
        <div class="alert alert-danger"><?= h($pageError) ?></div>
    <?php endif; ?>

    <?php if ($pageError === '' && empty($notifications)): ?>
        <div class="alert alert-info">You have no notifications.</div>
    <?php elseif (!empty($notifications)): ?>
        <div class="table-responsive mt-3">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Sent</th>
                        <th>Type</th>
                        <th>Reservation</th>
                        <?php if ($isLotManager): ?><th>Driver</th><?php endif; ?>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notifications as $notification): ?>
                        <?php $isUnread = (int) $notification['IsRead'] === 0; ?>
                        <tr <?= $isUnread && !$isLotManager ? 'class="fw-semibold" style="--bs-table-bg:#fff8e1;"' : '' ?>>
                            <td class="text-nowrap"><?= h(date('M j, Y g:i A', strtotime($notification['SentAt']))) ?></td>
                            <td><span class="badge <?= $typeBadges[$notification['Type']] ?? 'bg-secondary' ?>"><?= h($notification['Type']) ?></span></td>
                            <td class="text-nowrap">
                                <a href="../reservation-management/reservation-details.php?id=<?= (int) $notification['ReservationID'] ?>">
                                    <?= h(sp_res_code($notification['ReservationID'])) ?>
                                </a>
                                <small class="d-block text-muted"><?= h($notification['LotName']) ?></small>
                            </td>
                            <?php if ($isLotManager): ?><td><?= h($notification['DriverName']) ?></td><?php endif; ?>
                            <td><?= h($notification['Message']) ?></td>
                            <td><?= $isUnread ? '<span class="badge bg-danger">Unread</span>' : '<span class="badge bg-light text-dark">Read</span>' ?></td>
                            <td class="text-nowrap">
                                <?php if ($isLotManager): ?>
                                    <a href="notification-update.php?notification_id=<?= (int) $notification['NotificationID'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                <?php else: ?>
                                    <!-- Mark read / unread (Update) -->
                                    <form action="notification-update.php" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="notification_id" value="<?= (int) $notification['NotificationID'] ?>">
                                        <input type="hidden" name="action" value="<?= $isUnread ? 'mark_read' : 'mark_unread' ?>">
                                        <button type="submit" class="btn btn-primary btn-sm"><?= $isUnread ? 'Mark read' : 'Mark unread' ?></button>
                                    </form>
                                    <!-- Dismiss (Delete) -->
                                    <a href="notification-delete.php?notification_id=<?= (int) $notification['NotificationID'] ?>" class="btn btn-danger btn-sm">Dismiss</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <p class="mt-3"><a href="../home.php">&larr; Back to Home</a></p>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
