<?php
// UC-RES-02: View Reservation Details (Read one)
// Same JOIN as the list (reservations + parking_lots + vehicles + users + payments).
// Ownership check: the driver who owns it, or the manager of its lot;
// anyone else is redirected to the Access Denied page.

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager', 'driver']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/reservation-data.php';

$reservationId = sp_parse_reservation_id($_GET['id'] ?? '');
$selectedReservation = null;
$pageError = '';

try {
    $selectedReservation = sp_load_reservation_or_deny($pdo, $reservationId);
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'This reservation could not be loaded right now. Please try again later.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservation Details | SmartPark</title>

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

<main class="container mt-5">
    <h1>Reservation Details</h1>
    <p class="text-muted">
        Review <?= $isLotManager ? 'this' : 'your' ?> parking reservation information.
    </p>

    <?php if ($selectedReservation !== null && isset($_GET['updated'])): ?>
        <div class="alert alert-success">
            Your reservation was updated. The reservation ID and Confirmed status were kept.
        </div>
    <?php elseif ($selectedReservation !== null && isset($_GET['discarded'])): ?>
        <div class="alert alert-info">
            Your changes were discarded. The original reservation was kept.
        </div>
    <?php endif; ?>

    <?php if ($pageError !== ''): ?>

        <div class="alert alert-danger"><?= h($pageError) ?></div>

    <?php elseif ($selectedReservation === null): ?>

        <div class="alert alert-danger">Reservation not found.</div>

    <?php else: ?>

        <div class="card mt-4">
            <div class="card-header">
                Reservation <?= h(sp_res_code($selectedReservation['ReservationID'])) ?>
            </div>

            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-6">
                        <p><strong>Parking Lot:</strong>
                            <a href="../lot-management/lot-details.php?lot_id=<?= (int) $selectedReservation['LotID'] ?>"><?= h($selectedReservation['LotName']) ?></a></p>
                        <p><strong>Address:</strong> <?= h($selectedReservation['LotAddress']) ?></p>
                        <p><strong>Date:</strong> <?= h(sp_fmt_date($selectedReservation['ReservationDate'])) ?></p>
                        <p><strong>Start Time:</strong> <?= h(sp_fmt_time($selectedReservation['StartTime'])) ?></p>
                        <p><strong>End Time:</strong> <?= h(sp_fmt_time($selectedReservation['EndTime'])) ?></p>
                        <p><strong>Status:</strong> <?= sp_status_badge($selectedReservation['Status']) ?></p>
                    </div>

                    <div class="col-md-6">
                        <?php if ($isLotManager): ?>
                            <p><strong>Driver:</strong> <?= h($selectedReservation['DriverName']) ?> (<?= h($selectedReservation['DriverUsername']) ?>)</p>
                        <?php endif; ?>
                        <p><strong>License Plate:</strong> <?= h($selectedReservation['LicensePlate']) ?></p>
                        <p><strong>Vehicle Type:</strong> <?= h($selectedReservation['VehicleType']) ?></p>
                        <p><strong>Total Cost:</strong> $<?= h(number_format((float) $selectedReservation['TotalCost'], 2)) ?></p>
                        <p><strong>Payment:</strong>
                            <?php if ($selectedReservation['PaymentID'] !== null): ?>
                                <?= sp_status_badge($selectedReservation['PaymentStatus']) ?>
                                <?= h($selectedReservation['PaymentMethod']) ?>
                                &middot; <?= h($selectedReservation['TransactionRef']) ?>
                            <?php else: ?>
                                <span class="text-muted">No payment recorded</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

    <?php endif; ?>

    <div class="d-flex flex-wrap gap-2 mt-4 mb-5">
        <?php if ($selectedReservation !== null && !$isLotManager): ?>
            <?php if (sp_reservation_is_editable($selectedReservation)): ?>
                <a href="edit-reservation.php?id=<?= (int) $selectedReservation['ReservationID'] ?>" class="btn btn-primary">Edit Reservation</a>
            <?php endif; ?>
            <?php if ($selectedReservation['Status'] === 'Confirmed'): ?>
                <a href="cancel-reservation.php?id=<?= (int) $selectedReservation['ReservationID'] ?>" class="btn btn-danger">Cancel Reservation</a>
            <?php endif; ?>
        <?php endif; ?>

        <a href="reservations.php" class="btn btn-secondary">
            Back to <?= $isLotManager ? 'Reservations at My Lots' : 'My Reservations' ?>
        </a>
    </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
