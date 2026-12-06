<?php
// UC-RES-01: Create Parking Reservation (step 1 of 3: form)
// Drivers only. The lot dropdown comes from parking_lots (full lots disabled)
// and the vehicle dropdown from the driver's own vehicles. A driver with no
// vehicles is asked to add one first.

require_once __DIR__ . '/../security/require-role.php';
require_role(['driver']);
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/reservation-data.php';

// Returning from the summary ("Back to Edit") posts the entered details back
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sp_require_csrf();
    $formValues = sp_read_reservation_input($_POST);
} else {
    // Arriving from Find Parking (?lot_id=) or after adding a vehicle (?vehicle_id=)
    $formValues = sp_read_reservation_input([
        'lot_id' => (string) (int) ($_GET['lot_id'] ?? 0),
        'vehicle_id' => (string) (int) ($_GET['vehicle_id'] ?? 0),
    ]);
}

$lotOptions = [];
$vehicleOptions = [];
$pageError = '';

try {
    $lotOptions = sp_lot_options($pdo);
    $vehicleOptions = sp_driver_vehicles($pdo, current_user_id());
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'The reservation form could not be loaded right now. Please try again later.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Reservation | SmartPark</title>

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

    <h1>Create Parking Reservation</h1>

    <p class="text-muted">
        Select your parking details to create a new reservation.
    </p>

    <?php if ($pageError !== ''): ?>

        <div class="alert alert-danger"><?= h($pageError) ?></div>
        <a href="reservations.php" class="btn btn-secondary">Back to My Reservations</a>

    <?php elseif (empty($vehicleOptions)): ?>

        <!-- A reservation needs a vehicle: send the driver to add one first -->
        <div class="card mt-4">
            <div class="card-body text-center p-5">
                <h2 class="h4">Add a vehicle first</h2>
                <p class="text-muted">You need at least one registered vehicle before you can reserve a parking spot.</p>
                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <a href="../vehicle-management/vehicle-add.php?return=reservation" class="btn btn-primary">Add a Vehicle</a>
                    <a href="reservations.php" class="btn btn-secondary">Back to My Reservations</a>
                </div>
            </div>
        </div>

    <?php else: ?>

        <form action="reservation-summary.php" method="POST">
            <?= csrf_field() ?>

            <div class="card mt-4">
                <div class="card-body">

                    <h5 class="card-title mb-4">Parking Details</h5>

                    <?php
                    $submitLabel = 'Review Reservation';
                    $cancelUrl = 'reservations.php';
                    require __DIR__ . '/reservation-form-fields.php';
                    ?>

                </div>
            </div>
        </form>

    <?php endif; ?>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
