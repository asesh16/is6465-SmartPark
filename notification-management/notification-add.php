<?php
// Notification Management: Send Time Limit Alert (Create)
// Lot Managers only. The manager picks a Confirmed reservation at one of
// THEIR lots (dropdown from a JOIN of reservations + parking_lots + users +
// vehicles) and sends the driver a 'Time Limit' notification.

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/notifications.php';

$reservationOptions = [];
$errors = [];
$pageError = '';
$selectedId = (int) ($_POST['reservation_id'] ?? $_GET['reservation_id'] ?? 0);
$messageText = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';

try {
    // Confirmed reservations at lots this manager manages
    $statement = $pdo->prepare(
        'SELECT r.ReservationID, r.ReservationDate, r.StartTime, r.EndTime,
                l.Name AS LotName, u.Name AS DriverName, v.LicensePlate
         FROM reservations r
         JOIN parking_lots l ON l.LotID = r.LotID
         JOIN users u        ON u.UserID = r.UserID
         JOIN vehicles v     ON v.VehicleID = r.VehicleID
         WHERE l.ManagerID = ? AND r.Status = \'Confirmed\'
         ORDER BY r.ReservationDate, r.StartTime'
    );
    $statement->execute([current_user_id()]);
    $reservationOptions = $statement->fetchAll();
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'Reservations could not be loaded right now. Please try again later.';
}

// Index the allowed reservations by ID (used to validate the choice)
$allowed = [];
foreach ($reservationOptions as $option) {
    $allowed[(int) $option['ReservationID']] = $option;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pageError === '') {
    sp_require_csrf();

    // The reservation must be one of the manager's own Confirmed reservations
    if (!isset($allowed[$selectedId])) {
        $errors['reservation_id'] = 'Please choose a confirmed reservation at one of your lots.';
    }

    if (mb_strlen($messageText) > 255) {
        $errors['message'] = 'The message cannot exceed 255 characters.';
    }

    if (empty($errors)) {
        $reservation = $allowed[$selectedId];

        // A blank message uses the standard time-limit wording
        if ($messageText === '') {
            $messageText = 'Your reservation ' . sp_res_code($selectedId) . ' at ' . $reservation['LotName']
                . ' ends at ' . sp_res_time($reservation['EndTime']) . ' on '
                . date('M j, Y', strtotime($reservation['ReservationDate']))
                . '. Please move your vehicle or extend your session.';
        }

        try {
            create_notification($pdo, $selectedId, 'Time Limit', $messageText);
            sp_redirect('notifications.php?done=sent');
        } catch (PDOException $exception) {
            sp_log_db_error($exception);
            $pageError = 'The alert could not be sent right now. Please try again later.';
        }
    }
}

function sp_res_time(string $time): string
{
    return date('g:i A', strtotime($time));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Time Limit Alert | SmartPark Solutions</title>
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
    <h1>Send a Time Limit Alert</h1>
    <p class="text-muted">Warn a driver that their reservation at one of your lots is about to end.</p>

    <div class="card mt-4" style="max-width: 760px;">
        <div class="card-body">
            <?php if ($pageError !== ''): ?>
                <div class="alert alert-danger"><?= h($pageError) ?></div>
            <?php elseif (!empty($errors)): ?>
                <div class="alert alert-danger">Please correct the highlighted fields.</div>
            <?php endif; ?>

            <?php if ($pageError === '' && empty($reservationOptions)): ?>
                <div class="alert alert-info">There are no confirmed reservations at your lots right now.</div>
            <?php elseif ($pageError === ''): ?>
                <form action="notification-add.php" method="POST" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="reservation-id" class="form-label">Reservation</label>
                        <select id="reservation-id" name="reservation_id" required
                                class="form-select<?= sp_field_class($errors, 'reservation_id') ?>" style="max-width: none;">
                            <option value="">Choose a confirmed reservation</option>
                            <?php foreach ($reservationOptions as $option): ?>
                                <option value="<?= (int) $option['ReservationID'] ?>" <?= $selectedId === (int) $option['ReservationID'] ? 'selected' : '' ?>>
                                    <?= h(sp_res_code($option['ReservationID'])) ?> &middot;
                                    <?= h($option['LotName']) ?> &middot;
                                    <?= h(date('M j', strtotime($option['ReservationDate']))) ?>
                                    <?= h(sp_res_time($option['StartTime'])) ?>&ndash;<?= h(sp_res_time($option['EndTime'])) ?> &middot;
                                    <?= h($option['DriverName']) ?> (<?= h($option['LicensePlate']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?= sp_field_error($errors, 'reservation_id') ?>
                    </div>

                    <div class="mb-4">
                        <label for="message" class="form-label">Message (optional)</label>
                        <textarea id="message" name="message" rows="3" maxlength="255"
                                  class="form-control<?= sp_field_class($errors, 'message') ?>"
                                  placeholder="Leave blank to send the standard message: Your reservation ends at ... Please move your vehicle or extend your session."><?= h($messageText) ?></textarea>
                        <?= sp_field_error($errors, 'message') ?>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="notifications.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Send alert</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <p class="mt-3"><a href="notifications.php">Back to notifications</a></p>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
