<?php
// UC-RES-03: Edit Parking Reservation (step 1 of 3: form)
// Drivers only. Loads one of the driver's OWN reservations; only Confirmed
// reservations that have not started yet can be edited.

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/reservation-data.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sp_require_csrf();
}

$reservationId = sp_parse_reservation_id($_POST['reservation_id'] ?? $_GET['id'] ?? '');

try {
    $selectedReservation = sp_load_reservation_or_deny($pdo, $reservationId, true);
    $lotOptions = sp_lot_options($pdo);
    $vehicleOptions = sp_driver_vehicles($pdo, current_user_id());
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    sp_render_message_page('Edit Reservation', 'This reservation could not be loaded right now. Please try again later.', 'reservations.php', 'Back to My Reservations');
}

if ($selectedReservation === null || !sp_reservation_is_editable($selectedReservation)) {
    sp_redirect('reservations.php');
}

// Show proposed changes when returning from the review page,
// otherwise the reservation's current details
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formValues = sp_read_reservation_input($_POST);
} else {
    $formValues = [
        'lot_id' => (string) $selectedReservation['LotID'],
        'vehicle_id' => (string) $selectedReservation['VehicleID'],
        'reservation_date' => $selectedReservation['ReservationDate'],
        'start_time' => substr($selectedReservation['StartTime'], 0, 5),
        'end_time' => substr($selectedReservation['EndTime'], 0, 5),
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Reservation | SmartPark</title>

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

    <h1>Edit Parking Reservation</h1>

    <p class="text-muted">
        Update the details of your existing parking reservation, then review your changes.
    </p>

    <form action="edit-reservation-summary.php" method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="reservation_id" value="<?= (int) $selectedReservation['ReservationID'] ?>">

        <div class="card mt-4">
            <div class="card-body">

                <h5 class="mb-4">
                    Reservation ID: <?= h(sp_res_code($selectedReservation['ReservationID'])) ?>
                </h5>

                <?php
                $currentLotId = (int) $selectedReservation['LotID'];
                $submitLabel = 'Review Changes';
                $cancelUrl = 'reservation-details.php?id=' . (int) $selectedReservation['ReservationID'];
                require __DIR__ . '/reservation-form-fields.php';
                ?>

            </div>
        </div>
    </form>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
