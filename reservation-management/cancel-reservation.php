<?php
// UC-RES-04: Cancel Parking Reservation (step 1 of 2: confirm)
// Drivers only, for their OWN Confirmed reservations. Cancelling is our
// "Delete" use case: the row is kept with Status = 'Cancelled' for history.

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/reservation-data.php';

$reservationId = sp_parse_reservation_id($_GET['id'] ?? '');

try {
    $selectedReservation = sp_load_reservation_or_deny($pdo, $reservationId, true);
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    sp_render_message_page('Cancel Reservation', 'This reservation could not be loaded right now. Please try again later.', 'reservations.php', 'Back to My Reservations');
}

// Only confirmed reservations can be cancelled
if ($selectedReservation === null || $selectedReservation['Status'] !== 'Confirmed') {
    sp_redirect('reservations.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cancel Reservation | SmartPark</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Shared SmartPark CSS -->
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="sp-page">

<?php
$basePath = '../';
$activePage = 'reservations';
require __DIR__ . '/../includes/header.php';
?>

<main class="container mt-5 mb-5">

    <h1>Cancel Parking Reservation</h1>

    <p class="text-muted">
        Review the reservation details before confirming cancellation.
    </p>

    <div class="alert alert-warning mt-4">
        <strong>Are you sure you want to cancel this reservation?</strong>
        <p class="mb-0 mt-2">
            Once cancelled, this reservation cannot be edited or reactivated.
            Its details will remain available in your reservation history.
            <?php if ($selectedReservation['PaymentStatus'] === 'Completed'): ?>
                Your payment of $<?= h(number_format((float) $selectedReservation['Amount'], 2)) ?> will be refunded.
            <?php endif; ?>
        </p>
    </div>

    <div class="card mt-4">
        <div class="card-header">
            Reservation <?= h(sp_res_code($selectedReservation['ReservationID'])) ?>
        </div>

        <div class="card-body">
            <p><strong>Parking Lot:</strong> <?= h($selectedReservation['LotName']) ?></p>
            <p><strong>Date:</strong> <?= h(sp_fmt_date($selectedReservation['ReservationDate'])) ?></p>
            <p><strong>Start Time:</strong> <?= h(sp_fmt_time($selectedReservation['StartTime'])) ?></p>
            <p><strong>End Time:</strong> <?= h(sp_fmt_time($selectedReservation['EndTime'])) ?></p>
            <p><strong>License Plate:</strong> <?= h($selectedReservation['LicensePlate']) ?></p>
            <p><strong>Vehicle Type:</strong> <?= h($selectedReservation['VehicleType']) ?></p>
            <p><strong>Total Cost:</strong> $<?= h(number_format((float) $selectedReservation['TotalCost'], 2)) ?></p>
            <p class="mb-0"><strong>Status:</strong> <?= sp_status_badge($selectedReservation['Status']) ?></p>
        </div>
    </div>

    <div class="d-flex gap-2 mt-4">

        <form action="process-cancellation.php" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="reservation_id" value="<?= (int) $selectedReservation['ReservationID'] ?>">
            <button type="submit" class="btn btn-danger">Yes, Cancel Reservation</button>
        </form>

        <a href="reservations.php" class="btn btn-secondary">Keep Reservation</a>

    </div>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
