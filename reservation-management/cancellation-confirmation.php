<?php
// UC-RES-04: Cancellation Confirmation
// Shows a cancelled reservation (and its refund, if it was paid).
// Only the driver who owns it may view it.

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/reservation-data.php';

$reservationId = sp_parse_reservation_id($_GET['id'] ?? '');

try {
    $cancelledReservation = sp_load_reservation_or_deny($pdo, $reservationId, true);
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $cancelledReservation = null;
}

// Only display this page for cancelled reservations
if ($cancelledReservation === null || $cancelledReservation['Status'] !== 'Cancelled') {
    sp_redirect('reservations.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reservation Cancelled | SmartPark</title>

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

    <div class="card shadow-sm">
        <div class="card-body text-center p-5">

            <h1 class="mb-3">Reservation Cancelled</h1>

            <p class="lead">Your parking reservation has been successfully cancelled.</p>

            <p class="text-muted">This reservation will remain available in your reservation history.</p>

            <hr>

            <h5>Reservation ID</h5>
            <h3 class="mb-4"><?= h(sp_res_code($cancelledReservation['ReservationID'])) ?></h3>

            <p><strong>Parking Lot:</strong> <?= h($cancelledReservation['LotName']) ?></p>
            <p><strong>Date:</strong> <?= h(sp_fmt_date($cancelledReservation['ReservationDate'])) ?></p>
            <p><strong>Start Time:</strong> <?= h(sp_fmt_time($cancelledReservation['StartTime'])) ?></p>
            <p><strong>End Time:</strong> <?= h(sp_fmt_time($cancelledReservation['EndTime'])) ?></p>
            <p><strong>License Plate:</strong> <?= h($cancelledReservation['LicensePlate']) ?></p>
            <p><strong>Vehicle Type:</strong> <?= h($cancelledReservation['VehicleType']) ?></p>
            <p><strong>Original Cost:</strong> $<?= h(number_format((float) $cancelledReservation['TotalCost'], 2)) ?></p>

            <?php if ($cancelledReservation['PaymentStatus'] === 'Refunded'): ?>
                <p><strong>Refund:</strong>
                    $<?= h(number_format((float) $cancelledReservation['Amount'], 2)) ?>
                    to your <?= h($cancelledReservation['PaymentMethod']) ?>
                    (<?= h($cancelledReservation['TransactionRef']) ?>)</p>
            <?php endif; ?>

            <span class="badge bg-secondary mt-2 mb-4">Cancelled</span>

            <div>
                <a href="reservations.php" class="btn btn-primary">Back to My Reservations</a>
            </div>

        </div>
    </div>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
