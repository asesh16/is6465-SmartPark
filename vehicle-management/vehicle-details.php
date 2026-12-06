<?php
// Vehicle Management: View Vehicle Details (Read one)
// Drivers may open only their own vehicles (ownership check in
// sp_find_vehicle redirects others to Access Denied). Managers may view any.

require_once __DIR__ . '/../security/require-role.php';
require_role(['manager', 'driver']);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/vehicle-data.php';

$vehicleId = (int) ($_GET['vehicle_id'] ?? 0);
$vehicle = null;
$pageError = '';

try {
    $vehicle = sp_find_vehicle($pdo, $vehicleId);
} catch (PDOException $exception) {
    sp_log_db_error($exception);
    $pageError = 'This vehicle could not be loaded right now. Please try again later.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Details | SmartPark Solutions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="sp-page">
<?php
$basePath = '../';
$activePage = 'vehicles';
require __DIR__ . '/../includes/header.php';
?>

<main class="container mt-5 mb-5">
    <h1>Vehicle Details</h1>

    <?php if ($pageError !== ''): ?>
        <div class="alert alert-danger mt-4"><?= h($pageError) ?></div>
    <?php elseif ($vehicle === null): ?>
        <div class="alert alert-danger mt-4">The selected vehicle could not be found.</div>
    <?php else: ?>
        <div class="card mt-4 mb-4" style="max-width: 640px;">
            <div class="card-header"><?= h($vehicle['LicensePlate']) ?></div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5">License Plate</dt>
                    <dd class="col-sm-7"><?= h($vehicle['LicensePlate']) ?></dd>

                    <dt class="col-sm-5">Vehicle Type</dt>
                    <dd class="col-sm-7"><?= h($vehicle['VehicleType']) ?></dd>

                    <dt class="col-sm-5">Color</dt>
                    <dd class="col-sm-7"><?= $vehicle['Color'] ? h($vehicle['Color']) : '<span class="text-muted">Not provided</span>' ?></dd>

                    <dt class="col-sm-5">Owner</dt>
                    <dd class="col-sm-7"><?= h($vehicle['OwnerName']) ?> (<?= h($vehicle['OwnerUsername']) ?>)</dd>

                    <dt class="col-sm-5">Reservations</dt>
                    <dd class="col-sm-7"><?= (int) $vehicle['ReservationCount'] ?></dd>
                </dl>

                <?php if (!$isLotManager): ?>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <a href="vehicle-update.php?vehicle_id=<?= (int) $vehicle['VehicleID'] ?>" class="btn btn-warning">Edit Vehicle</a>
                        <a href="vehicle-delete.php?vehicle_id=<?= (int) $vehicle['VehicleID'] ?>" class="btn btn-danger">Delete Vehicle</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <p><a href="vehicles.php">Back to <?= $isLotManager ? 'all vehicles' : 'my vehicles' ?></a></p>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
