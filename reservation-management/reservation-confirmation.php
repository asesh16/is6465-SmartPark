<?php
// UC-RES-01: Reservation Confirmation
// Shows the newly confirmed reservation with its lot, vehicle, and payment
// details (one JOIN query). Only the driver who owns it may view it.

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/reservation-data.php';

$reservationId = sp_parse_reservation_id($_GET['id'] ?? '');

try {
    $confirmedReservation = sp_load_reservation_or_deny($pdo, $reservationId, true);
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $confirmedReservation = null;
}

// Only show this page for an existing, confirmed reservation
if ($confirmedReservation === null || $confirmedReservation['Status'] !== 'Confirmed') {
    sp_redirect('reservations.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reservation Confirmed | SmartPark</title>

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

            <h1 class="text-success mb-3">Reservation Confirmed!</h1>

            <p class="lead">Your parking reservation has been successfully created.</p>

            <hr>

            <h5>Reservation ID</h5>
            <h3 class="mb-4"><?= h(sp_res_code($confirmedReservation['ReservationID'])) ?></h3>

            <div class="row text-start justify-content-center g-4">
                <div class="col-md-5">
                    <h6>Parking</h6>
                    <p class="mb-1"><strong>Parking Lot:</strong> <?= h($confirmedReservation['LotName']) ?></p>
                    <p class="mb-1"><strong>Address:</strong> <?= h($confirmedReservation['LotAddress']) ?></p>
                    <p class="mb-1"><strong>Date:</strong> <?= h(sp_fmt_date($confirmedReservation['ReservationDate'])) ?></p>
                    <p class="mb-1"><strong>Time:</strong>
                        <?= h(sp_fmt_time($confirmedReservation['StartTime'])) ?> &ndash;
                        <?= h(sp_fmt_time($confirmedReservation['EndTime'])) ?></p>
                    <p class="mb-1"><strong>Vehicle:</strong>
                        <?= h($confirmedReservation['LicensePlate']) ?> (<?= h($confirmedReservation['VehicleType']) ?>)</p>
                </div>

                <div class="col-md-5">
                    <h6>Payment</h6>
                    <?php if ($confirmedReservation['PaymentID'] !== null): ?>
                        <p class="mb-1"><strong>Amount Paid:</strong> $<?= h(number_format((float) $confirmedReservation['Amount'], 2)) ?></p>
                        <p class="mb-1"><strong>Method:</strong> <?= h($confirmedReservation['PaymentMethod']) ?></p>
                        <p class="mb-1"><strong>Transaction:</strong> <?= h($confirmedReservation['TransactionRef']) ?></p>
                        <p class="mb-1"><strong>Status:</strong> <?= sp_status_badge($confirmedReservation['PaymentStatus']) ?></p>
                        <p class="mb-1"><strong>Paid At:</strong> <?= h(date('F j, Y g:i A', strtotime($confirmedReservation['PaidAt']))) ?></p>
                    <?php else: ?>
                        <p class="text-muted">No payment recorded.</p>
                    <?php endif; ?>
                </div>
            </div>

            <h4 class="text-success mt-4">
                Total Cost: $<?= h(number_format((float) $confirmedReservation['TotalCost'], 2)) ?>
            </h4>

            <span class="badge bg-success mt-2 mb-4">Confirmed</span>

            <div class="d-flex justify-content-center flex-wrap gap-2">
                <a href="reservations.php" class="btn btn-primary">View My Reservations</a>
                <a href="../home.php" class="btn btn-outline-secondary">Return to Home</a>
            </div>

        </div>
    </div>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
